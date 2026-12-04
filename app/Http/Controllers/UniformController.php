<?php

namespace App\Http\Controllers;

use App\Models\Uniform;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UniformController extends Controller
{
    public function index()
    {
        $uniforms = Uniform::with('stocks')->orderByDesc('id')->get();

        return view('admin.uniforms.index', compact('uniforms'));
    }

    public function create()
    {
        return view('admin.uniforms.create');
    }

    public function store(Request $request)
    {
        $data = $this->validatedData($request);

        DB::transaction(function () use ($data) {
            $uniform = Uniform::create($data['uniform']);
            $uniform->stocks()->createMany($data['stocks']);
        });

        return redirect()->route('uniforms.index')->with('success', 'Uniform created successfully.');
    }

    public function edit($id)
    {
        $uniform = Uniform::with('stocks')->find($id);

        if (! $uniform) {
            return redirect()->route('uniforms.index')->with('error', 'Uniform not found.');
        }

        return view('admin.uniforms.edit', compact('uniform'));
    }

    public function update(Request $request, $id)
    {
        $uniform = Uniform::findOrFail($id);
        $data = $this->validatedData($request, $uniform->id);

        DB::transaction(function () use ($uniform, $data) {
            $uniform->update($data['uniform']);

            // Update rows in place (matched by colour + size) so stock ids stay the same;
            // uniform assignments keep pointing at the right stock row.
            $existing = $uniform->stocks()->get()->keyBy(
                fn ($s) => mb_strtolower((string) $s->color) . '|' . mb_strtolower((string) $s->size)
            );
            $keepIds = [];

            foreach ($data['stocks'] as $row) {
                $key = mb_strtolower((string) $row['color']) . '|' . mb_strtolower((string) $row['size']);

                if ($existing->has($key)) {
                    $stock = $existing->get($key);
                    $stock->update($row);
                } else {
                    $stock = $uniform->stocks()->create($row);
                }

                $keepIds[] = $stock->id;
            }

            $uniform->stocks()->whereNotIn('id', $keepIds)->delete();
        });

        return redirect()->route('uniforms.index')->with('success', 'Uniform updated successfully.');
    }

    public function delete($id)
    {
        Uniform::findOrFail($id)->delete(); // stock rows cascade

        return redirect()->route('uniforms.index')->with('success', 'Uniform deleted successfully.');
    }

    /**
     * Validates the uniform + its colour/size/quantity rows. Rows with the same
     * colour and size are merged (quantities added) so stock stays one row per variant.
     */
    private function validatedData(Request $request, ?int $ignoreId = null): array
    {
        $validated = $request->validate([
            'name'                => ['required', 'string', 'max:255', Rule::unique('uniforms', 'name')->ignore($ignoreId)],
            'description'         => ['nullable', 'string', 'max:1000'],
            'status'              => ['required', 'boolean'],
            'stocks'              => ['required', 'array', 'min:1'],
            'stocks.*.color'      => ['nullable', 'string', 'max:100'],
            'stocks.*.size'       => ['nullable', 'string', 'max:50'],
            'stocks.*.quantity'   => ['required', 'integer', 'min:0', 'max:1000000'],
        ]);

        $merged = [];
        foreach ($validated['stocks'] as $row) {
            $color = trim((string) ($row['color'] ?? ''));
            $size  = trim((string) ($row['size'] ?? ''));
            $key   = mb_strtolower($color) . '|' . mb_strtolower($size);

            if (isset($merged[$key])) {
                $merged[$key]['quantity'] += (int) $row['quantity'];
            } else {
                $merged[$key] = [
                    'color'    => $color !== '' ? $color : null,
                    'size'     => $size !== '' ? $size : null,
                    'quantity' => (int) $row['quantity'],
                ];
            }
        }

        return [
            'uniform' => [
                'name'        => $validated['name'],
                'description' => $validated['description'] ?? null,
                'status'      => $validated['status'],
            ],
            'stocks' => array_values($merged),
        ];
    }
}
