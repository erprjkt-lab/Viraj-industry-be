<?php

namespace App\Services;

use App\Models\CustomerItemPrice;
use App\Repositories\CustomerItemPriceRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// A record of what each customer pays for each item. Sales documents do not read it.
class CustomerItemPriceService
{
    public function __construct(private CustomerItemPriceRepository $repo)
    {
    }

    public function getPrices(array $filters, int $perPage = 15)
    {
        return $this->repo->paginate($filters, $perPage);
    }

    public function getPriceById(int $id): CustomerItemPrice
    {
        return $this->repo->findById($id);
    }

    public function createPrice(array $data): CustomerItemPrice
    {
        return DB::transaction(function () use ($data) {
            $this->repo->lockParty((int) $data['party_id']);
            $this->assertAfterLatest((int) $data['party_id'], (int) $data['item_id'], $data['effective_from']);

            return $this->repo->create($data + ['created_by' => Auth::id()]);
        });
    }

    public function updatePrice(int $id, array $data): CustomerItemPrice
    {
        return DB::transaction(function () use ($id, $data) {
            $price = $this->findLockedNewest($id);

            if (isset($data['effective_from'])) {
                $this->assertAfterLatest($price->party_id, $price->item_id, $data['effective_from'], $id);
            }

            return $this->repo->update($id, $data + ['updated_by' => Auth::id()]);
        });
    }

    public function deletePrice(int $id): void
    {
        DB::transaction(function () use ($id) {
            $this->findLockedNewest($id);
            $this->repo->delete($id);
        });
    }

    // Older prices are history: only the newest entry may change.
    private function findLockedNewest(int $id): CustomerItemPrice
    {
        $this->repo->lockParty($this->repo->findById($id)->party_id);
        $price = $this->repo->findById($id);

        if ($price->next_effective_from !== null) {
            throw ValidationException::withMessages([
                'id' => ['Only the newest price for this customer and item can be changed or deleted.'],
            ]);
        }

        return $price;
    }

    private function assertAfterLatest(int $partyId, int $itemId, string $effectiveFrom, ?int $exceptId = null): void
    {
        $latest = $this->repo->findLatest($partyId, $itemId, $exceptId);

        if ($latest && Carbon::parse($effectiveFrom)->toDateString() <= $latest->effective_from->toDateString()) {
            throw ValidationException::withMessages([
                'effective_from' => [
                    "Must be after {$latest->effective_from->format('d-m-Y')}, when the last price for this customer and item starts.",
                ],
            ]);
        }
    }
}
