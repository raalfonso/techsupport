<?php

namespace App\Imports;

use App\Models\Department;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class DepartmentsImport implements ToCollection, WithHeadingRow
{
    public int $importedCount = 0;
    public int $updatedCount = 0;
    public int $skippedCount = 0;
    public array $rowErrors = [];

    private bool $updateExisting;

    public function __construct(bool $updateExisting = false)
    {
        $this->updateExisting = $updateExisting;
    }

    public function collection(Collection $rows): void
    {
        // Pre-index existing departments by lowercase acronym to avoid N+1 lookups
        $existingByAcronym = Department::all()->keyBy(fn ($d) => strtolower(trim($d->acronym)));

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2; // +1 for 0-based index, +1 for heading row
            $data = $row instanceof Collection ? $row->toArray() : (array) $row;

            // Skip completely blank rows
            $nonEmpty = array_filter($data, fn ($v) => $v !== null && trim((string) $v) !== '');
            if (empty($nonEmpty)) {
                continue;
            }

            $title = $this->firstValue($data, ['title', 'department_title', 'department', 'name']);
            $acronym = $this->firstValue($data, ['acronym', 'code', 'short_name']);
            $activeRaw = $this->firstValue($data, ['active', 'status', 'is_active']);

            if ($title === '') {
                $this->rowErrors[] = "Row {$rowNumber}: Missing department title.";
                continue;
            }
            if (mb_strlen($title) > 255) {
                $this->rowErrors[] = "Row {$rowNumber}: Title exceeds 255 characters.";
                continue;
            }

            if ($acronym === '') {
                $this->rowErrors[] = "Row {$rowNumber}: Missing department acronym.";
                continue;
            }
            if (mb_strlen($acronym) > 50) {
                $this->rowErrors[] = "Row {$rowNumber}: Acronym '{$acronym}' exceeds 50 characters.";
                continue;
            }

            $active = $this->parseBoolean($activeRaw, true);
            $acronymKey = strtolower($acronym);

            if ($existingByAcronym->has($acronymKey)) {
                if ($this->updateExisting) {
                    $department = $existingByAcronym->get($acronymKey);
                    $department->update([
                        'title' => $title,
                        'acronym' => $acronym,
                        'active' => $active,
                    ]);
                    $this->updatedCount++;
                } else {
                    $this->skippedCount++;
                }
                continue;
            }

            $created = Department::create([
                'title' => $title,
                'acronym' => $acronym,
                'active' => $active,
            ]);

            $existingByAcronym->put($acronymKey, $created);
            $this->importedCount++;
        }
    }

    private function firstValue(array $row, array $keys): string
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $row) && $row[$key] !== null) {
                $val = trim((string) $row[$key]);
                if ($val !== '') {
                    return $val;
                }
            }
        }

        return '';
    }

    private function parseBoolean(string $value, bool $default = true): bool
    {
        if ($value === '') {
            return $default;
        }

        $normalized = strtolower($value);

        if (in_array($normalized, ['0', 'false', 'no', 'n', 'inactive', 'off'], true)) {
            return false;
        }

        if (in_array($normalized, ['1', 'true', 'yes', 'y', 'active', 'on'], true)) {
            return true;
        }

        return $default;
    }
}
