<?php

namespace App\Exports;

use App\Models\AuthAssignment;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AuthAssignmentsExport implements FromCollection, WithHeadings, WithMapping, WithStyles, ShouldAutoSize
{
    private array $filters;

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    public function collection()
    {
        $query = AuthAssignment::with(['user', 'authItem']);

        if (!empty($this->filters['search'])) {
            $search = $this->filters['search'];
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', function ($qu) use ($search) {
                    $qu->where('name', 'like', '%' . $search . '%')
                        ->orWhere('email', 'like', '%' . $search . '%');
                })
                ->orWhere('item_name', 'like', '%' . $search . '%');
            });
        }

        if (!empty($this->filters['type'])) {
            $type = $this->filters['type'];
            $query->whereHas('authItem', function ($q) use ($type) {
                $q->where('type', $type);
            });
        }

        if (!empty($this->filters['item_name'])) {
            $query->where('item_name', $this->filters['item_name']);
        }

        return $query->latest()->get();
    }

    public function headings(): array
    {
        return [
            'user_id',
            'user_name',
            'user_email',
            'item_name',
            'item_type',
            'assigned_at',
        ];
    }

    public function map($assignment): array
    {
        return [
            $assignment->user_id,
            $assignment->user?->name ?? 'Deleted User',
            $assignment->user?->email ?? '',
            $assignment->item_name,
            $assignment->authItem?->type ?? '',
            $assignment->created_at ? $assignment->created_at->format('Y-m-d H:i:s') : '',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
