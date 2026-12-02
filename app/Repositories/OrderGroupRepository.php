<?php

namespace App\Repositories;

use App\Models\OrderGroup;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class OrderGroupRepository extends BaseRepository
{
    public function __construct(OrderGroup $model)
    {
        parent::__construct($model);
    }

    public function forCustomer(int $customerId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->model->newQuery()
            ->with([
                'orders.items.product.variants',
                'orders.items.variant',
                'orders.vendor',
                'orders.payment',
                'payment',
            ])
            ->where('customer_id', $customerId)
            ->latest()
            ->paginate($perPage);
    }

    public function findForCustomer(int $id, int $customerId): ?OrderGroup
    {
        return $this->model->newQuery()
            ->with([
                'orders.items.product.variants',
                'orders.items.variant',
                'orders.vendor',
                'orders.deliveryAgent',
                'orders.payment',
                'payment',
                'customer',
            ])
            ->where('customer_id', $customerId)
            ->find($id);
    }
}
