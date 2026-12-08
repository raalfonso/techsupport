<?php

namespace App\Imports;

use App\Models\AuthAssignment;
use App\Models\AuthItem;
use App\Models\User;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class AuthAssignmentsImport implements ToCollection, WithHeadingRow
{
    public int $importedCount = 0;
    public int $skippedCount = 0;
    public array $rowErrors = [];

    public function collection(Collection $rows): void
    {
        // Pre-index users and auth items to avoid N+1 queries during bulk import
        $usersById = User::all(['id', 'email'])->keyBy('id');
        $usersByEmail = $usersById
            ->filter(fn ($u) => !empty($u->email))
            ->keyBy(fn ($u) => strtolower(trim($u->email)));

        $authItemsByName = AuthItem::pluck('name')
            ->mapWithKeys(fn ($name) => [strtolower(trim($name)) => $name]);

        $existingKeys = AuthAssignment::all(['user_id', 'item_name'])
            ->map(fn ($a) => $a->user_id . '::' . strtolower($a->item_name))
            ->flip();

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2; // +1 for 0-based index, +1 for heading row
            $data = $row instanceof Collection ? $row->toArray() : (array) $row;

            // Skip completely blank rows
            $nonEmpty = array_filter($data, fn ($v) => $v !== null && trim((string) $v) !== '');
            if (empty($nonEmpty)) {
                continue;
            }

            $userEmail = $this->firstValue($data, ['user_email', 'email', 'email_address']);
            $userIdRaw = $this->firstValue($data, ['user_id', 'uid']);
            $itemNameRaw = $this->firstValue($data, ['item_name', 'auth_item', 'role', 'permission', 'role_permission']);

            // Resolve user (prefer email if provided, fall back to user_id)
            $user = null;
            if ($userEmail !== '') {
                $user = $usersByEmail->get(strtolower($userEmail));
            }
            if (!$user && $userIdRaw !== '' && is_numeric($userIdRaw)) {
                $user = $usersById->get((int) $userIdRaw);
            }

            if (!$user) {
                $identifier = $userEmail !== '' ? $userEmail : ($userIdRaw !== '' ? "ID {$userIdRaw}" : '(empty)');
                $this->rowErrors[] = "Row {$rowNumber}: User '{$identifier}' was not found.";
                continue;
            }

            if ($itemNameRaw === '') {
                $this->rowErrors[] = "Row {$rowNumber}: Missing item_name / role value.";
                continue;
            }

            $canonicalItemName = $authItemsByName->get(strtolower($itemNameRaw));
            if (!$canonicalItemName) {
                $this->rowErrors[] = "Row {$rowNumber}: Auth item '{$itemNameRaw}' does not exist.";
                continue;
            }

            $pairKey = $user->id . '::' . strtolower($canonicalItemName);
            if ($existingKeys->has($pairKey)) {
                $this->skippedCount++;
                continue;
            }

            AuthAssignment::create([
                'user_id' => $user->id,
                'item_name' => $canonicalItemName,
            ]);

            $existingKeys->put($pairKey, true);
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
}
