<?php

namespace App\Http\Controllers;

use App\Models\City;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CityController extends Controller
{
    public function index()
    {
        $cities = City::orderByDesc('id')->get();

        return view('admin.cities.index', compact('cities'));
    }

    public function create()
    {
        return view('admin.cities.create');
    }

    public function store(Request $request)
    {
        City::create($this->validatedData($request));

        return redirect()->route('cities.index')->with('success', 'City created successfully.');
    }

    public function edit($id)
    {
        $city = City::find($id);

        if (! $city) {
            return redirect()->route('cities.index')->with('error', 'City not found.');
        }

        return view('admin.cities.edit', compact('city'));
    }

    public function update(Request $request, $id)
    {
        $city = City::findOrFail($id);
        $city->update($this->validatedData($request, $city->id));

        return redirect()->route('cities.index')->with('success', 'City updated successfully.');
    }

    public function delete($id)
    {
        City::findOrFail($id)->delete();

        return redirect()->route('cities.index')->with('success', 'City deleted successfully.');
    }

    private function validatedData(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'name'     => ['required', 'string', 'max:255', Rule::unique('cities', 'name')->ignore($ignoreId)],
            'province' => ['nullable', 'string', 'max:255'],
            'country'  => ['nullable', 'string', 'max:255'],
            'status'   => ['required', 'boolean'],
        ]);
    }
}
