<?php

namespace App\Http\Controllers;

use App\Exports\DepartmentsExport;
use App\Http\Requests\StoreDepartmentRequest;
use App\Http\Requests\UpdateDepartmentRequest;
use App\Imports\DepartmentsImport;
use App\Models\Department;
use App\Models\Division;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;

class DepartmentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $status = $request->input('status');

        $query = Department::withCount(['divisions', 'employees'])
            ->orderBy('id', 'asc');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', '%' . $search . '%')
                    ->orWhere('acronym', 'like', '%' . $search . '%');
            });
        }

        if ($status === '1' || $status === '0') {
            $query->where('active', (bool) $status);
        }

        $departments = $query->paginate(10)->withQueryString();

        $stats = [
            'total' => Department::count(),
            'active' => Department::where('active', true)->count(),
            'inactive' => Department::where('active', false)->count(),
            'divisions' => Division::count(),
        ];

        return view('department.index', compact('departments', 'stats'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('department.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreDepartmentRequest $request)
    {
        $validated = $request->validated();
        $validated['active'] = $request->has('active')
            ? $request->boolean('active')
            : true;

        Department::create($validated);

        return redirect()
            ->route('department.index')
            ->with('success', 'Department created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Department $department)
    {
        $department->load([
            'divisions' => fn ($q) => $q->orderBy('title', 'asc'),
        ])->loadCount(['divisions', 'employees']);

        return view('department.show', compact('department'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Department $department)
    {
        return view('department.edit', compact('department'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateDepartmentRequest $request, Department $department)
    {
        $department->update($request->validated());

        return redirect()
            ->route('department.index')
            ->with('success', 'Department updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Department $department)
    {
        $department->delete();

        return redirect()
            ->route('department.index')
            ->with('success', 'Department deleted successfully.');
    }

    /**
     * Export departments (respecting active filters) as Excel (.xlsx) or CSV (.csv).
     */
    public function export(Request $request)
    {
        $format = strtolower((string) $request->query('format', 'xlsx'));
        $filters = [
            'search' => $request->query('search'),
            'status' => $request->query('status'),
        ];

        $timestamp = now()->format('Y-m-d_His');

        if ($format === 'csv') {
            return Excel::download(
                new DepartmentsExport($filters),
                "departments_{$timestamp}.csv",
                ExcelFormat::CSV
            );
        }

        return Excel::download(
            new DepartmentsExport($filters),
            "departments_{$timestamp}.xlsx",
            ExcelFormat::XLSX
        );
    }

    /**
     * Download a sample CSV template for department imports.
     */
    public function downloadTemplate()
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="departments_template.csv"',
        ];

        return response()->stream(function () {
            $output = fopen('php://output', 'w');
            // UTF-8 BOM for clean Excel opening
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['title', 'acronym', 'active']);
            fputcsv($output, ['Information and Communications Technology Department', 'ICTD', 'Active']);
            fclose($output);
        }, 200, $headers);
    }

    /**
     * Import departments from an uploaded CSV or Excel file.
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

        try {
            $updateExisting = $request->boolean('update_existing');
            $import = new DepartmentsImport($updateExisting);

            DB::transaction(function () use ($import, $request) {
                Excel::import($import, $request->file('file'));
            });

            $parts = [];
            if ($import->importedCount > 0) {
                $parts[] = "{$import->importedCount} " . ($import->importedCount === 1 ? 'department added' : 'departments added');
            }
            if ($import->updatedCount > 0) {
                $parts[] = "{$import->updatedCount} updated";
            }
            if ($import->skippedCount > 0) {
                $parts[] = "{$import->skippedCount} skipped (acronym already exists)";
            }

            $redirect = redirect()->route('department.index');

            if (!empty($import->rowErrors)) {
                $redirect->with('import_errors', $import->rowErrors);
            }

            if ($import->importedCount === 0 && $import->updatedCount === 0 && $import->skippedCount === 0 && !empty($import->rowErrors)) {
                return $redirect->with('error', 'No departments were imported. Please review the row issues below.');
            }

            $summary = !empty($parts)
                ? 'Import complete: ' . implode(', ', $parts) . '.'
                : 'Import complete: no rows were processed from the file.';

            return $redirect->with('success', $summary);
        } catch (\Throwable $e) {
            return redirect()
                ->route('department.index')
                ->with('error', 'Import failed: ' . $e->getMessage());
        }
    }
}
