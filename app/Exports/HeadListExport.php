<?php

namespace App\Exports;

use App\Models\HeadList;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class HeadListExport implements FromCollection, WithHeadings, WithMapping, WithStyles, ShouldAutoSize
{
    private array $filters;

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    public function collection()
    {
        $query = HeadList::with(['employee', 'department', 'division'])
            ->orderByRaw("CASE status WHEN 'On Leave' THEN 0 WHEN 'Active' THEN 1 ELSE 2 END")
            ->latest('id');

        $type = $this->filters['type'] ?? 'all';
        if ($type === 'department') {
            $query->where('position', HeadList::POSITION_DEPARTMENT_HEAD);
        } elseif ($type === 'division') {
            $query->where('position', HeadList::POSITION_DIVISION_HEAD);
        } elseif ($type === 'oic') {
            $query->where('position', HeadList::POSITION_OIC);
        }

        if (!empty($this->filters['search'])) {
            $search = trim((string) $this->filters['search']);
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

        if (!empty($this->filters['department_id'])) {
            $query->where('department_id', $this->filters['department_id']);
        }

        if (!empty($this->filters['division_id'])) {
            $query->where('division_id', $this->filters['division_id']);
        }

        if (!empty($this->filters['status']) && in_array($this->filters['status'], HeadList::STATUSES, true)) {
            $query->where('status', $this->filters['status']);
        }

        return $query->get();
    }

    public function headings(): array
    {
        return [
            'employee_number',
            'employee_name',
            'position',
            'department',
            'division',
            'place_of_assignment',
            'status',
            'created_at',
        ];
    }

    public function map($head): array
    {
        return [
            $head->employee_number,
            $head->employee ? $head->display_name : '',
            $head->position,
            $head->department?->acronym ?: ($head->department?->title ?? ''),
            $head->division?->acronym ?: ($head->division?->title ?? ''),
            $head->place_of_assignment ?? '',
            $head->status,
            $head->created_at ? $head->created_at->format('Y-m-d H:i:s') : '',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
