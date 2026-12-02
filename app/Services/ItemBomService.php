<?php

namespace App\Services;

use App\Repositories\ItemBomRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ItemBomService
{
    protected ItemBomRepository $repo;

    public function __construct(ItemBomRepository $repo)
    {
        $this->repo = $repo;
    }

    public function getBomForItem(int $itemId)
    {
        return $this->repo->findByItem($itemId);
    }

    public function addLine(int $itemId, array $data)
    {
        $this->assertNoCycle($itemId, $data['component_item_id']);

        $data['item_id'] = $itemId;
        $data['created_by'] = Auth::id();

        return $this->repo->create($data);
    }

    public function updateLine(int $bomLineId, array $data)
    {
        $bomLine = $this->repo->findById($bomLineId);

        if (isset($data['component_item_id'])) {
            $this->assertNoCycle($bomLine->item_id, $data['component_item_id']);
        }

        $data['updated_by'] = Auth::id();

        return $this->repo->update($bomLineId, $data);
    }

    public function deleteLine(int $bomLineId)
    {
        return $this->repo->delete($bomLineId);
    }

    private function assertNoCycle(int $itemId, int $componentItemId): void
    {
        if ($componentItemId === $itemId) {
            throw ValidationException::withMessages([
                'component_item_id' => 'An item cannot be a component of itself.',
            ]);
        }

        $visited = [];
        $queue = [$componentItemId];

        while ($queue) {
            $currentId = array_shift($queue);

            if (isset($visited[$currentId])) {
                continue;
            }
            $visited[$currentId] = true;

            foreach ($this->repo->activeComponentIds($currentId) as $nextId) {
                if ($nextId === $itemId) {
                    throw ValidationException::withMessages([
                        'component_item_id' => 'This component would create a circular BOM reference.',
                    ]);
                }
                $queue[] = $nextId;
            }
        }
    }
}
