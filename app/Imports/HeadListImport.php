<?php

namespace App\Imports;

use App\Models\Department;
use App\Models\Division;
use App\Models\EmployeeMasterlist;
use App\Models\HeadList;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class HeadListImport implements ToCollection, WithHeadingRow
{
    public int $importedCount = 0;
    public int $updatedCount = 0;
    public int $skippedCount = 0;
    public array $rowErrors = [];

    private ?string $defaultPosition;
    private bool $updateExisting;

    public function __construct(?string $defaultPosition = null, bool $updateExisting = false)
    {
        $this->defaultPosition = $defaultPosition;
        $this->updateExisting = $updateExisting;
    }

    public function collection(Collection $rows): void
    {
        // Pre-index masterlist employees, departments, divisions, and existing head_list records
        $employees = EmployeeMasterlist::all(['employee_number', 'email', 'department_id', 'place_of_assignment']);
        $empByNumber = $employees->keyBy(fn ($e) => strtolower(trim((string) $e->employee_number)));
        $empByEmail = $employees
            ->filter(fn ($e) => !empty($e->email))
            ->keyBy(fn ($e) => strtolower(trim((string) $e->email)));

        $departments = Department::all(['id', 'title', 'acronym']);
        $deptById = $departments->keyBy('id');
        $deptByAcronym = $departments
            ->filter(fn ($d) => !empty($d->acronym))
            ->keyBy(fn ($d) => strtolower(trim((string) $d->acronym)));
        $deptByTitle = $departments
            ->filter(fn ($d) => !empty($d->title))
            ->keyBy(fn ($d) => strtolower(trim((string) $d->title)));

        $divisions = Division::all(['id', 'title', 'acronym', 'department_id']);
        $divById = $divisions->keyBy('id');
        $divsByDept = $divisions->groupBy('department_id');

        $existingByKey = HeadList::all()->keyBy(fn ($h) => $this->makeRecordKey(
            $h->employee_number,
            $h->position,
            (int) $h->department_id,
            $h->division_id ? (int) $h->division_id : null
        ));

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2; // +1 for 0-based index, +1 for header row
            $data = $row instanceof Collection ? $row->toArray() : (array) $row;

            // Skip completely blank rows
            $nonEmpty = array_filter($data, fn ($v) => $v !== null && trim((string) $v) !== '');
            if (empty($nonEmpty)) {
                continue;
            }

            $empNumRaw = $this->firstValue($data, ['employee_number', 'emp_number', 'emp_no', 'employee_no']);
            $empEmailRaw = $this->firstValue($data, ['email', 'employee_email']);
            $positionRaw = $this->firstValue($data, ['position', 'role', 'head_type', 'type']);
            $deptIdRaw = $this->firstValue($data, ['department_id', 'dept_id']);
            $deptRefRaw = $this->firstValue($data, ['department', 'department_acronym', 'department_title', 'dept']);
            $divIdRaw = $this->firstValue($data, ['division_id', 'div_id']);
            $divRefRaw = $this->firstValue($data, ['division', 'division_acronym', 'division_title', 'div']);
            $placeRaw = $this->firstValue($data, ['place_of_assignment', 'assignment', 'location', 'office']);
            $statusRaw = $this->firstValue($data, ['status']);

            // 1. Resolve employee from employee_masterlists
            $employee = null;
            if ($empNumRaw !== '') {
                $employee = $empByNumber->get(strtolower($empNumRaw));
            }
            if (!$employee && $empEmailRaw !== '') {
                $employee = $empByEmail->get(strtolower($empEmailRaw));
            }

            if (!$employee) {
                $identifier = $empNumRaw !== '' ? $empNumRaw : ($empEmailRaw !== '' ? $empEmailRaw : '(empty)');
                $this->rowErrors[] = "Row {$rowNumber}: Employee '{$identifier}' was not found in employee masterlist.";
                continue;
            }

            // 2. Resolve position (Department Head, Division Head, Officer in Charge)
            $position = $this->normalizePosition($positionRaw);
            if ($position === null) {
                if ($positionRaw === '' && $this->defaultPosition !== null) {
                    $position = $this->defaultPosition;
                } else {
                    $shown = $positionRaw !== '' ? $positionRaw : '(empty)';
                    $this->rowErrors[] = "Row {$rowNumber}: Invalid position '{$shown}'. Allowed: Department Head, Division Head, Officer in Charge.";
                    continue;
                }
            }

            // 3. Resolve department (falls back to employee's masterlist department if omitted)
            $department = null;
            if ($deptIdRaw !== '' && is_numeric($deptIdRaw)) {
                $department = $deptById->get((int) $deptIdRaw);
            }
            if (!$department && $deptRefRaw !== '') {
                if (is_numeric($deptRefRaw)) {
                    $department = $deptById->get((int) $deptRefRaw);
                }
                if (!$department) {
                    $key = strtolower($deptRefRaw);
                    $department = $deptByAcronym->get($key) ?? $deptByTitle->get($key);
                }
            }
            if (!$department && $deptIdRaw === '' && $deptRefRaw === '' && $employee->department_id) {
                $department = $deptById->get((int) $employee->department_id);
            }

            if (!$department) {
                $identifier = $deptIdRaw !== '' ? $deptIdRaw : ($deptRefRaw !== '' ? $deptRefRaw : '(empty)');
                $this->rowErrors[] = "Row {$rowNumber}: Department '{$identifier}' was not found.";
                continue;
            }

            // 4. Resolve division (nullable for Department Head & Department-level OIC; required for Division Head)
            $division = null;
            $hasDivInput = ($divIdRaw !== '' || $divRefRaw !== '');

            if ($position !== HeadList::POSITION_DEPARTMENT_HEAD && $hasDivInput) {
                if ($divIdRaw !== '' && is_numeric($divIdRaw)) {
                    $candidate = $divById->get((int) $divIdRaw);
                    if ($candidate && (int) $candidate->department_id === (int) $department->id) {
                        $division = $candidate;
                    }
                }

                if (!$division && $divRefRaw !== '') {
                    if (is_numeric($divRefRaw)) {
                        $candidate = $divById->get((int) $divRefRaw);
                        if ($candidate && (int) $candidate->department_id === (int) $department->id) {
                            $division = $candidate;
                        }
                    }
                    if (!$division) {
                        $deptDivs = $divsByDept->get($department->id, collect());
                        $divKey = strtolower($divRefRaw);
                        $division = $deptDivs->first(fn ($d) => strtolower(trim((string) $d->acronym)) === $divKey)
                            ?? $deptDivs->first(fn ($d) => strtolower(trim((string) $d->title)) === $divKey);
                    }
                }

                if (!$division) {
                    $divShown = $divIdRaw !== '' ? $divIdRaw : $divRefRaw;
                    $deptShown = $department->acronym ?: $department->title;
                    $this->rowErrors[] = "Row {$rowNumber}: Division '{$divShown}' was not found under department '{$deptShown}'.";
                    continue;
                }
            }

            if ($position === HeadList::POSITION_DIVISION_HEAD && !$division) {
                $this->rowErrors[] = "Row {$rowNumber}: Division is required for a Division Head.";
                continue;
            }

            $divisionId = $position === HeadList::POSITION_DEPARTMENT_HEAD ? null : $division?->id;

            // 5. Resolve place_of_assignment and status
            $place = $placeRaw !== '' ? $placeRaw : ($employee->place_of_assignment ?? null);
            if ($place !== null && mb_strlen($place) > 255) {
                $place = mb_substr($place, 0, 255);
            }

            $status = $this->normalizeStatus($statusRaw);
            if ($status === null) {
                $this->rowErrors[] = "Row {$rowNumber}: Invalid status '{$statusRaw}'. Allowed: Active, On Leave, Inactive.";
                continue;
            }

            $recordKey = $this->makeRecordKey(
                $employee->employee_number,
                $position,
                (int) $department->id,
                $divisionId ? (int) $divisionId : null
            );

            if ($existingByKey->has($recordKey)) {
                if ($this->updateExisting) {
                    $existing = $existingByKey->get($recordKey);
                    $existing->update([
                        'place_of_assignment' => $place,
                        'status' => $status,
                    ]);
                    $this->updatedCount++;
                } else {
                    $this->skippedCount++;
                }
                continue;
            }

            $created = HeadList::create([
                'employee_number' => $employee->employee_number,
                'department_id' => $department->id,
                'division_id' => $divisionId,
                'place_of_assignment' => $place,
                'status' => $status,
                'position' => $position,
            ]);

            $existingByKey->put($recordKey, $created);
            $this->importedCount++;
        }
    }

    private function makeRecordKey(string $employeeNumber, string $position, int $departmentId, ?int $divisionId): string
    {
        return strtolower(trim($employeeNumber)) . '::' . strtolower(trim($position)) . '::' . $departmentId . '::' . ($divisionId ?? 0);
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

    private function normalizePosition(string $value): ?string
    {
        if ($value === '') {
            return null;
        }

        $normalized = strtolower(preg_replace('/[\s_-]+/', ' ', trim($value)));

        return match ($normalized) {
            'department head', 'dept head', 'department' => HeadList::POSITION_DEPARTMENT_HEAD,
            'division head', 'div head', 'division' => HeadList::POSITION_DIVISION_HEAD,
            'officer in charge', 'oic', 'officer' => HeadList::POSITION_OIC,
            default => null,
        };
    }

    private function normalizeStatus(string $value): ?string
    {
        if ($value === '') {
            return HeadList::STATUS_ACTIVE;
        }

        $normalized = strtolower(preg_replace('/[\s_-]+/', ' ', trim($value)));

        return match ($normalized) {
            'active', '1', 'true', 'yes' => HeadList::STATUS_ACTIVE,
            'on leave', 'leave', 'onleave' => HeadList::STATUS_ON_LEAVE,
            'inactive', '0', 'false', 'no' => HeadList::STATUS_INACTIVE,
            default => null,
        };
    }
}
