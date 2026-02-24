<?php

namespace App\Services;

use App\Models\Warehouse;
use Illuminate\Pagination\LengthAwarePaginator;

class WarehouseService
{
    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return Warehouse::paginate($perPage);
    }

    public function create(array $data): Warehouse
    {
        return Warehouse::create($data);
    }

    public function update(Warehouse $warehouse, array $data): Warehouse
    {
        $warehouse->update($data);

        return $warehouse->fresh();
    }

    public function delete(Warehouse $warehouse): void
    {
        $warehouse->delete();
    }
}
