<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\HeadList;
use App\Models\HeadTrack;
use App\Models\HeadTrackLog;
use App\Models\HeadTrackStatus;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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
     * Resolve the allowed department IDs for a scoped encoder.
     *
     * - Returns null for head_track_admin (unscoped: full access to all departments).
     * - Users with head_track_encoder_gad can manage OEVP and GAD departments
     *   (plus their own department if they also hold head_track_encoder).
     * - Standard head_track_encoder users are scoped to their own department.
     * - Returns an empty array [] when no matching department is found (fail-closed).
     *
     * @return array<int>|null
     */
    private function encoderDepartmentIds(): ?array
    {
        if ($this->isHeadTrackAdmin()) {
            return null;
        }

        $user = auth()->user();
        if (!$user) {
            return [];
        }

        $roles = $user->authAssignments()
            ->whereIn('item_name', ['head_track_encoder', 'head_track_encoder_gad'])
            ->pluck('item_name')
            ->all();

        $departmentIds = [];

        if (in_array('head_track_encoder_gad', $roles, true)) {
            $gadOevpIds = Department::query()
                ->where(function ($q) {
                    $q->whereRaw('UPPER(TRIM(acronym)) IN (?, ?)', ['OEVP', 'GAD'])
                        ->orWhereRaw('UPPER(TRIM(title)) IN (?, ?)', ['OEVP', 'GAD'])
                        ->orWhereRaw('LOWER(title) LIKE ?', ['%office of the executive vice president%'])
                        ->orWhereRaw('LOWER(title) LIKE ?', ['%gender and development%']);
                })
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $departmentIds = array_merge($departmentIds, $gadOevpIds);
        }

        if (in_array('head_track_encoder', $roles, true) || empty($roles)) {
            $user->loadMissing(['masterlist', 'surveyEmployee']);

            $ownDepartmentId = $user->masterlist?->department_id
                ?? $user->surveyEmployee?->department_id;

            if ($ownDepartmentId) {
                $departmentIds[] = (int) $ownDepartmentId;
            }
        }

        return array_values(array_unique(array_filter($departmentIds, fn ($id) => $id > 0)));
    }

    /**
     * Restrict a HeadList query to the encoder's allowed department(s) when applicable.
     */
    private function scopeHeadListQuery($query, ?array $departmentIds)
    {
        if ($departmentIds === null) {
            return $query;
        }

        if (empty($departmentIds)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn('department_id', $departmentIds);
    }

    /**
     * Build the ordered selectable HeadList collection for check-in forms.
     */
    private function getSelectableHeads(?array $departmentIds, ?int $includeId = null)
    {
        $query = $this->scopeHeadListQuery(
            HeadList::with(['employee', 'department', 'division']),
            $departmentIds
        );

        $query->where(function ($q) use ($includeId) {
            $q->where('status', '!=', HeadList::STATUS_INACTIVE);
            if ($includeId !== null) {
                $q->orWhere('id', $includeId);
            }
        });

        return $query
            ->orderByRaw("CASE status WHEN 'Active' THEN 0 WHEN 'On Leave' THEN 1 ELSE 2 END")
            ->orderByRaw("CASE position WHEN 'Department Head' THEN 0 WHEN 'Division Head' THEN 1 WHEN 'Officer in Charge' THEN 2 ELSE 3 END")
            ->orderBy('id')
            ->get();
    }

    /**
     * Restrict a HeadTrack query to heads belonging to the encoder's allowed department(s).
     */
    private function scopeHeadTracksQuery($query, ?array $departmentIds)
    {
        if ($departmentIds === null) {
            return $query;
        }

        if (empty($departmentIds)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas('employee', fn ($q) => $this->scopeHeadListQuery($q, $departmentIds));
    }

    /**
     * Ensure the target HeadList entry belongs to the encoder's allowed department(s).
     */
    private function authorizeHeadListId(int $headListId): void
    {
        $departmentIds = $this->encoderDepartmentIds();
        if ($departmentIds === null) {
            return;
        }

        $allowed = $this->scopeHeadListQuery(
            HeadList::where('id', $headListId),
            $departmentIds
        )->exists();

        if (!$allowed) {
            abort(403, 'Unauthorized. You can only manage heads within your assigned department(s).');
        }
    }

    /**
     * Ensure a HeadTrack record belongs to a head within the encoder's department.
     */
    private function authorizeHeadTrack(HeadTrack $headtrack): void
    {
        $this->authorizeHeadListId((int) $headtrack->employee_id);
    }

    /**
     * Resolve a head's effective status log (and next upcoming log) at a specific date & time.
     *
     * Rules:
     * - Every non-cancelled log defines a [start, end] interval based on its date (or start_date..end_date)
     *   and time_start..time_end (open-ended time_end lasts until 23:59:59 of its date/end_date).
     * - Logs whose start is in the future relative to $refMoment do NOT activate yet; the earliest
     *   future log is returned as `upcoming`.
     * - Among intervals active right now (start <= $refMoment <= end), the one with the latest start
     *   wins (so e.g. 08:00 Present switches to 11:00 On Official Business at 11:00 AM, and reverts
     *   back to Present after time_end if Official Business has an end time).
     * - If no interval covers $refMoment directly, falls back to the latest already-started log on
     *   $refMoment's date.
     */
    private function resolveHeadTimeline(array $entries, Carbon $refMoment): array
    {
        $items = [];
        $seenLogIds = [];

        foreach ($entries as $entry) {
            /** @var HeadTrackLog $log */
            $log = $entry['log'];
            /** @var HeadTrack $record */
            $record = $entry['record'];

            if ($log->is_cancel || isset($seenLogIds[$log->id])) {
                continue;
            }
            $seenLogIds[$log->id] = true;

            $isRange = ($log->start_date !== null && $log->end_date !== null);
            $startDateStr = $isRange
                ? $log->start_date->toDateString()
                : ($record->date?->toDateString() ?? $refMoment->toDateString());
            $endDateStr = $isRange
                ? $log->end_date->toDateString()
                : $startDateStr;

            $startTimeStr = $log->time_start ?: '00:00:00';
            $endTimeStr = $log->time_end ?: '23:59:59';

            $startAt = Carbon::parse($startDateStr . ' ' . $startTimeStr);
            $endAt = Carbon::parse($endDateStr . ' ' . $endTimeStr);

            if ($endAt->lt($startAt)) {
                $endAt = $startAt->copy()->endOfDay();
            }

            $statusTitleText = $log->status?->title ?? 'Updated';
            $statusLower = strtolower($statusTitleText);
            $isOfficialBusinessLog = !str_contains($statusLower, 'leave')
                && !str_contains($statusLower, 'foreign')
                && (str_contains($statusLower, 'official') || str_contains($statusLower, 'business'));

            $detailText = null;
            if ($isRange) {
                $detailText = $log->start_date->isSameDay($log->end_date)
                    ? $log->start_date->format('M d, Y')
                    : $log->start_date->format('M d') . ' – ' . $log->end_date->format('M d, Y');
            } elseif ($isOfficialBusinessLog && $log->time_start) {
                $detailText = Carbon::parse($log->time_start)->format('h:i A');
                if ($log->time_end) {
                    $detailText .= ' – ' . Carbon::parse($log->time_end)->format('h:i A');
                }
            }

            $items[] = [
                'log'           => $log,
                'record'        => $record,
                'id'            => (int) $log->id,
                'status_id'     => (int) $log->head_track_status_id,
                'status_title'  => $statusTitleText,
                'start_at'      => $startAt,
                'end_at'        => $endAt,
                'start_ms'      => $startAt->getTimestampMs(),
                'end_ms'        => $endAt->getTimestampMs(),
                'has_end'       => !empty($log->time_end),
                'is_range'      => $isRange,
                'date_str'      => $startDateStr,
                'detail_text'   => $detailText,
                'start_label'   => ($isOfficialBusinessLog && $log->time_start)
                    ? Carbon::parse($log->time_start)->format('h:i A')
                    : ($isRange ? $startAt->format('M d') : ''),
            ];
        }

        $refMs = $refMoment->getTimestampMs();
        $refDateStr = $refMoment->toDateString();

        // 1. Intervals currently active at $refMoment
        $activeNow = array_values(array_filter(
            $items,
            fn ($item) => $item['start_ms'] <= $refMs && $item['end_ms'] >= $refMs
        ));

        $effective = null;
        if (!empty($activeNow)) {
            usort($activeNow, function ($a, $b) {
                return [$b['start_ms'], (int) $b['has_end'], $b['id']]
                    <=> [$a['start_ms'], (int) $a['has_end'], $a['id']];
            });
            $effective = $activeNow[0];
        } else {
            // 2. Fallback: latest already-started log on the same date as $refMoment
            $startedSameDay = array_values(array_filter(
                $items,
                fn ($item) => $item['date_str'] === $refDateStr && $item['start_ms'] <= $refMs
            ));
            if (!empty($startedSameDay)) {
                usort($startedSameDay, fn ($a, $b) => [$b['start_ms'], $b['id']] <=> [$a['start_ms'], $a['id']]);
                $effective = $startedSameDay[0];
            }
        }

        // 3. Next upcoming log after $refMoment (same date)
        $upcomingList = array_values(array_filter(
            $items,
            fn ($item) => $item['date_str'] === $refDateStr && $item['start_ms'] > $refMs
        ));
        usort($upcomingList, fn ($a, $b) => [$a['start_ms'], $a['id']] <=> [$b['start_ms'], $b['id']]);
        $upcoming = $upcomingList[0] ?? null;

        // Lightweight schedule payload for client-side live time switching
        $schedule = array_map(fn ($item) => [
            'id'           => $item['id'],
            'status_title' => $item['status_title'],
            'start_ms'     => $item['start_ms'],
            'end_ms'       => $item['end_ms'],
            'has_end'      => $item['has_end'],
            'is_range'     => $item['is_range'],
            'date_str'     => $item['date_str'],
            'detail_text'  => $item['detail_text'],
            'start_label'  => $item['start_label'],
        ], $items);

        return [
            'effective' => $effective,
            'upcoming'  => $upcoming,
            'schedule'  => $schedule,
        ];
    }

    /**
     * Display the daily whereabouts check-in dashboard, summaries, and head track records.
     */
    public function index(Request $request)
    {
        $encoderDepartmentIds = $this->encoderDepartmentIds();
        $scopedDepartments = ($encoderDepartmentIds !== null && !empty($encoderDepartmentIds))
            ? Department::whereIn('id', $encoderDepartmentIds)->orderBy('acronym')->orderBy('title')->get()
            : collect();
        $scopedDepartment = $scopedDepartments->first();
        $encoderMissingDepartment = $encoderDepartmentIds !== null && empty($encoderDepartmentIds);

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
            HeadTrack::with(['employee.employee', 'employee.department', 'employee.division', 'logs.status'])
                ->latest('date')
                ->latest('id'),
            $encoderDepartmentIds
        );

        if ($period !== 'today') {
            $headTracksQuery->whereBetween('date', [$startDateStr, $endDateStr]);
        }

        $headTracks = $headTracksQuery->paginate(15)->withQueryString();

        $heads = $this->getSelectableHeads($encoderDepartmentIds);

        $statuses = HeadTrackStatus::where('is_active', true)
            ->orderBy('id')
            ->get();

        // All records inside the selected summary range (department-scoped for encoders)
        $periodRecords = $this->scopeHeadTracksQuery(
            HeadTrack::with(['employee.employee', 'employee.department', 'employee.division', 'logs.status'])
                ->whereBetween('date', [$startDateStr, $endDateStr])
                ->orderBy('date'),
            $encoderDepartmentIds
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
                $headItem = $record->employee;
                $name = $headItem?->display_name ?? ('Head #' . $empId);
                $headSummariesMap[$empId] = [
                    'head_list_id'  => $empId,
                    'name'          => $name,
                    'position'      => $headItem?->position ?? '',
                    'department'    => $headItem?->department?->title ?? $headItem?->department?->acronym ?? '',
                    'division'      => $headItem?->division?->acronym ?? $headItem?->division?->title ?? '',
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
            'total_heads'          => $heads->count(),
            'total_active_logs'    => $totalActiveLogs,
            'total_cancelled_logs' => $totalCancelledLogs,
            'days_span'            => $rangeStart->copy()->startOfDay()->diffInDays($rangeEnd->copy()->startOfDay()) + 1,
            'status_total'         => array_sum($statusCounts),
        ];

        // Latest non-cancelled check-ins active in the selected period (department-scoped for encoders).
        // Logs with start_date & end_date appear whenever the selected date(s) fall within [start_date, end_date].
        $recentCheckinsQuery = HeadTrackLog::with([
            'headTrack.employee.employee',
            'headTrack.employee.department',
            'headTrack.employee.division',
            'status',
        ])
            ->where('is_cancel', false)
            ->whereHas('headTrack', function ($q) use ($encoderDepartmentIds) {
                $this->scopeHeadTracksQuery($q, $encoderDepartmentIds);
            })
            ->where(function ($dateQ) use ($startDateStr, $endDateStr) {
                $dateQ->where(function ($rangeQ) use ($startDateStr, $endDateStr) {
                    $rangeQ->whereNotNull('start_date')
                        ->whereNotNull('end_date')
                        ->whereDate('start_date', '<=', $endDateStr)
                        ->whereDate('end_date', '>=', $startDateStr);
                })
                ->orWhere(function ($singleStartQ) use ($startDateStr, $endDateStr) {
                    $singleStartQ->whereNotNull('start_date')
                        ->whereNull('end_date')
                        ->whereDate('start_date', '>=', $startDateStr)
                        ->whereDate('start_date', '<=', $endDateStr);
                })
                ->orWhere(function ($trackDateQ) use ($startDateStr, $endDateStr) {
                    $trackDateQ->whereNull('start_date')
                        ->whereHas('headTrack', fn ($htQ) => $htQ->whereBetween('date', [$startDateStr, $endDateStr]));
                });
            });

        $periodLoggedCount = (clone $recentCheckinsQuery)->count();
        $recentCheckins = $recentCheckinsQuery->latest('id')->take(15)->get();

        // Determine the reference date+time for resolving active status on scorecards:
        // - If "today" falls inside the selected range (including period === 'today'), evaluate live at now().
        // - For strictly past ranges, evaluate at end of the range; for strictly future ranges, start day end.
        $now = now();
        $isLiveWindow = $now->between($rangeStart, $rangeEnd);
        $scorecardRefMoment = $isLiveWindow
            ? $now->copy()
            : ($rangeEnd->lt($now) ? $rangeEnd->copy()->endOfDay() : $rangeStart->copy()->endOfDay());
        $scorecardRefDateStr = $scorecardRefMoment->toDateString();

        // Collect all non-cancelled logs per HeadList ID for the reference date (plus overlapping multi-day ranges)
        // across ALL departments so both head_track_admin and head_track_encoder see every department's status.
        $allScorecardHeads = $encoderDepartmentIds === null
            ? $heads
            : $this->getSelectableHeads(null);

        $scorecardDayRecords = HeadTrack::with(['logs.status'])
            ->whereDate('date', $scorecardRefDateStr)
            ->orderBy('id')
            ->get();

        $entriesByHeadId = [];
        $latestRecordByHeadId = [];

        $overlappingRangeLogs = HeadTrackLog::with(['headTrack', 'status'])
            ->where('is_cancel', false)
            ->whereNotNull('start_date')
            ->whereNotNull('end_date')
            ->whereDate('start_date', '<=', $scorecardRefDateStr)
            ->whereDate('end_date', '>=', $scorecardRefDateStr)
            ->orderBy('id')
            ->get();

        foreach ($overlappingRangeLogs as $rangeLog) {
            if ($rangeLog->headTrack) {
                $hid = (int) $rangeLog->headTrack->employee_id;
                $entriesByHeadId[$hid][] = [
                    'log'    => $rangeLog,
                    'record' => $rangeLog->headTrack,
                ];
                $latestRecordByHeadId[$hid] = $rangeLog->headTrack;
            }
        }

        foreach ($scorecardDayRecords as $record) {
            $hid = (int) $record->employee_id;
            $latestRecordByHeadId[$hid] = $record;
            foreach ($record->logs as $log) {
                if (!$log->is_cancel) {
                    $entriesByHeadId[$hid][] = [
                        'log'    => $log,
                        'record' => $record,
                    ];
                }
            }
        }

        // Build per-department scorecards (color-coded on the left by Department Head's active status at date+time)
        $buildHeadEntry = function (HeadList $head) use ($entriesByHeadId, $latestRecordByHeadId, $scorecardRefMoment): array {
            $hid = (int) $head->id;
            $resolved = $this->resolveHeadTimeline($entriesByHeadId[$hid] ?? [], $scorecardRefMoment);
            $effective = $resolved['effective'];
            $upcoming = $resolved['upcoming'];
            $record = $effective['record'] ?? ($latestRecordByHeadId[$hid] ?? null);
            $name = $head->display_name;

            $statusTitle = $effective['status_title'] ?? null;
            $fallbackOnLeave = false;
            if (!$statusTitle && $head->status === HeadList::STATUS_ON_LEAVE) {
                $statusTitle = 'On Leave';
                $fallbackOnLeave = true;
            }

            $detailText = $effective['detail_text'] ?? ($fallbackOnLeave ? 'Marked On Leave' : null);

            return [
                'id'                => $hid,
                'name'              => $name,
                'initials'          => collect(explode(' ', trim($name)))
                    ->filter()
                    ->take(2)
                    ->map(fn ($p) => strtoupper(mb_substr($p, 0, 1)))
                    ->implode('') ?: 'NA',
                'position'          => $head->position,
                'is_oic'            => $head->isOic(),
                'division_id'       => $head->division_id ? (int) $head->division_id : null,
                'division'          => $head->division?->acronym ?: ($head->division?->title ?? ''),
                'division_full'     => $head->division?->title ?? '',
                'place'             => $head->place_of_assignment ?? '',
                'head_status'       => $head->status,
                'fallback_on_leave' => $fallbackOnLeave,
                'status_id'         => $effective['status_id'] ?? null,
                'status_title'      => $statusTitle,
                'detail_text'       => $detailText,
                'upcoming_title'    => $upcoming['status_title'] ?? null,
                'upcoming_time'     => $upcoming['start_label'] ?? null,
                'schedule'          => $resolved['schedule'],
                'record'            => $record,
                'has_log'           => !empty($resolved['schedule']),
            ];
        };

        // Group all active HeadList entries by department so every department with assigned
        // head(s) appears for both admins and encoders (styled grey when no log exists yet).
        $departmentScorecards = $allScorecardHeads
            ->groupBy('department_id')
            ->map(function ($deptHeads) use ($buildHeadEntry, $encoderDepartmentIds) {
                $first = $deptHeads->first();
                $dept = $first?->department;
                $entries = $deptHeads->map($buildHeadEntry)->values();

                $deptHead = $entries->first(fn ($e) => $e['position'] === HeadList::POSITION_DEPARTMENT_HEAD);

                // Separate department-level OICs (no division assigned) from division-level OICs (assigned to a division)
                $deptOics = $entries->filter(fn ($e) => !empty($e['is_oic']) && empty($e['division_id']))->values();
                $divOics  = $entries->filter(fn ($e) => !empty($e['is_oic']) && !empty($e['division_id']))->values();
                $divOnlyHeads = $entries->filter(fn ($e) => $e['position'] === HeadList::POSITION_DIVISION_HEAD)->values();

                // Combine Division Heads and Division-level OICs under Divisions (sorted by division, Head before OIC)
                $divHeads = $divOnlyHeads
                    ->concat($divOics)
                    ->sortBy(fn ($e) => strtolower(($e['division'] ?: 'zzz') . '|' . (!empty($e['is_oic']) ? '1' : '0') . '|' . $e['name']))
                    ->values();

                // Left-side color follows the Department Head's status (falls back to Department OIC, then Division Head/OIC)
                $primaryHead = $deptHead ?? $deptOics->first() ?? $divHeads->first();
                $deptId = $dept?->id ?? $first?->department_id;
                $canManage = $encoderDepartmentIds === null
                    || in_array((int) $deptId, $encoderDepartmentIds, true);

                return [
                    'department_id'   => $deptId,
                    'acronym'         => $dept?->acronym ?: ($dept?->title ?? 'Unassigned'),
                    'title'           => $dept?->title ?? 'Unassigned Department',
                    'primary_head'    => $primaryHead,
                    'department_head' => $deptHead,
                    'oics'            => $deptOics->all(),
                    'division_heads'  => $divHeads->all(),
                    'primary_status'  => $primaryHead['status_title'] ?? null,
                    'logged_count'    => $entries->where('has_log', true)->count(),
                    'total_heads'     => $entries->count(),
                    'can_manage'      => $canManage,
                ];
            })
            ->sortBy(fn ($card) => strtolower($card['acronym'] . ' ' . $card['title']))
            ->values();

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
                $encoderDepartmentIds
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
            'heads',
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
            'departmentScorecards',
            'isLiveWindow',
            'scorecardRefDateStr',
            'scopedDepartment',
            'scopedDepartments',
            'encoderMissingDepartment',
            'trendChartData'
        ));
    }

    /**
     * Determine whether the selected HeadTrackStatus requires a start & end date range
     * (e.g. "On Leave" or "On Foreign Travel").
     */
    private function isDateRangeRequiredStatus(?int $statusId): bool
    {
        if (!$statusId) {
            return false;
        }

        $title = HeadTrackStatus::where('id', $statusId)->value('title');
        if ($title === null) {
            return false;
        }

        $lower = strtolower($title);
        return str_contains($lower, 'leave') || str_contains($lower, 'foreign');
    }

    /**
     * Determine whether the selected HeadTrackStatus represents an "On Official Business" status.
     */
    private function isOfficialBusinessStatus(?int $statusId): bool
    {
        if (!$statusId) {
            return false;
        }

        $title = HeadTrackStatus::where('id', $statusId)->value('title');
        if ($title === null) {
            return false;
        }

        $lower = strtolower($title);
        return !str_contains($lower, 'leave')
            && !str_contains($lower, 'foreign')
            && str_contains($lower, 'official');
    }

    /**
     * Resolve (or create) the default status ID for a head from their head_list.place_of_assignment
     * (e.g. "BTC" -> "At BTC", "At Main Office" -> "At Main Office", blank -> "Present").
     */
    private function resolveDefaultStatusIdForHead(?HeadList $head, array &$cache = []): int
    {
        $place = trim((string) ($head?->place_of_assignment ?? ''));

        if ($place !== '') {
            $title = preg_match('/^at\s+/i', $place) ? $place : 'At ' . $place;
        } else {
            $title = 'Present';
        }

        $cacheKey = strtolower($title);
        if (isset($cache[$cacheKey])) {
            return $cache[$cacheKey];
        }

        $existing = HeadTrackStatus::whereRaw('LOWER(title) = ?', [$cacheKey])->first();
        if ($existing) {
            return $cache[$cacheKey] = (int) $existing->id;
        }

        return $cache[$cacheKey] = (int) HeadTrackStatus::create([
            'title'     => $title,
            'is_active' => true,
        ])->id;
    }

    /**
     * Quickly record a daily whereabouts check-in from the dashboard (supports multiple heads).
     */
    public function quickCheckin(Request $request)
    {
        if (!$request->has('employee_ids') && $request->filled('employee_id')) {
            $request->merge(['employee_ids' => [$request->input('employee_id')]]);
        }

        $statusId = $request->integer('head_track_status_id') ?: null;
        $requiresDateRange = $this->isDateRangeRequiredStatus($statusId);
        $isOfficialBusiness = !$requiresDateRange && $this->isOfficialBusinessStatus($statusId);
        $statusLabel = ($requiresDateRange && $statusId)
            ? (HeadTrackStatus::where('id', $statusId)->value('title') ?? 'this status')
            : 'this status';

        $validated = $request->validate([
            'employee_ids'         => 'required|array|min:1',
            'employee_ids.*'       => 'required|integer|distinct|exists:head_list,id',
            'head_track_status_id' => 'nullable|exists:head_track_status,id',
            'date'                 => ($requiresDateRange || $isOfficialBusiness) ? 'required|date' : 'nullable|date',
            'start_date'           => $requiresDateRange ? 'required|date' : 'nullable|date',
            'end_date'             => $requiresDateRange ? 'required|date|after_or_equal:start_date' : 'nullable|date|after_or_equal:start_date',
            'time_start'           => $isOfficialBusiness ? 'required|date_format:H:i' : 'nullable|date_format:H:i',
            'time_end'             => 'nullable|date_format:H:i|after:time_start',
        ], [
            'employee_ids.required'   => 'Please select at least one head or officer in charge.',
            'employee_ids.min'        => 'Please select at least one head or officer in charge.',
            'date.required'           => $isOfficialBusiness ? 'Date is required when logging On Official Business.' : "Date is required when logging {$statusLabel}.",
            'start_date.required'     => "Start date is required when logging {$statusLabel}.",
            'end_date.required'       => "End date is required when logging {$statusLabel}.",
            'end_date.after_or_equal' => 'End date must be on or after the start date.',
            'time_start.required'     => 'Time start is required when logging On Official Business.',
        ]);

        $employeeIds = array_values(array_unique(array_map('intval', $validated['employee_ids'])));
        foreach ($employeeIds as $headId) {
            $this->authorizeHeadListId($headId);
        }

        $explicitStatusId = !empty($validated['head_track_status_id'])
            ? (int) $validated['head_track_status_id']
            : null;
        $headsById = $explicitStatusId === null
            ? HeadList::whereIn('id', $employeeIds)->get()->keyBy('id')
            : collect();

        $date = $validated['date'] ?? $validated['start_date'] ?? today()->toDateString();
        $timeStart = $validated['time_start'] ?: now()->format('H:i');
        $timeEnd = $validated['time_end'] ?: null;

        DB::transaction(function () use ($employeeIds, $date, $explicitStatusId, $headsById, $isOfficialBusiness, $validated, $timeStart, $timeEnd) {
            $defaultStatusCache = [];
            foreach ($employeeIds as $headId) {
                $headStatusId = $explicitStatusId
                    ?? $this->resolveDefaultStatusIdForHead($headsById->get($headId), $defaultStatusCache);

                $headTrack = HeadTrack::firstOrCreate([
                    'date'        => $date,
                    'employee_id' => $headId,
                ]);

                $headTrack->logs()->create([
                    'head_track_status_id' => $headStatusId,
                    'start_date'           => $isOfficialBusiness ? null : ($validated['start_date'] ?? null),
                    'end_date'             => $isOfficialBusiness ? null : ($validated['end_date'] ?? null),
                    'time_start'           => $timeStart,
                    'time_end'             => $timeEnd,
                    'is_cancel'            => false,
                ]);
            }
        });

        $count = count($employeeIds);
        $message = $count === 1
            ? 'Daily status recorded successfully.'
            : "Daily status recorded for {$count} heads successfully.";

        return redirect()->route('headtrack.index')
            ->with('success', $message);
    }

    /**
     * Show the form for creating a new head track record.
     */
    public function create()
    {
        $encoderDepartmentIds = $this->encoderDepartmentIds();
        $heads = $this->getSelectableHeads($encoderDepartmentIds);
        $statuses = HeadTrackStatus::where('is_active', true)->orderBy('id')->get();

        return view('headtrack.create', compact('heads', 'statuses'));
    }

    /**
     * Store newly created head track record(s) and daily status log(s), defaulting to Place of Assignment.
     */
    public function store(Request $request)
    {
        if (!$request->has('employee_ids') && $request->filled('employee_id')) {
            $request->merge(['employee_ids' => [$request->input('employee_id')]]);
        }

        $statusId = $request->integer('head_track_status_id') ?: null;
        $requiresDateRange = $this->isDateRangeRequiredStatus($statusId);
        $isOfficialBusiness = !$requiresDateRange && $this->isOfficialBusinessStatus($statusId);
        $statusLabel = ($requiresDateRange && $statusId)
            ? (HeadTrackStatus::where('id', $statusId)->value('title') ?? 'this status')
            : 'this status';

        $validated = $request->validate([
            'employee_ids'         => 'required|array|min:1',
            'employee_ids.*'       => 'required|integer|distinct|exists:head_list,id',
            'date'                 => ($requiresDateRange || $isOfficialBusiness) ? 'required|date' : 'nullable|date',
            'head_track_status_id' => 'nullable|exists:head_track_status,id',
            'start_date'           => $requiresDateRange ? 'required|date' : 'nullable|date',
            'end_date'             => $requiresDateRange ? 'required|date|after_or_equal:start_date' : 'nullable|date|after_or_equal:start_date',
            'time_start'           => $isOfficialBusiness ? 'required|date_format:H:i' : 'nullable|date_format:H:i',
            'time_end'             => 'nullable|date_format:H:i|after:time_start',
        ], [
            'employee_ids.required'   => 'Please select at least one head or officer in charge.',
            'employee_ids.min'        => 'Please select at least one head or officer in charge.',
            'date.required'           => $isOfficialBusiness ? 'Date is required when logging On Official Business.' : "Date is required when logging {$statusLabel}.",
            'start_date.required'     => "Start date is required when logging {$statusLabel}.",
            'end_date.required'       => "End date is required when logging {$statusLabel}.",
            'end_date.after_or_equal' => 'End date must be on or after the start date.',
            'time_start.required'     => 'Time start is required when logging On Official Business.',
        ]);

        $employeeIds = array_values(array_unique(array_map('intval', $validated['employee_ids'])));
        foreach ($employeeIds as $headId) {
            $this->authorizeHeadListId($headId);
        }

        $explicitStatusId = !empty($validated['head_track_status_id'])
            ? (int) $validated['head_track_status_id']
            : null;
        $headsById = $explicitStatusId === null
            ? HeadList::whereIn('id', $employeeIds)->get()->keyBy('id')
            : collect();

        $date = $validated['date'] ?? $validated['start_date'] ?? today()->toDateString();
        $timeStart = $validated['time_start'] ?: now()->format('H:i');
        $timeEnd = $validated['time_end'] ?: null;

        $createdTracks = DB::transaction(function () use ($employeeIds, $date, $explicitStatusId, $headsById, $isOfficialBusiness, $validated, $timeStart, $timeEnd) {
            $tracks = [];
            $defaultStatusCache = [];
            foreach ($employeeIds as $headId) {
                $headStatusId = $explicitStatusId
                    ?? $this->resolveDefaultStatusIdForHead($headsById->get($headId), $defaultStatusCache);

                $headTrack = HeadTrack::firstOrCreate([
                    'date'        => $date,
                    'employee_id' => $headId,
                ]);

                $headTrack->logs()->create([
                    'head_track_status_id' => $headStatusId,
                    'start_date'           => $isOfficialBusiness ? null : ($validated['start_date'] ?? null),
                    'end_date'             => $isOfficialBusiness ? null : ($validated['end_date'] ?? null),
                    'time_start'           => $timeStart,
                    'time_end'             => $timeEnd,
                    'is_cancel'            => false,
                ]);

                $tracks[] = $headTrack;
            }
            return $tracks;
        });

        $count = count($createdTracks);
        if ($count === 1) {
            return redirect()->route('headtrack.show', $createdTracks[0])
                ->with('success', 'Daily status recorded successfully.');
        }

        return redirect()->route('headtrack.index')
            ->with('success', "Daily status recorded for {$count} heads successfully.");
    }

    /**
     * Display the specified head track record with its logs.
     */
    public function show(HeadTrack $headtrack)
    {
        $this->authorizeHeadTrack($headtrack);

        $headtrack->load(['employee.employee', 'employee.department', 'employee.division', 'logs.status']);
        $statuses = HeadTrackStatus::where('is_active', true)->orderBy('title')->get();

        return view('headtrack.show', compact('headtrack', 'statuses'));
    }

    /**
     * Show the form for editing a head track record.
     */
    public function edit(HeadTrack $headtrack)
    {
        $this->authorizeHeadTrack($headtrack);

        $encoderDepartmentIds = $this->encoderDepartmentIds();
        $heads = $this->getSelectableHeads($encoderDepartmentIds, (int) $headtrack->employee_id);

        return view('headtrack.edit', compact('headtrack', 'heads'));
    }

    /**
     * Update the specified head track record.
     */
    public function update(Request $request, HeadTrack $headtrack)
    {
        $this->authorizeHeadTrack($headtrack);

        $validated = $request->validate([
            'date'        => 'required|date',
            'employee_id' => 'required|exists:head_list,id',
        ]);

        $this->authorizeHeadListId((int) $validated['employee_id']);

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

        $statusId = $request->integer('head_track_status_id') ?: null;
        $requiresDateRange = $this->isDateRangeRequiredStatus($statusId);
        $isOfficialBusiness = !$requiresDateRange && $this->isOfficialBusinessStatus($statusId);
        $statusLabel = ($requiresDateRange && $statusId)
            ? (HeadTrackStatus::where('id', $statusId)->value('title') ?? 'this status')
            : 'this status';

        $validated = $request->validate([
            'head_track_status_id' => 'required|exists:head_track_status,id',
            'start_date'           => $requiresDateRange ? 'required|date' : 'nullable|date',
            'end_date'             => $requiresDateRange ? 'required|date|after_or_equal:start_date' : 'nullable|date|after_or_equal:start_date',
            'time_start'           => $isOfficialBusiness ? 'required|date_format:H:i' : 'nullable|date_format:H:i',
            'time_end'             => 'nullable|date_format:H:i|after:time_start',
            'is_cancel'            => 'boolean',
        ], [
            'start_date.required'     => "Start date is required when logging {$statusLabel}.",
            'end_date.required'       => "End date is required when logging {$statusLabel}.",
            'end_date.after_or_equal' => 'End date must be on or after the start date.',
            'time_start.required'     => 'Time start is required when logging On Official Business.',
        ]);

        if ($isOfficialBusiness) {
            $validated['start_date'] = null;
            $validated['end_date'] = null;
        }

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
            'subtitle'  => 'nullable|string|max:255',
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
            'subtitle'  => 'nullable|string|max:255',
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
