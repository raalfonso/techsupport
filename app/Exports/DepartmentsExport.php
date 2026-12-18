<?php

namespace App\Exports;

use App\Models\Department;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class DepartmentsExport implements FromCollection, WithHeadings, WithMapping, WithStyles, ShouldAutoSize
{
    private array $filters;

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    public function collection()
    {
        $query = Department::withCount('divisions')->orderBy('id', 'asc');

        $search = trim((string) ($this->filters['search'] ?? ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', '%' . $search . '%')
                    ->orWhere('acronym', 'like', '%' . $search . '%');
            });
        }

        $status = $this->filters['status'] ?? null;
        if ($status === '1' || $status === '0') {
            $query->where('active', (bool) $status);
        }

        return $query->get();
    }

    public function headings(): array
    {
        return [
            'title',
            'acronym',
            'divisions_count',
            'active',
            'created_at',
        ];
    }

    public function map($department): array
    {
        return [
            $department->title,
            $department->acronym,
            $department->divisions_count ?? 0,
            $department->active ? 'Active' : 'Inactive',
            $department->created_at ? $department->created_at->format('Y-m-d H:i:s') : '',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
