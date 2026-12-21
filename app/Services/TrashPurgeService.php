<?php

namespace App\Services;

use App\Traits\CommonTrait;
use Illuminate\Support\Facades\DB;

/**
 * Permanently deletes ONE trashed record together with its child rows (see config/trash.php).
 * Used by the Trash page and by the `data:cleanup` command.
 */
class TrashPurgeService
{
    use CommonTrait;

    /**
     * @return array<int,string> file paths / URLs of the removed records (the caller removes the files afterwards)
     */
    public function purgeRecord(array $cfg, $record): array
    {
        $files = [];

        DB::transaction(function () use ($record, $cfg, &$files) {
            foreach ($cfg['files'] ?? [] as $field) {
                $files = array_merge($files, $this->flatten($record->getAttribute($field)));
            }

            foreach ($cfg['child_relations'] ?? [] as $relation) {
                if (! method_exists($record, $relation)) {
                    continue;
                }
                foreach ($record->{$relation}()->get() as $child) {
                    foreach ($cfg['child_files'] ?? [] as $field) {
                        $files = array_merge($files, $this->flatten($child->getAttribute($field)));
                    }
                    $child->delete();
                }
            }

            foreach ($cfg['children'] ?? [] as $child) {
                $record->{$child}()->withTrashed()->get()->each->forceDelete();
            }

            if ($relation = $cfg['user_relation'] ?? null) {
                $user = $record->{$relation}()->withTrashed()->first();
                $this->DeleteEmployeeDocuments($user); // uploaded documents of the employee
                $record->forceDelete();
                $user?->forceDelete();
            } else {
                $record->forceDelete();
            }
        });

        return $files;
    }

    public function flatten($value): array
    {
        if (is_string($value) && str_starts_with(trim($value), '[')) {
            $decoded = json_decode($value, true);
            $value = is_array($decoded) ? $decoded : $value;
        }

        return collect(is_array($value) ? $value : [$value])
            ->flatten()
            ->filter(fn ($item) => is_string($item) && $item !== '')
            ->values()
            ->all();
    }
}
