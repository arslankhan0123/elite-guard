<?php

namespace App\Repositories;

use App\Models\City;

class CityRepository
{
    // Get all cities from the City module (active ones by default)
    public function getAllCities(bool $includeInactive = false)
    {
        $query = City::select('id', 'name', 'province', 'country', 'status')->orderBy('name');

        if (! $includeInactive) {
            $query->where('status', true);
        }

        $data = [
            'status' => true,
            'message' => 'Cities retrieved successfully',
            'cities' => $query->get(),
        ];
        return $data;
    }
}
