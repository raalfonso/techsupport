<?php

namespace App\Http\Controllers;

use App\Exports\DivisionsExport;
use App\Imports\DivisionsImport;
use App\Models\Department;
use App\Models\Division;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;

class DivisionController extends Controller
{
    /**
     * Display a listing of the divisions.
     */
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $departmentId = $request->input('department_id');
        $status = $request->input('status');

        $query = Division::with('department')->orderBy('id', 'asc');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', '%' . $search . '%')
                    ->orWhere('acronym', 'like', '%' . $search . '%')
                    ->orWhereHas('department', function ($dq) use ($search) {
                        $dq->where('title', 'like', '%' . $search . '%')
                            ->orWhere('acronym', 'like', '%' . $search . '%');
                    });
            });
        }

        if ($departmentId !== null && $departmentId !== '') {
            $query->where('department_id', $departmentId);
        }

        if ($status === '1' || $status === '0') {
            $query->where('active', (bool) $status);
        }

        $divisions = $query->paginate(10)->withQueryString();
        $departments = Department::orderBy('title', 'asc')->get();

        $stats = [
            'total' => Division::count(),
            'active' => Division::where('active', true)->count(),
            'inactive' => Division::where('active', false)->count(),
            'departments' => Division::distinct('department_id')->count('department_id'),
        ];

        return view('division.index', compact('divisions', 'departments', 'stats'));
    }

    /**
     * Show the form for creating a new division.
     */
    public function create()
    {
        $departments = Department::where('active', true)->orderBy('title', 'asc')->get();

        return view('division.create', compact('departments'));
    }

    /**
     * Store a newly created division in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'acronym' => 'required|string|max:50|unique:divisions,acronym',
            'department_id' => 'required|exists:departments,id',
            'active' => 'sometimes|boolean',
        ]);

        $validated['active'] = $request->has('active')
            ? $request->boolean('active')
            : true;

        Division::create($validated);

        return redirect()
            ->route('division.index')
            ->with('success', 'Division created successfully.');
    }

    /**
     * Display the specified division.
     */
    public function show(Division $division)
    {
        $division->load('department');

        return view('division.show', compact('division'));
    }

    /**
     * Show the form for editing the specified division.
     */
    public function edit(Division $division)
    {
        $departments = Department::orderBy('title', 'asc')->get();

        return view('division.edit', compact('division', 'departments'));
    }

    /**
     * Update the specified division in storage.
     */
    public function update(Request $request, Division $division)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'acronym' => 'required|string|max:50|unique:divisions,acronym,' . $division->id,
            'department_id' => 'required|exists:departments,id',
            'active' => 'required|boolean',
        ]);

        $division->update($validated);

        return redirect()
            ->route('division.index')
            ->with('success', 'Division updated successfully.');
    }

    /**
     * Remove the specified division from storage.
     */
    public function destroy(Division $division)
    {
        $division->delete();

        return redirect()
            ->route('division.index')
            ->with('success', 'Division deleted successfully.');
    }

    /**
     * Export divisions (respecting active filters) as Excel (.xlsx) or CSV (.csv).
     */
    public function export(Request $request)
    {
        $format = strtolower((string) $request->query('format', 'xlsx'));
        $filters = [
            'search' => $request->query('search'),
            'department_id' => $request->query('department_id'),
            'status' => $request->query('status'),
        ];

        $timestamp = now()->format('Y-m-d_His');

        if ($format === 'csv') {
            return Excel::download(
                new DivisionsExport($filters),
                "divisions_{$timestamp}.csv",
                ExcelFormat::CSV
            );
        }

        return Excel::download(
            new DivisionsExport($filters),
            "divisions_{$timestamp}.xlsx",
            ExcelFormat::XLSX
        );
    }

    /**
     * Download a sample CSV template for division imports.
     */
    public function downloadTemplate()
    {
        $sampleDept = Department::where('active', true)->orderBy('id', 'asc')->first();
        $deptValue = $sampleDept?->acronym ?: ($sampleDept?->id ?? 'ICTD');

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="divisions_template.csv"',
        ];

        return response()->stream(function () use ($deptValue) {
            $output = fopen('php://output', 'w');
            // UTF-8 BOM for clean Excel opening
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['title', 'acronym', 'department', 'active']);
            fputcsv($output, ['Information Technology Division', 'ITD', $deptValue, 'Active']);
            fclose($output);
        }, 200, $headers);
    }

    /**
     * Import divisions from an uploaded CSV or Excel file.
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
            $import = new DivisionsImport($updateExisting);

            DB::transaction(function () use ($import, $request) {
                Excel::import($import, $request->file('file'));
            });

            $parts = [];
            if ($import->importedCount > 0) {
                $parts[] = "{$import->importedCount} " . ($import->importedCount === 1 ? 'division added' : 'divisions added');
            }
            if ($import->updatedCount > 0) {
                $parts[] = "{$import->updatedCount} updated";
            }
            if ($import->skippedCount > 0) {
                $parts[] = "{$import->skippedCount} skipped (acronym already exists)";
            }

            $redirect = redirect()->route('division.index');

            if (!empty($import->rowErrors)) {
                $redirect->with('import_errors', $import->rowErrors);
            }

            if ($import->importedCount === 0 && $import->updatedCount === 0 && $import->skippedCount === 0 && !empty($import->rowErrors)) {
                return $redirect->with('error', 'No divisions were imported. Please review the row issues below.');
            }

            $summary = !empty($parts)
                ? 'Import complete: ' . implode(', ', $parts) . '.'
                : 'Import complete: no rows were processed from the file.';

            return $redirect->with('success', $summary);
        } catch (\Throwable $e) {
            return redirect()
                ->route('division.index')
                ->with('error', 'Import failed: ' . $e->getMessage());
        }
    }
}
