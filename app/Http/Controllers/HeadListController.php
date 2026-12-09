<?php

namespace App\Http\Controllers;

use App\Exports\HeadListExport;
use App\Imports\HeadListImport;
use App\Models\Department;
use App\Models\Division;
use App\Models\EmployeeMasterlist;
use App\Models\HeadList;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;

class HeadListController extends Controller
{
    /**
     * Display the list of Department Heads, Division Heads, and Officers in Charge.
     */
    public function index(Request $request)
    {
        $type = $request->query('type', 'department');
        if (!in_array($type, ['department', 'division', 'oic', 'all'], true)) {
            $type = 'department';
        }

        $search = trim((string) $request->input('search', ''));
        $departmentId = $request->input('department_id');
        $divisionId = $request->input('division_id');
        $status = trim((string) $request->input('status', ''));

        $query = HeadList::with(['employee', 'department', 'division'])
            ->orderByRaw("CASE status WHEN 'On Leave' THEN 0 WHEN 'Active' THEN 1 ELSE 2 END")
            ->latest('id');

        if ($type === 'department') {
            $query->where('position', HeadList::POSITION_DEPARTMENT_HEAD);
        } elseif ($type === 'division') {
            $query->where('position', HeadList::POSITION_DIVISION_HEAD);
        } elseif ($type === 'oic') {
            $query->where('position', HeadList::POSITION_OIC);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('employee_number', 'like', '%' . $search . '%')
                    ->orWhere('position', 'like', '%' . $search . '%')
                    ->orWhere('place_of_assignment', 'like', '%' . $search . '%')
                    ->orWhereHas('employee', function ($eq) use ($search) {
                        $eq->where('first_name', 'like', '%' . $search . '%')
                            ->orWhere('last_name', 'like', '%' . $search . '%')
                            ->orWhere('middle_name', 'like', '%' . $search . '%')
                            ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ['%' . $search . '%']);
                    })
                    ->orWhereHas('department', function ($dq) use ($search) {
                        $dq->where('title', 'like', '%' . $search . '%')
                            ->orWhere('acronym', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('division', function ($vq) use ($search) {
                        $vq->where('title', 'like', '%' . $search . '%')
                            ->orWhere('acronym', 'like', '%' . $search . '%');
                    });
            });
        }

        if ($departmentId !== null && $departmentId !== '') {
            $query->where('department_id', $departmentId);
        }

        if ($divisionId !== null && $divisionId !== '') {
            $query->where('division_id', $divisionId);
        }

        if ($status !== '' && in_array($status, HeadList::STATUSES, true)) {
            $query->where('status', $status);
        }

        $heads = $query->paginate(15)->withQueryString();

        $departments = Department::orderBy('title', 'asc')->get(['id', 'title', 'acronym', 'active']);
        $divisions = Division::orderBy('title', 'asc')->get(['id', 'title', 'acronym', 'department_id', 'active']);

        $stats = [
            'department_heads' => HeadList::where('position', HeadList::POSITION_DEPARTMENT_HEAD)->count(),
            'division_heads' => HeadList::where('position', HeadList::POSITION_DIVISION_HEAD)->count(),
            'on_leave' => HeadList::where('status', HeadList::STATUS_ON_LEAVE)->count(),
            'active_oics' => HeadList::where('position', HeadList::POSITION_OIC)
                ->where('status', HeadList::STATUS_ACTIVE)
                ->count(),
            'all_oics' => HeadList::where('position', HeadList::POSITION_OIC)->count(),
            'total' => HeadList::count(),
        ];

        // Map active OICs by department / division so On Leave heads show who is currently covering
        $activeOics = HeadList::with('employee')
            ->where('position', HeadList::POSITION_OIC)
            ->where('status', HeadList::STATUS_ACTIVE)
            ->latest('id')
            ->get();

        $activeOicsByScope = [];
        foreach ($activeOics as $oic) {
            $scopeKey = $oic->division_id
                ? 'div:' . $oic->division_id
                : 'dept:' . $oic->department_id;

            $activeOicsByScope[$scopeKey][] = $oic;
        }

        return view('headtrack.heads.index', compact(
            'heads',
            'type',
            'departments',
            'divisions',
            'stats',
            'activeOicsByScope'
        ));
    }

    /**
     * Store a new Department Head, Division Head, or manual Officer in Charge.
     */
    public function store(Request $request)
    {
        $validated = $this->validateHeadPayload($request);

        // Enforce division belongs to selected department when division_id is provided
        if (!empty($validated['division_id'])) {
            $belongs = Division::where('id', $validated['division_id'])
                ->where('department_id', $validated['department_id'])
                ->exists();

            if (!$belongs) {
                return redirect()
                    ->back()
                    ->withInput()
                    ->with('error', 'The selected division does not belong to the chosen department.');
            }
        }

        // Default place_of_assignment from employee masterlist if left blank
        if (empty($validated['place_of_assignment'])) {
            $employee = EmployeeMasterlist::where('employee_number', $validated['employee_number'])->first();
            $validated['place_of_assignment'] = $employee?->place_of_assignment;
        }

        HeadList::create($validated);

        $redirectType = $this->resolveRedirectType($request, $validated['position']);

        $label = $validated['position'] === HeadList::POSITION_OIC
            ? 'Officer in Charge assigned successfully.'
            : "{$validated['position']} added successfully.";

        return redirect()
            ->route('headtrack.heads.index', ['type' => $redirectType])
            ->with('success', $label);
    }

    /**
     * Update an existing HeadList entry.
     */
    public function update(Request $request, HeadList $headList)
    {
        $validated = $this->validateHeadPayload($request);

        if (!empty($validated['division_id'])) {
            $belongs = Division::where('id', $validated['division_id'])
                ->where('department_id', $validated['department_id'])
                ->exists();

            if (!$belongs) {
                return redirect()
                    ->back()
                    ->withInput()
                    ->with('error', 'The selected division does not belong to the chosen department.');
            }
        }

        $headList->update($validated);

        $redirectType = $this->resolveRedirectType($request, $validated['position']);

        return redirect()
            ->route('headtrack.heads.index', ['type' => $redirectType])
            ->with('success', 'Head record updated successfully.');
    }

    /**
     * Quickly toggle status (Active, On Leave, Inactive) from the list.
     */
    public function updateStatus(Request $request, HeadList $headList)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(HeadList::STATUSES)],
        ]);

        $headList->update(['status' => $validated['status']]);

        $redirectType = $request->input('return_type', 'department');
        if (!in_array($redirectType, ['department', 'division', 'oic', 'all'], true)) {
            $redirectType = 'department';
        }

        $message = $validated['status'] === HeadList::STATUS_ON_LEAVE
            ? 'Status set to On Leave. You can now manually assign an Officer in Charge.'
            : "Status updated to {$validated['status']}.";

        return redirect()
            ->route('headtrack.heads.index', ['type' => $redirectType])
            ->with('success', $message);
    }

    /**
     * Remove a HeadList entry.
     */
    public function destroy(Request $request, HeadList $headList)
    {
        $headList->delete();

        $redirectType = $request->input('return_type', 'department');
        if (!in_array($redirectType, ['department', 'division', 'oic', 'all'], true)) {
            $redirectType = 'department';
        }

        return redirect()
            ->route('headtrack.heads.index', ['type' => $redirectType])
            ->with('success', 'Head record removed successfully.');
    }

    /**
     * Export Department Heads, Division Heads, OICs, or All Heads as Excel or CSV.
     */
    public function export(Request $request)
    {
        $type = $request->query('type', 'all');
        if (!in_array($type, ['department', 'division', 'oic', 'all'], true)) {
            $type = 'all';
        }

        $format = strtolower((string) $request->query('format', 'xlsx'));
        $filters = [
            'type' => $type,
            'search' => $request->query('search'),
            'department_id' => $request->query('department_id'),
            'division_id' => $request->query('division_id'),
            'status' => $request->query('status'),
        ];

        $prefix = match ($type) {
            'department' => 'department_heads',
            'division' => 'division_heads',
            'oic' => 'officers_in_charge',
            default => 'head_list',
        };
        $timestamp = now()->format('Y-m-d_His');

        if ($format === 'csv') {
            return Excel::download(
                new HeadListExport($filters),
                "{$prefix}_{$timestamp}.csv",
                ExcelFormat::CSV
            );
        }

        return Excel::download(
            new HeadListExport($filters),
            "{$prefix}_{$timestamp}.xlsx",
            ExcelFormat::XLSX
        );
    }

    /**
     * Download a context-aware CSV import template for Department Heads, Division Heads, or OICs.
     */
    public function downloadTemplate(Request $request)
    {
        $type = $request->query('type', 'department');
        if (!in_array($type, ['department', 'division', 'oic', 'all'], true)) {
            $type = 'department';
        }

        $sampleDept = Department::where('active', true)->orderBy('id', 'asc')->first();
        $sampleDiv = $sampleDept
            ? Division::where('department_id', $sampleDept->id)->orderBy('id', 'asc')->first()
            : Division::orderBy('id', 'asc')->first();

        $deptVal = $sampleDept?->acronym ?: ($sampleDept?->title ?? 'ICTD');
        $divVal = $sampleDiv?->acronym ?: ($sampleDiv?->title ?? 'ITD');

        $filename = match ($type) {
            'department' => 'department_heads_template.csv',
            'division' => 'division_heads_template.csv',
            'oic' => 'officers_in_charge_template.csv',
            default => 'head_list_template.csv',
        };

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        return response()->stream(function () use ($type, $deptVal, $divVal) {
            $output = fopen('php://output', 'w');
            // UTF-8 BOM for clean Excel opening
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['employee_number', 'position', 'department', 'division', 'place_of_assignment', 'status']);

            if ($type === 'department') {
                fputcsv($output, ['EMP001', HeadList::POSITION_DEPARTMENT_HEAD, $deptVal, '', 'Main Office', HeadList::STATUS_ACTIVE]);
            } elseif ($type === 'division') {
                fputcsv($output, ['EMP002', HeadList::POSITION_DIVISION_HEAD, $deptVal, $divVal, 'Main Office', HeadList::STATUS_ACTIVE]);
            } elseif ($type === 'oic') {
                fputcsv($output, ['EMP003', HeadList::POSITION_OIC, $deptVal, '', 'Main Office', HeadList::STATUS_ACTIVE]);
                fputcsv($output, ['EMP004', HeadList::POSITION_OIC, $deptVal, $divVal, 'Main Office', HeadList::STATUS_ACTIVE]);
            } else {
                fputcsv($output, ['EMP001', HeadList::POSITION_DEPARTMENT_HEAD, $deptVal, '', 'Main Office', HeadList::STATUS_ACTIVE]);
                fputcsv($output, ['EMP002', HeadList::POSITION_DIVISION_HEAD, $deptVal, $divVal, 'Main Office', HeadList::STATUS_ACTIVE]);
                fputcsv($output, ['EMP003', HeadList::POSITION_OIC, $deptVal, '', 'Main Office', HeadList::STATUS_ACTIVE]);
            }

            fclose($output);
        }, 200, $headers);
    }

    /**
     * Import Department Heads, Division Heads, and/or Officers in Charge from CSV or Excel.
     */
    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt,xlsx,xls|max:5120',
            'update_existing' => 'sometimes|boolean',
        ], [
            'file.required' => 'Please select a CSV or Excel file to import.',
            'file.mimes' => 'The uploaded file must be a CSV or Excel file (.csv, .xlsx, .xls).',
            'file.max' => 'The file size must not exceed 5 MB.',
        ]);

        $returnType = $request->input('return_type', 'department');
        if (!in_array($returnType, ['department', 'division', 'oic', 'all'], true)) {
            $returnType = 'department';
        }

        $defaultPosition = match ($returnType) {
            'department' => HeadList::POSITION_DEPARTMENT_HEAD,
            'division' => HeadList::POSITION_DIVISION_HEAD,
            'oic' => HeadList::POSITION_OIC,
            default => null,
        };

        try {
            $import = new HeadListImport($defaultPosition, $request->boolean('update_existing'));

            DB::transaction(function () use ($import, $request) {
                Excel::import($import, $request->file('file'));
            });

            $parts = [];
            if ($import->importedCount > 0) {
                $parts[] = "{$import->importedCount} " . ($import->importedCount === 1 ? 'record added' : 'records added');
            }
            if ($import->updatedCount > 0) {
                $parts[] = "{$import->updatedCount} updated";
            }
            if ($import->skippedCount > 0) {
                $parts[] = "{$import->skippedCount} skipped (already exists)";
            }

            $redirect = redirect()->route('headtrack.heads.index', ['type' => $returnType]);

            if (!empty($import->rowErrors)) {
                $redirect->with('import_errors', $import->rowErrors);
            }

            if ($import->importedCount === 0 && $import->updatedCount === 0 && $import->skippedCount === 0 && !empty($import->rowErrors)) {
                return $redirect->with('error', 'No records were imported. Please review the row issues below.');
            }

            $summary = !empty($parts)
                ? 'Import complete: ' . implode(', ', $parts) . '.'
                : 'Import complete: no rows were processed from the file.';

            return $redirect->with('success', $summary);
        } catch (\Throwable $e) {
            return redirect()
                ->route('headtrack.heads.index', ['type' => $returnType])
                ->with('error', 'Import failed: ' . $e->getMessage());
        }
    }

    /**
     * AJAX autocomplete search against employee_masterlists.
     */
    public function searchEmployees(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $query = EmployeeMasterlist::with('department')
            ->orderBy('last_name')
            ->orderBy('first_name');

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('employee_number', 'like', '%' . $q . '%')
                    ->orWhere('first_name', 'like', '%' . $q . '%')
                    ->orWhere('last_name', 'like', '%' . $q . '%')
                    ->orWhere('middle_name', 'like', '%' . $q . '%')
                    ->orWhere('email', 'like', '%' . $q . '%')
                    ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ['%' . $q . '%']);
            });
        }

        $employees = $query->limit(15)->get()->map(fn ($e) => [
            'employee_number' => $e->employee_number,
            'full_name' => mb_strtoupper(trim(implode(' ', array_filter([
                trim((string) ($e->first_name ?? '')),
                trim((string) ($e->last_name ?? '')),
            ]))), 'UTF-8'),
            'position' => $e->position ?? '',
            'place_of_assignment' => $e->place_of_assignment ?? '',
            'department_id' => $e->department_id,
            'department_title' => $e->department?->title ?? '',
            'department_acronym' => $e->department?->acronym ?? '',
            'employment_status' => $e->employment_status ?? '',
        ]);

        return response()->json($employees);
    }

    private function validateHeadPayload(Request $request): array
    {
        $validated = $request->validate([
            'employee_number' => ['required', 'string', 'exists:employee_masterlists,employee_number'],
            'department_id' => ['required', 'exists:departments,id'],
            'division_id' => [
                'nullable',
                'exists:divisions,id',
                Rule::requiredIf(fn () => $request->input('position') === HeadList::POSITION_DIVISION_HEAD),
            ],
            'place_of_assignment' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(HeadList::STATUSES)],
            'position' => ['required', Rule::in(HeadList::POSITIONS)],
        ], [
            'employee_number.required' => 'Please select an employee from the masterlist.',
            'employee_number.exists' => 'The selected employee number does not exist in the masterlist.',
            'division_id.required' => 'A division is required when assigning a Division Head.',
        ]);

        if ($validated['position'] === HeadList::POSITION_DEPARTMENT_HEAD) {
            $validated['division_id'] = null;
        }

        return $validated;
    }

    private function resolveRedirectType(Request $request, string $position): string
    {
        $returnType = $request->input('return_type');
        if (in_array($returnType, ['department', 'division', 'oic', 'all'], true)) {
            return $returnType;
        }

        return match ($position) {
            HeadList::POSITION_DIVISION_HEAD => 'division',
            HeadList::POSITION_OIC => 'oic',
            default => 'department',
        };
    }
}
