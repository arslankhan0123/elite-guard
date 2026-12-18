<?php

namespace App\Http\Controllers;

use App\Traits\CommonTrait;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * One page for every soft deleted record of every module (see config/trash.php).
 * Restore brings the record back; delete removes it (and its files) for good.
 */
class TrashController extends Controller
{
    use CommonTrait;

    private const FETCH_LIMIT = 1000; // newest rows read per module

    public function index(Request $request)
    {
        $modules = $this->visibleModules();
        $selected = $request->get('module');
        $selected = isset($modules[$selected]) ? $selected : null;

        $counts = [];
        $rows = collect();

        foreach ($modules as $key => $cfg) {
            $counts[$key] = $this->trashedQuery($cfg)->count();

            if ($selected && $selected !== $key) {
                continue;
            }

            if ($counts[$key] === 0) {
                continue;
            }

            $this->trashedQuery($cfg)
                ->with($this->eagerFor($cfg))
                ->orderByDesc('deleted_at')
                ->limit(self::FETCH_LIMIT)
                ->get()
                ->each(function ($record) use (&$rows, $key, $cfg) {
                    $rows->push((object) [
                        'module'     => $key,
                        'label'      => $cfg['label'],
                        'id'         => $record->getKey(),
                        'title'      => $this->titleFor($record, $cfg),
                        'deleted_at' => $record->deleted_at,
                    ]);
                });
        }

        // the table is paged / searched in the browser (DataTable), same as the other listings
        $items = $rows->sortByDesc('deleted_at')->values();

        return view('admin.trash.index', [
            'modules'  => $modules,
            'counts'   => $counts,
            'selected' => $selected,
            'items'    => $items,
            'total'    => array_sum($counts),
        ]);
    }

    public function restore($module, $id)
    {
        $cfg = $this->moduleConfig($module);
        $record = $cfg['model']::onlyTrashed()->findOrFail($id);

        try {
            DB::transaction(function () use ($record, $cfg) {
                $deletedAt = $record->deleted_at;

                if ($relation = $cfg['user_relation'] ?? null) {
                    $record->{$relation}()->withTrashed()->first()?->restore();
                }

                $record->restore();

                foreach ($cfg['children'] ?? [] as $child) {
                    $record->{$child}()->onlyTrashed()
                        ->where('deleted_at', '>=', $deletedAt->copy()->subMinute())
                        ->get()
                        ->each->restore();
                }

                if (method_exists($record, 'onTrashRestore')) {
                    $record->onTrashRestore();
                }
            });
        } catch (Throwable $e) {
            return back()->with('error', 'Could not restore this record: ' . $e->getMessage());
        }

        return back()->with('success', $cfg['label'] . ' restored successfully.');
    }

    public function destroy($module, $id)
    {
        $cfg = $this->moduleConfig($module);
        $record = $cfg['model']::onlyTrashed()->findOrFail($id);

        try {
            $files = $this->purge($cfg, $record);
        } catch (Throwable $e) {
            return back()->with('error', 'Could not delete this record permanently (it may still be used by other data): ' . $e->getMessage());
        }

        foreach (array_unique($files) as $file) {
            $this->removeFile($file);
        }

        return back()->with('success', $cfg['label'] . ' deleted permanently.');
    }

    /**
     * Delete EVERYTHING in the Trash for good (or only the chosen module, ?module=...)
     * together with all uploaded files / images of those records.
     */
    public function deleteAll(Request $request)
    {
        $modules  = $this->visibleModules();
        $selected = $request->get('module');
        $selected = isset($modules[$selected]) ? $selected : null;

        @set_time_limit(0);
        ignore_user_abort(true);

        $deleted = 0;
        $failed  = 0;
        $files   = [];
        $errors  = [];

        foreach ($modules as $key => $cfg) {
            if ($selected && $selected !== $key) {
                continue;
            }

            $ids = $cfg['model']::onlyTrashed()->pluck((new $cfg['model'])->getKeyName());

            foreach ($ids as $id) {
                // may already be gone (removed together with its parent)
                $record = $cfg['model']::onlyTrashed()->find($id);
                if (! $record) {
                    continue;
                }

                try {
                    $files = array_merge($files, $this->purge($cfg, $record));
                    $deleted++;
                } catch (Throwable $e) {
                    $failed++;
                    $errors[$cfg['label']] = $e->getMessage();
                    Log::warning("[Trash] delete all: {$cfg['label']} #{$id} failed: " . $e->getMessage());
                }
            }
        }

        foreach (array_unique($files) as $file) {
            $this->removeFile($file);
        }

        $message = "{$deleted} record(s) deleted permanently" . ($files ? ' with their images / files' : '') . '.';

        if ($failed > 0) {
            return back()
                ->with('success', $message)
                ->with('error', "{$failed} record(s) could not be deleted (still used by other data): " . implode(', ', array_keys($errors)) . '.');
        }

        return back()->with('success', $message);
    }

    /** Permanently delete one trashed record (and its child rows); returns the file paths to remove afterwards. */
    private function purge(array $cfg, $record): array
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

    // ───────────────────────────── helpers ─────────────────────────────

    /** Trashed rows of a module; rows that were trashed together with a trashed parent are hidden (they return with it). */
    private function trashedQuery(array $cfg)
    {
        $query = $cfg['model']::onlyTrashed();
        $model = new $cfg['model'];

        foreach ($cfg['hide_with_parent'] ?? [] as $relation) {
            if (method_exists($model, $relation)) {
                $query->whereDoesntHave($relation, fn ($q) => $q->onlyTrashed());
            }
        }

        return $query;
    }

    /** Modules the logged-in user is allowed to see. */
    private function visibleModules(): array
    {
        $user = auth()->user();

        return collect(config('trash.modules'))
            ->filter(fn ($cfg) => $user->hasAdminPermission($cfg['permission'], 'list'))
            ->all();
    }

    private function moduleConfig(string $module): array
    {
        $modules = $this->visibleModules();
        abort_unless(isset($modules[$module]), 404);

        return $modules[$module];
    }

    /** Eager load title relations, including soft deleted parents. */
    private function eagerFor(array $cfg): array
    {
        $with = [];

        foreach ($cfg['title'] as $path) {
            if (str_contains($path, '.')) {
                $relation = explode('.', $path)[0];
                $with[$relation] = function ($query) {
                    if (in_array(SoftDeletes::class, class_uses_recursive($query->getModel()), true)) {
                        $query->withTrashed();
                    }
                };
            }
        }

        return $with;
    }

    private function titleFor($record, array $cfg): string
    {
        $parts = collect($cfg['title'])
            ->map(function ($path) use ($record) {
                $value = data_get($record, $path);

                if ($value instanceof \DateTimeInterface) {
                    return $value->format('Y-m-d');
                }

                return is_scalar($value) ? trim((string) $value) : null;
            })
            ->filter(fn ($value) => $value !== null && $value !== '')
            ->all();

        return $parts ? implode(' · ', $parts) : '#' . $record->getKey();
    }

    private function flatten($value): array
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

    /** Remove an uploaded file given as URL, public path or storage path (only inside public/ or storage/app/public). */
    private function removeFile(string $value): void
    {
        if (str_starts_with($value, 'data:')) {
            return;
        }

        $path = rawurldecode(parse_url($value, PHP_URL_PATH) ?: $value);
        $path = ltrim(str_replace('\\', '/', $path), '/');

        if ($path === '' || str_contains($path, '..')) {
            return;
        }

        $relative = str_starts_with($path, 'storage/') ? substr($path, 8) : $path;

        if (Storage::disk('public')->exists($relative)) {
            Storage::disk('public')->delete($relative);

            return;
        }

        $full = realpath(public_path($path));
        $root = realpath(public_path());

        if ($full && $root && str_starts_with($full, $root . DIRECTORY_SEPARATOR) && File::isFile($full)) {
            File::delete($full);
        }
    }
}
