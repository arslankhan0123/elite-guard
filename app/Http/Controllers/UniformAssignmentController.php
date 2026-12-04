<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Site;
use App\Models\Uniform;
use App\Models\UniformAssignment;
use App\Models\UniformStock;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Inventory > Uniform Assignments.
 * Everything runs on the tenant connection, so data is always scoped to the
 * logged-in tenant. Creating an assignment deducts the stock; editing or
 * deleting one puts the stock back first.
 */
class UniformAssignmentController extends Controller
{
    public const CONDITIONS = ['New', 'Good', 'Fair', 'Used'];

    public function index()
    {
        $assignments = UniformAssignment::with(['user', 'site', 'responsible', 'city', 'items'])
            ->orderByDesc('id')
            ->get();

        return view('admin.uniform-assignments.index', compact('assignments'));
    }

    public function create()
    {
        return view('admin.uniform-assignments.create', $this->formData());
    }

    public function store(Request $request)
    {
        $data = $this->validatedData($request);

        $this->persist(null, $data);

        return redirect()->route('uniform-assignments.index')->with('success', 'Uniform assignment saved and stock updated.');
    }

    public function show($id)
    {
        $assignment = UniformAssignment::with(['user', 'site', 'responsible', 'city', 'items'])->findOrFail($id);

        return view('admin.uniform-assignments.show', compact('assignment'));
    }

    public function edit($id)
    {
        $assignment = UniformAssignment::with('items')->find($id);

        if (! $assignment) {
            return redirect()->route('uniform-assignments.index')->with('error', 'Assignment not found.');
        }

        return view('admin.uniform-assignments.edit', $this->formData($assignment) + ['assignment' => $assignment]);
    }

    public function update(Request $request, $id)
    {
        $assignment = UniformAssignment::findOrFail($id);
        $data = $this->validatedData($request);

        $this->persist($assignment, $data);

        return redirect()->route('uniform-assignments.index')->with('success', 'Uniform assignment updated and stock adjusted.');
    }

    public function delete($id)
    {
        $assignment = UniformAssignment::with('items')->findOrFail($id);

        DB::transaction(function () use ($assignment) {
            $this->restoreStock($assignment);
            $assignment->delete(); // items cascade
        });

        return redirect()->route('uniform-assignments.index')->with('success', 'Assignment deleted and its quantities returned to stock.');
    }

    // ───────────────────────────── helpers ─────────────────────────────

    private function formData(?UniformAssignment $assignment = null): array
    {
        $cityIds = array_filter([$assignment?->city_id]);
        $cities = City::where('status', true)->orWhereIn('id', $cityIds)->orderBy('name')->get();

        $employees = User::where('role', 'Employee')->orWhereHas('employee')->orderBy('name')->get(['id', 'name']);
        $sites = Site::where('status', true)->orWhere('id', $assignment?->site_id)->orderBy('name')->get(['id', 'name']);

        // quantity this assignment already holds per stock row (so it can be re-used when editing)
        $held = $assignment
            ? $assignment->items->groupBy('uniform_stock_id')->map->sum('quantity')
            : collect();

        $stockOptions = UniformStock::with('uniform')
            ->get()
            ->filter(fn ($s) => $s->uniform && ($s->uniform->status || $held->has($s->id)))
            ->map(fn ($s) => [
                'id'        => $s->id,
                'label'     => $s->uniform->name . ' — ' . (collect([$s->color, $s->size])->filter()->implode(' / ') ?: 'Standard'),
                'size'      => $s->size,
                'available' => (int) $s->quantity + (int) ($held[$s->id] ?? 0),
            ])
            ->sortBy('label')
            ->values();

        $initialItems = $assignment
            ? $assignment->items->map(fn ($i) => [
                'uniform_stock_id' => $i->uniform_stock_id,
                'quantity'         => $i->quantity,
                'size_asset_id'    => $i->size_asset_id,
                'condition'        => $i->condition,
            ])->values()
            : collect();

        return [
            'cities'       => $cities,
            'employees'    => $employees,
            'sites'        => $sites,
            'stockOptions' => $stockOptions,
            'initialItems' => $initialItems,
            'conditions'   => self::CONDITIONS,
        ];
    }

    private function validatedData(Request $request): array
    {
        $validated = $request->validate([
            'assign_type'                  => ['required', Rule::in(['employee', 'site'])],
            'user_id'                      => ['nullable', 'required_if:assign_type,employee', 'exists:users,id'],
            'site_id'                      => ['nullable', 'required_if:assign_type,site', 'exists:sites,id'],
            'responsible_user_id'          => ['nullable', 'exists:users,id'],
            'city_id'                      => ['required', 'exists:cities,id'],
            'assignment_date'              => ['required', 'date'],
            'issued_by'                    => ['nullable', 'string', 'max:255'],
            'expected_return_date'         => ['nullable', 'date', 'after_or_equal:assignment_date'],
            'remarks'                      => ['nullable', 'string', 'max:2000'],
            'require_acknowledgment'       => ['nullable', 'boolean'],
            'require_handover_photo'       => ['nullable', 'boolean'],
            'items'                        => ['required', 'array', 'min:1'],
            'items.*.uniform_stock_id'     => ['required', 'exists:uniform_stocks,id'],
            'items.*.quantity'             => ['required', 'integer', 'min:1', 'max:1000000'],
            'items.*.size_asset_id'        => ['nullable', 'string', 'max:100'],
            'items.*.condition'            => ['required', Rule::in(self::CONDITIONS)],
        ], [
            'items.required'                    => 'Add at least one item to assign.',
            'items.*.uniform_stock_id.required' => 'Please select an inventory item in every row.',
            'items.*.quantity.min'              => 'Quantity must be at least 1.',
        ]);

        $isEmployee = $validated['assign_type'] === 'employee';

        return [
            'assignment' => [
                'assign_type'            => $validated['assign_type'],
                'user_id'                => $isEmployee ? $validated['user_id'] : null,
                'site_id'                => $validated['site_id'] ?? null,
                'responsible_user_id'    => $isEmployee ? null : ($validated['responsible_user_id'] ?? null),
                'city_id'                => $validated['city_id'],
                'assignment_date'        => $validated['assignment_date'],
                'issued_by'              => $validated['issued_by'] ?? null,
                'expected_return_date'   => $validated['expected_return_date'] ?? null,
                'remarks'                => $validated['remarks'] ?? null,
                'require_acknowledgment' => $request->boolean('require_acknowledgment'),
                'require_handover_photo' => $request->boolean('require_handover_photo'),
            ],
            'items' => array_values($validated['items']),
        ];
    }

    /** Create or update an assignment, moving stock in the same DB transaction. */
    private function persist(?UniformAssignment $assignment, array $data): UniformAssignment
    {
        return DB::transaction(function () use ($assignment, $data) {
            if ($assignment) {
                $assignment->load('items');
                $this->restoreStock($assignment);
                $assignment->items()->delete();
                $assignment->update($data['assignment']);
            } else {
                $assignment = UniformAssignment::create($data['assignment'] + [
                    'status'     => 'assigned',
                    'created_by' => auth()->id(),
                ]);
            }

            // Total requested per stock row (same item may be picked in several rows)
            $requested = collect($data['items'])->groupBy('uniform_stock_id')->map->sum('quantity');

            $stocks = UniformStock::with('uniform')
                ->whereIn('id', $requested->keys())
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($requested as $stockId => $qty) {
                $stock = $stocks->get($stockId);

                if (! $stock || (int) $stock->quantity < (int) $qty) {
                    $name = $stock ? ($stock->uniform->name . ' ' . collect([$stock->color, $stock->size])->filter()->implode(' / ')) : 'Selected item';
                    $left = $stock ? (int) $stock->quantity : 0;

                    throw ValidationException::withMessages([
                        'items' => "Not enough stock for {$name}: requested {$qty}, available {$left}.",
                    ]);
                }

                $stock->decrement('quantity', (int) $qty);
            }

            foreach ($data['items'] as $row) {
                $stock = $stocks->get($row['uniform_stock_id']);

                $assignment->items()->create([
                    'uniform_id'       => $stock->uniform_id,
                    'uniform_stock_id' => $stock->id,
                    'uniform_name'     => $stock->uniform->name,
                    'color'            => $stock->color,
                    'size'             => $stock->size,
                    'size_asset_id'    => $row['size_asset_id'] ?? null,
                    'quantity'         => (int) $row['quantity'],
                    'condition'        => $row['condition'],
                ]);
            }

            return $assignment;
        });
    }

    /** Put every item's quantity of this assignment back into inventory. */
    private function restoreStock(UniformAssignment $assignment): void
    {
        foreach ($assignment->items as $item) {
            $stock = $item->uniform_stock_id ? UniformStock::lockForUpdate()->find($item->uniform_stock_id) : null;

            if ($stock) {
                $stock->increment('quantity', (int) $item->quantity);
                continue;
            }

            // stock row was removed meanwhile - recreate it if the uniform still exists
            if ($item->uniform_id && Uniform::whereKey($item->uniform_id)->exists()) {
                $existing = UniformStock::where('uniform_id', $item->uniform_id)
                    ->where('color', $item->color)
                    ->where('size', $item->size)
                    ->first();

                if ($existing) {
                    $existing->increment('quantity', (int) $item->quantity);
                } else {
                    UniformStock::create([
                        'uniform_id' => $item->uniform_id,
                        'color'      => $item->color,
                        'size'       => $item->size,
                        'quantity'   => (int) $item->quantity,
                    ]);
                }
            }
        }
    }
}
