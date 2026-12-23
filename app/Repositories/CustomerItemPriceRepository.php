<?php

namespace App\Repositories;

use App\Models\CustomerItemPrice;
use App\Models\PartyMaster;

class CustomerItemPriceRepository
{
    public function __construct(protected CustomerItemPrice $model)
    {
    }

    public function paginate(array $filters, int $perPage = 15)
    {
        return $this->withNext()
            ->when(! empty($filters['item_id']), fn ($q) => $q->where('item_id', $filters['item_id']))
            ->when(! empty($filters['party_id']), fn ($q) => $q->where('party_id', $filters['party_id']))
            ->when(! empty($filters['from_date']), fn ($q) => $q->whereDate('effective_from', '>=', $filters['from_date']))
            ->when(! empty($filters['to_date']), fn ($q) => $q->whereDate('effective_from', '<=', $filters['to_date']))
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function findById(int $id): CustomerItemPrice
    {
        return $this->withNext()->findOrFail($id);
    }

    // Newest entry for this customer and item, optionally ignoring one row.
    public function findLatest(int $partyId, int $itemId, ?int $exceptId = null): ?CustomerItemPrice
    {
        return $this->model->query()
            ->where('party_id', $partyId)
            ->where('item_id', $itemId)
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->first();
    }

    // Makes changes to one customer's prices wait for each other.
    public function lockParty(int $partyId): void
    {
        PartyMaster::withTrashed()->whereKey($partyId)->lockForUpdate()->first();
    }

    public function create(array $data): CustomerItemPrice
    {
        return $this->findById($this->model->create($data)->id);
    }

    public function update(int $id, array $data): CustomerItemPrice
    {
        $this->model->findOrFail($id)->update($data);

        return $this->findById($id);
    }

    public function delete(int $id): void
    {
        $this->model->findOrFail($id)->delete();
    }

    // Adds next_effective_from: when the following price for the same customer and item starts.
    private function withNext()
    {
        return $this->model->query()
            ->select('customer_item_prices.*')
            ->selectSub(
                CustomerItemPrice::query()
                    ->from('customer_item_prices as next_price')
                    ->withoutGlobalScopes()
                    ->selectRaw('MIN(next_price.effective_from)')
                    ->whereNull('next_price.deleted_at')
                    ->whereColumn('next_price.party_id', 'customer_item_prices.party_id')
                    ->whereColumn('next_price.item_id', 'customer_item_prices.item_id')
                    ->whereColumn('next_price.effective_from', '>', 'customer_item_prices.effective_from'),
                'next_effective_from'
            )
            ->with(['party', 'item']);
    }
}
