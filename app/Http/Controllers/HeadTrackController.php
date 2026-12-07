<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\HeadTrack;
use App\Models\HeadTrackLog;
use App\Models\HeadTrackStatus;
use App\Models\Signatory;
use Carbon\Carbon;
use Illuminate\Http\Request;

class HeadTrackController extends Controller
{
    /**
     * Check whether the authenticated user has full head_track_admin privileges.
     */
    private function isHeadTrackAdmin(): bool
    {
        $user = auth()->user();

        return $user
            ? $user->authAssignments()->where('item_name', 'head_track_admin')->exists()
            : false;
    }

    /**
     * Resolve the department ID for a department-scoped head_track_encoder.
     * Returns null for head_track_admin (unscoped), or -1 if an encoder has no department (fail-closed).
     */
    private function encoderDepartmentId(): ?int
    {
        if ($this->isHeadTrackAdmin()) {
            return null;
        }

        $user = auth()->user();
        if (!$user) {
            return -1;
        }

        $user->loadMissing(['masterlist', 'surveyEmployee']);

        $departmentId = $user->masterlist?->department_id
            ?? $user->surveyEmployee?->department_id;

        return $departmentId ? (int) $departmentId : -1;
    }

    /**
     * Restrict a Signatory query to the encoder's department when applicable.
     */
    private function scopeSignatoriesQuery($query, ?int $departmentId)
    {
        if ($departmentId === null) {
            return $query;
        }

        if ($departmentId === -1) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function ($q) use ($departmentId) {
            $q->where('department_id', $departmentId)
              ->orWhere(function ($sub) use ($departmentId) {
                  $sub->whereNull('department_id')
                      ->whereHas('employee', fn ($eq) => $eq->where('department_id', $departmentId));
              });
        });
    }

    /**
     * Restrict a HeadTrack query to heads belonging to the encoder's department.
     */
    private function scopeHeadTracksQuery($query, ?int $departmentId)
    {
        if ($departmentId === null) {
            return $query;
        }

        if ($departmentId === -1) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas('employee', fn ($q) => $this->scopeSignatoriesQuery($q, $departmentId));
    }

    /**
     * Ensure the target signatory belongs to the encoder's department.
     */
    private function authorizeSignatoryId(int $signatoryId): void
    {
        $departmentId = $this->encoderDepartmentId();
        if ($departmentId === null) {
            return;
        }

        $allowed = $this->scopeSignatoriesQuery(
            Signatory::where('id', $signatoryId),
            $departmentId
        )->exists();

        if (!$allowed) {
            abort(403, 'Unauthorized. You can only manage heads within your department.');
        }
    }

    /**
     * Ensure a HeadTrack record belongs to a head within the encoder's department.
     */
    private function authorizeHeadTrack(HeadTrack $headtrack): void
    {
        $this->authorizeSignatoryId((int) $headtrack->employee_id);
    }

    /**
     * Display the daily whereabouts check-in dashboard, summaries, and head track records.
     */
    public function index(Request $request)
    {
        $encoderDepartmentId = $this->encoderDepartmentId();
        $scopedDepartment = ($encoderDepartmentId !== null && $encoderDepartmentId > 0)
            ? Department::find($encoderDepartmentId)
            : null;
        $encoderMissingDepartment = $encoderDepartmentId === -1;

        $period = $request->query('period', 'today');
        if (!in_array($period, ['today', 'weekly', 'monthly', 'custom'], true)) {
            $period = 'today';
        }

        // Resolve date range based on selected period
        switch ($period) {
            case 'weekly':
                $rangeStart = today()->copy()->startOfWeek();
                $rangeEnd   = today()->copy()->endOfWeek();
                $rangeLabel = 'This Week · ' . $rangeStart->format('M d') . ' – ' . $rangeEnd->format('M d, Y');
                break;

            case 'monthly':
                $rangeStart = today()->copy()->startOfMonth();
                $rangeEnd   = today()->copy()->endOfMonth();
                $rangeLabel = 'This Month · ' . $rangeStart->format('F Y');
                break;

            case 'custom':
                try {
                    $rangeStart = $request->filled('start_date')
                        ? Carbon::parse($request->query('start_date'))->startOfDay()
                        : today()->copy()->subDays(6)->startOfDay();
                    $rangeEnd = $request->filled('end_date')
                        ? Carbon::parse($request->query('end_date'))->endOfDay()
                        : today()->copy()->endOfDay();
                } catch (\Throwable $e) {
                    $rangeStart = today()->copy()->subDays(6)->startOfDay();
                    $rangeEnd   = today()->copy()->endOfDay();
                }

                if ($rangeStart->gt($rangeEnd)) {
                    [$rangeStart, $rangeEnd] = [$rangeEnd->copy()->startOfDay(), $rangeStart->copy()->endOfDay()];
                }

                $rangeLabel = $rangeStart->format('M d, Y') . ' – ' . $rangeEnd->format('M d, Y');
                break;

            case 'today':
            default:
                $rangeStart = today()->copy()->startOfDay();
                $rangeEnd   = today()->copy()->endOfDay();
                $rangeLabel = 'Today · ' . today()->format('M d, Y');
                break;
        }

        $startDateStr = $rangeStart->toDateString();
        $endDateStr   = $rangeEnd->toDateString();

        $headTracksQuery = $this->scopeHeadTracksQuery(
            HeadTrack::with(['employee.employee', 'employee.department', 'logs.status'])
                ->latest('date')
                ->latest('id'),
            $encoderDepartmentId
        );

        if ($period !== 'today') {
            $headTracksQuery->whereBetween('date', [$startDateStr, $endDateStr]);
        }

        $headTracks = $headTracksQuery->paginate(15)->withQueryString();

        $signatories = $this->scopeSignatoriesQuery(
            Signatory::with(['employee', 'department'])->orderBy('id'),
            $encoderDepartmentId
        )->get();

        $statuses = HeadTrackStatus::where('is_active', true)
            ->orderBy('id')
            ->get();

        // All records inside the selected summary range (department-scoped for encoders)
        $periodRecords = $this->scopeHeadTracksQuery(
            HeadTrack::with(['employee.employee', 'employee.department', 'logs.status'])
                ->whereBetween('date', [$startDateStr, $endDateStr])
                ->orderBy('date'),
            $encoderDepartmentId
        )->get();

        // Compute status counts (latest non-cancelled log per daily record in the range)
        $statusCounts = [];
        $headSummariesMap = [];
        $totalActiveLogs = 0;
        $totalCancelledLogs = 0;

        foreach ($periodRecords as $record) {
            $activeLogs = $record->logs->where('is_cancel', false);
            $cancelledLogs = $record->logs->where('is_cancel', true);
            $totalActiveLogs += $activeLogs->count();
            $totalCancelledLogs += $cancelledLogs->count();

            $latestActiveLog = $activeLogs->sortByDesc('id')->first();
            if ($latestActiveLog) {
                $statusId = $latestActiveLog->head_track_status_id;
                $statusCounts[$statusId] = ($statusCounts[$statusId] ?? 0) + 1;
            }

            // Build per-head breakdown for weekly/monthly/date-range summary
            $empId = $record->employee_id;
            if (!isset($headSummariesMap[$empId])) {
                $sig = $record->employee;
                $name = $sig?->employee?->full_name ?? $sig?->employee?->name ?? ('Head #' . $empId);
                $headSummariesMap[$empId] = [
                    'signatory_id'  => $empId,
                    'name'          => $name,
                    'position'      => $sig?->position ?? '',
                    'department'    => $sig?->department?->title ?? $sig?->department?->acronym ?? '',
                    'initials'      => collect(explode(' ', trim($name)))
                        ->filter()
                        ->take(2)
                        ->map(fn ($p) => strtoupper(substr($p, 0, 1)))
                        ->implode(''),
                    'days_logged'   => 0,
                    'active_logs'   => 0,
                    'by_status'     => [],
                    'latest_status' => null,
                    'latest_date'   => null,
                    'latest_record' => $record,
                ];
            }

            $headSummariesMap[$empId]['days_logged']++;
            $headSummariesMap[$empId]['active_logs'] += $activeLogs->count();
            $headSummariesMap[$empId]['latest_record'] = $record;

            if ($latestActiveLog) {
                $sid = $latestActiveLog->head_track_status_id;
                $headSummariesMap[$empId]['by_status'][$sid] = ($headSummariesMap[$empId]['by_status'][$sid] ?? 0) + 1;
                $headSummariesMap[$empId]['latest_status'] = $latestActiveLog->status?->title ?? 'Updated';
                $headSummariesMap[$empId]['latest_date'] = $record->date?->format('M d, Y');
            }
        }

        $headSummaries = collect($headSummariesMap)
            ->sortBy([
                ['days_logged', 'desc'],
                ['name', 'asc'],
            ])
            ->values();

        $summaryStats = [
            'total_records'        => $periodRecords->count(),
            'unique_heads'         => $headSummaries->count(),
            'total_heads'          => $signatories->count(),
            'total_active_logs'    => $totalActiveLogs,
            'total_cancelled_logs' => $totalCancelledLogs,
            'days_span'            => $rangeStart->copy()->startOfDay()->diffInDays($rangeEnd->copy()->startOfDay()) + 1,
            'status_total'         => array_sum($statusCounts),
        ];

        // Latest non-cancelled check-ins logged for the selected period (department-scoped for encoders)
        $recentCheckinsQuery = HeadTrackLog::with([
            'headTrack.employee.employee',
            'headTrack.employee.department',
            'status',
        ])
            ->where('is_cancel', false)
            ->whereHas('headTrack', function ($q) use ($startDateStr, $endDateStr, $encoderDepartmentId) {
                $q->whereBetween('date', [$startDateStr, $endDateStr]);
                $this->scopeHeadTracksQuery($q, $encoderDepartmentId);
            });

        $periodLoggedCount = (clone $recentCheckinsQuery)->count();
        $recentCheckins = $recentCheckinsQuery->latest('id')->take(10)->get();

        // Build Daily Availability Trend line chart data
        // On "today", show the full current week (Mon–Sun) so the weekly trend is always visible.
        $trendStart = $period === 'today'
            ? today()->copy()->startOfWeek()
            : $rangeStart->copy()->startOfDay();
        $trendEnd = $period === 'today'
            ? today()->copy()->endOfWeek()
            : $rangeEnd->copy()->startOfDay();

        // Cap very wide custom ranges to the latest 90 days for chart readability
        if ($trendStart->diffInDays($trendEnd) > 89) {
            $trendStart = $trendEnd->copy()->subDays(89);
        }

        $trendRecords = ($period !== 'today' && $trendStart->toDateString() === $startDateStr && $trendEnd->toDateString() === $endDateStr)
            ? $periodRecords
            : $this->scopeHeadTracksQuery(
                HeadTrack::with(['logs'])
                    ->whereBetween('date', [$trendStart->toDateString(), $trendEnd->toDateString()])
                    ->orderBy('date'),
                $encoderDepartmentId
            )->get();

        // Map [dateString][statusId] => head count (based on each head's latest active log that day)
        $dailyStatusMatrix = [];
        $trendTotalCount = 0;
        foreach ($trendRecords as $rec) {
            if (!$rec->date) {
                continue;
            }
            $latestActive = $rec->logs->where('is_cancel', false)->sortByDesc('id')->first();
            if ($latestActive) {
                $dKey = $rec->date->toDateString();
                $sid = $latestActive->head_track_status_id;
                $dailyStatusMatrix[$dKey][$sid] = ($dailyStatusMatrix[$dKey][$sid] ?? 0) + 1;
                $trendTotalCount++;
            }
        }

        $spanDays = $trendStart->diffInDays($trendEnd) + 1;
        $trendDates = [];
        $trendCategories = [];
        $cursor = $trendStart->copy();
        while ($cursor->lte($trendEnd)) {
            $dKey = $cursor->toDateString();
            $trendDates[] = $dKey;
            $trendCategories[] = $spanDays <= 10
                ? $cursor->format('D, M d')
                : $cursor->format('M d');
            $cursor->addDay();
        }

        $trendSeries = [];
        foreach ($statuses as $status) {
            $points = [];
            foreach ($trendDates as $dKey) {
                $points[] = (int) ($dailyStatusMatrix[$dKey][$status->id] ?? 0);
            }
            $trendSeries[] = [
                'id'   => $status->id,
                'name' => $status->title,
                'data' => $points,
            ];
        }

        $trendChartData = [
            'periodLabel' => $period === 'today'
                ? 'This Week · ' . $trendStart->format('M d') . ' – ' . $trendEnd->format('M d, Y')
                : $trendStart->format('M d, Y') . ' – ' . $trendEnd->format('M d, Y'),
            'categories'  => $trendCategories,
            'series'      => $trendSeries,
            'totalCount'  => $trendTotalCount,
        ];

        return view('headtrack.index', compact(
            'headTracks',
            'signatories',
            'statuses',
            'statusCounts',
            'recentCheckins',
            'periodLoggedCount',
            'period',
            'rangeStart',
            'rangeEnd',
            'rangeLabel',
            'headSummaries',
            'summaryStats',
            'scopedDepartment',
            'encoderMissingDepartment',
            'trendChartData'
        ));
    }

    /**
     * Quickly record a daily whereabouts check-in from the dashboard.
     */
    public function quickCheckin(Request $request)
    {
        $validated = $request->validate([
            'employee_id'          => 'required|exists:signatories,id',
            'head_track_status_id' => 'required|exists:head_track_status,id',
            'date'                 => 'nullable|date',
            'time_start'           => 'nullable|date_format:H:i',
            'time_end'             => 'nullable|date_format:H:i|after:time_start',
        ]);

        $this->authorizeSignatoryId((int) $validated['employee_id']);

        $date = $validated['date'] ?? today()->toDateString();

        $headTrack = HeadTrack::firstOrCreate([
            'date'        => $date,
            'employee_id' => $validated['employee_id'],
        ]);

        $headTrack->logs()->create([
            'head_track_status_id' => $validated['head_track_status_id'],
            'time_start'           => $validated['time_start'] ?: now()->format('H:i'),
            'time_end'             => $validated['time_end'] ?: null,
            'is_cancel'            => false,
        ]);

        return redirect()->route('headtrack.index')
            ->with('success', 'Daily status recorded successfully.');
    }

    /**
     * Show the form for creating a new head track record.
     */
    public function create()
    {
        $encoderDepartmentId = $this->encoderDepartmentId();
        $signatories = $this->scopeSignatoriesQuery(
            Signatory::with(['employee', 'department'])->orderBy('id'),
            $encoderDepartmentId
        )->get();
        $statuses = HeadTrackStatus::where('is_active', true)->orderBy('id')->get();

        return view('headtrack.create', compact('signatories', 'statuses'));
    }

    /**
     * Store a newly created head track record (and optional daily status log).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'date'                 => 'nullable|date',
            'employee_id'          => 'required|exists:signatories,id',
            'head_track_status_id' => 'nullable|exists:head_track_status,id',
            'time_start'           => 'nullable|date_format:H:i',
            'time_end'             => 'nullable|date_format:H:i|after:time_start',
        ]);

        $this->authorizeSignatoryId((int) $validated['employee_id']);

        $date = $validated['date'] ?? today()->toDateString();

        $headTrack = HeadTrack::firstOrCreate([
            'date'        => $date,
            'employee_id' => $validated['employee_id'],
        ]);

        if (!empty($validated['head_track_status_id'])) {
            $headTrack->logs()->create([
                'head_track_status_id' => $validated['head_track_status_id'],
                'time_start'           => $validated['time_start'] ?: now()->format('H:i'),
                'time_end'             => $validated['time_end'] ?: null,
                'is_cancel'            => false,
            ]);

            return redirect()->route('headtrack.show', $headTrack)
                ->with('success', 'Daily status recorded successfully.');
        }

        return redirect()->route('headtrack.show', $headTrack)
            ->with('success', 'Head track record created successfully.');
    }

    /**
     * Display the specified head track record with its logs.
     */
    public function show(HeadTrack $headtrack)
    {
        $this->authorizeHeadTrack($headtrack);

        $headtrack->load(['employee.employee', 'logs.status']);
        $statuses = HeadTrackStatus::where('is_active', true)->orderBy('title')->get();

        return view('headtrack.show', compact('headtrack', 'statuses'));
    }

    /**
     * Show the form for editing a head track record.
     */
    public function edit(HeadTrack $headtrack)
    {
        $this->authorizeHeadTrack($headtrack);

        $encoderDepartmentId = $this->encoderDepartmentId();
        $signatories = $this->scopeSignatoriesQuery(
            Signatory::with(['employee', 'department'])->orderBy('id'),
            $encoderDepartmentId
        )->get();

        return view('headtrack.edit', compact('headtrack', 'signatories'));
    }

    /**
     * Update the specified head track record.
     */
    public function update(Request $request, HeadTrack $headtrack)
    {
        $this->authorizeHeadTrack($headtrack);

        $validated = $request->validate([
            'date'        => 'required|date',
            'employee_id' => 'required|exists:signatories,id',
        ]);

        $this->authorizeSignatoryId((int) $validated['employee_id']);

        $headtrack->update($validated);

        return redirect()->route('headtrack.show', $headtrack)
            ->with('success', 'Head track record updated successfully.');
    }

    /**
     * Remove the specified head track record.
     */
    public function destroy(HeadTrack $headtrack)
    {
        $this->authorizeHeadTrack($headtrack);

        $headtrack->delete();

        return redirect()->route('headtrack.index')
            ->with('success', 'Head track record deleted successfully.');
    }

    // ─── Log sub-resource ────────────────────────────────────────────────────

    /**
     * Store a new log entry for a head track record.
     */
    public function logStore(Request $request, HeadTrack $headtrack)
    {
        $this->authorizeHeadTrack($headtrack);

        $validated = $request->validate([
            'head_track_status_id' => 'required|exists:head_track_status,id',
            'time_start'           => 'nullable|date_format:H:i',
            'time_end'             => 'nullable|date_format:H:i|after:time_start',
            'is_cancel'            => 'boolean',
        ]);

        $headtrack->logs()->create($validated);

        return redirect()->route('headtrack.show', $headtrack)
            ->with('success', 'Log entry added successfully.');
    }

    /**
     * Cancel a log entry.
     */
    public function logCancel(HeadTrack $headtrack, HeadTrackLog $log)
    {
        $this->authorizeHeadTrack($headtrack);
        abort_unless((int) $log->head_track_id === (int) $headtrack->id, 404);

        $log->update(['is_cancel' => true]);

        return redirect()->route('headtrack.show', $headtrack)
            ->with('success', 'Log entry cancelled.');
    }

    /**
     * Remove a log entry.
     */
    public function logDestroy(HeadTrack $headtrack, HeadTrackLog $log)
    {
        $this->authorizeHeadTrack($headtrack);
        abort_unless((int) $log->head_track_id === (int) $headtrack->id, 404);

        $log->delete();

        return redirect()->route('headtrack.show', $headtrack)
            ->with('success', 'Log entry deleted.');
    }

    // ─── Status management ───────────────────────────────────────────────────

    /**
     * List all statuses.
     */
    public function statusIndex()
    {
        $statuses = HeadTrackStatus::orderBy('title')->paginate(15);

        return view('headtrack.status.index', compact('statuses'));
    }

    /**
     * Store a new status.
     */
    public function statusStore(Request $request)
    {
        $validated = $request->validate([
            'title'     => 'required|string|max:255|unique:head_track_status,title',
            'is_active' => 'boolean',
        ]);

        HeadTrackStatus::create($validated);

        return redirect()->route('headtrack.status.index')
            ->with('success', 'Status created successfully.');
    }

    /**
     * Update a status.
     */
    public function statusUpdate(Request $request, HeadTrackStatus $status)
    {
        $validated = $request->validate([
            'title'     => 'required|string|max:255|unique:head_track_status,title,' . $status->id,
            'is_active' => 'boolean',
        ]);

        $status->update($validated);

        return redirect()->route('headtrack.status.index')
            ->with('success', 'Status updated successfully.');
    }

    /**
     * Delete a status.
     */
    public function statusDestroy(HeadTrackStatus $status)
    {
        $status->delete();

        return redirect()->route('headtrack.status.index')
            ->with('success', 'Status deleted successfully.');
    }
}
