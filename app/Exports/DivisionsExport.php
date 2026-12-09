<?php

namespace App\Exports;

use App\Models\Division;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class DivisionsExport implements FromCollection, WithHeadings, WithMapping, WithStyles, ShouldAutoSize
{
    private array $filters;

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    public function collection()
    {
        $query = Division::with('department')->orderBy('id', 'asc');

        $search = trim((string) ($this->filters['search'] ?? ''));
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

        $departmentId = $this->filters['department_id'] ?? null;
        if ($departmentId !== null && $departmentId !== '') {
            $query->where('department_id', $departmentId);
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
            'department',
            'department_title',
            'active',
            'created_at',
        ];
    }

    public function map($division): array
    {
        return [
            $division->title,
            $division->acronym,
            $division->department?->acronym ?: ($division->department?->title ?? ''),
            $division->department?->title ?? '',
            $division->active ? 'Active' : 'Inactive',
            $division->created_at ? $division->created_at->format('Y-m-d H:i:s') : '',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
