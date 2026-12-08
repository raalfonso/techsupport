<?php

namespace App\Http\Controllers;

use App\Exports\AuthAssignmentsExport;
use App\Imports\AuthAssignmentsImport;
use App\Models\AuthAssignment;
use App\Models\AuthItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;

class AuthAssignmentController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $type = trim((string) $request->input('type', ''));
        $itemFilter = trim((string) $request->input('item_name', ''));

        $query = AuthAssignment::with(['user', 'authItem']);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', function ($qu) use ($search) {
                    $qu->where('name', 'like', '%' . $search . '%')
                        ->orWhere('email', 'like', '%' . $search . '%');
                })
                ->orWhere('item_name', 'like', '%' . $search . '%');
            });
        }

        if ($type !== '') {
            $query->whereHas('authItem', function ($q) use ($type) {
                $q->where('type', $type);
            });
        }

        if ($itemFilter !== '') {
            $query->where('item_name', $itemFilter);
        }

        $assignments = $query->latest()->paginate(10)->withQueryString();
        $authItems = AuthItem::orderBy('type')->orderBy('name')->get();

        $stats = [
            'total' => AuthAssignment::count(),
            'users' => AuthAssignment::distinct('user_id')->count('user_id'),
            'roles' => AuthAssignment::whereHas('authItem', fn ($q) => $q->where('type', 'role'))->count(),
            'permissions' => AuthAssignment::whereHas('authItem', fn ($q) => $q->where('type', '!=', 'role'))->count(),
        ];

        return view('auth-assignment.index', compact('assignments', 'authItems', 'stats'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'item_name' => 'required|exists:auth_item,name',
        ], [
            'user_id.required' => 'Please select a valid user from the search suggestions.',
        ]);

        $exists = AuthAssignment::where('user_id', $validated['user_id'])
            ->where('item_name', $validated['item_name'])
            ->exists();

        if ($exists) {
            return redirect()
                ->route('auth-assignment.index')
                ->with('error', "That user is already assigned '{$validated['item_name']}'.");
        }

        AuthAssignment::create($validated);

        return redirect()
            ->route('auth-assignment.index')
            ->with('success', 'Assignment created successfully.');
    }

    public function update(Request $request, AuthAssignment $authAssignment)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'item_name' => 'required|exists:auth_item,name',
        ], [
            'user_id.required' => 'Please select a valid user from the search suggestions.',
        ]);

        $duplicate = AuthAssignment::where('user_id', $validated['user_id'])
            ->where('item_name', $validated['item_name'])
            ->where('id', '!=', $authAssignment->id)
            ->exists();

        if ($duplicate) {
            return redirect()
                ->route('auth-assignment.index')
                ->with('error', "That user is already assigned '{$validated['item_name']}'.");
        }

        $authAssignment->update($validated);

        return redirect()
            ->route('auth-assignment.index')
            ->with('success', 'Assignment updated successfully.');
    }

    public function destroy(AuthAssignment $authAssignment)
    {
        $authAssignment->delete();

        return redirect()
            ->route('auth-assignment.index')
            ->with('success', 'Assignment removed successfully.');
    }

    public function export(Request $request)
    {
        $format = strtolower((string) $request->query('format', 'xlsx'));
        $filters = $request->only(['search', 'type', 'item_name']);
        $timestamp = now()->format('Y-m-d_His');

        if ($format === 'csv') {
            return Excel::download(
                new AuthAssignmentsExport($filters),
                "auth_assignments_{$timestamp}.csv",
                ExcelFormat::CSV
            );
        }

        return Excel::download(
            new AuthAssignmentsExport($filters),
            "auth_assignments_{$timestamp}.xlsx",
            ExcelFormat::XLSX
        );
    }

    public function downloadTemplate()
    {
        $sampleItem = AuthItem::orderBy('type')->orderBy('name')->value('name') ?? 'Administrator';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="auth_assignments_template.csv"',
        ];

        return response()->stream(function () use ($sampleItem) {
            $output = fopen('php://output', 'w');
            // UTF-8 BOM for clean Excel opening
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['user_email', 'item_name']);
            fputcsv($output, ['user@example.com', $sampleItem]);
            fclose($output);
        }, 200, $headers);
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt,xlsx,xls|max:5120',
        ], [
            'file.required' => 'Please select a CSV or Excel file to import.',
            'file.mimes' => 'The uploaded file must be a CSV or Excel file (.csv, .xlsx, .xls).',
            'file.max' => 'The file size must not exceed 5 MB.',
        ]);

        try {
            $import = new AuthAssignmentsImport();

            DB::transaction(function () use ($import, $request) {
                Excel::import($import, $request->file('file'));
            });

            $parts = [];
            if ($import->importedCount > 0) {
                $parts[] = "{$import->importedCount} " . ($import->importedCount === 1 ? 'assignment added' : 'assignments added');
            }
            if ($import->skippedCount > 0) {
                $parts[] = "{$import->skippedCount} skipped (already assigned)";
            }

            $redirect = redirect()->route('auth-assignment.index');

            if (!empty($import->rowErrors)) {
                $redirect->with('import_errors', $import->rowErrors);
            }

            if ($import->importedCount === 0 && $import->skippedCount === 0 && !empty($import->rowErrors)) {
                return $redirect->with('error', 'No assignments were imported. Please review the row issues below.');
            }

            $summary = !empty($parts)
                ? 'Import complete: ' . implode(', ', $parts) . '.'
                : 'Import complete: no new rows were found in the file.';

            return $redirect->with('success', $summary);
        } catch (\Throwable $e) {
            return redirect()
                ->route('auth-assignment.index')
                ->with('error', 'Import failed: ' . $e->getMessage());
        }
    }
}
