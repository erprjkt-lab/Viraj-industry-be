<?php

namespace App\Services;

use App\Models\JobCard;
use App\Models\JobCardChallan;
use App\Repositories\JobCardChallanItemRepository;
use App\Repositories\JobCardChallanRepository;
use App\Repositories\JobCardChallanRequestRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class JobCardChallanService
{
    public function __construct(
        protected JobCardChallanRepository $repo,
        protected JobCardChallanItemRepository $itemRepo,
        protected JobCardChallanRequestRepository $requestRepo
    ) {
    }

    public function create(array $data)
    {
        return DB::transaction(function () use ($data) {
            $challan = $this->repo->create([
                'challan_date' => $data['challan_date'] ?? now()->toDateString(),
                'destination_party_id' => $data['destination_party_id'],
                'vehicle_no' => $data['vehicle_no'] ?? null,
                'transport_mode' => $data['transport_mode'] ?? null,
                'status' => JobCardChallan::STATUS_OPEN,
            ]);

            foreach ($data['items'] as $line) {
                $request = $this->requestRepo->lockById($line['challan_request_id']);

                $jobCard = JobCard::findOrFail($request->job_card_id);

                if (in_array($jobCard->status, [JobCard::STATUS_COMPLETED, JobCard::STATUS_CLOSED], true)) {
                    throw ValidationException::withMessages([
                        'job_card_id' => 'This job card is completed/closed and can no longer be challaned out.',
                    ]);
                }

                $pending = (float) $request->requested_qty - (float) $request->dispatched_qty - (float) $request->consumed_qty;
                $dispatchQty = (float) $line['dispatched_qty'];

                if ($dispatchQty > $pending + 0.001) {
                    throw ValidationException::withMessages([
                        'dispatched_qty' => "Dispatched quantity exceeds the pending balance on this request ({$pending}).",
                    ]);
                }

                $this->itemRepo->create([
                    'challan_id' => $challan->id,
                    'challan_request_id' => $request->id,
                    'job_card_id' => $request->job_card_id,
                    'process_id' => $request->process_id,
                    'is_rework' => (bool) $request->is_rework,
                    'dispatched_qty' => $dispatchQty,
                    'received_qty' => 0,
                    'weight' => $line['weight'] ?? null,
                    'rate' => $line['rate'] ?? null,
                ]);

                $this->requestRepo->incrementDispatched($request->id, $dispatchQty);

                if ($pending - $dispatchQty <= 0.001) {
                    $this->requestRepo->markFulfilled($request->id);
                }
            }

            return $this->repo->findById($challan->id);
        });
    }

    public function markReceived(int $challanId)
    {
        $challan = $this->repo->findById($challanId);

        if ($challan->status !== JobCardChallan::STATUS_OPEN) {
            throw ValidationException::withMessages([
                'status' => 'Only an open challan can be marked received.',
            ]);
        }

        return $this->repo->update($challanId, ['status' => JobCardChallan::STATUS_RECEIVED]);
    }

    public function deleteChallan(int $challanId): void
    {
        $challan = $this->repo->findById($challanId);

        if ($challan->status !== JobCardChallan::STATUS_OPEN) {
            throw ValidationException::withMessages([
                'status' => 'Only an open challan (nothing received against it yet) can be deleted.',
            ]);
        }

        foreach ($challan->items as $item) {
            if (in_array($item->jobCard->status, [JobCard::STATUS_COMPLETED, JobCard::STATUS_CLOSED], true)) {
                throw ValidationException::withMessages([
                    'job_card_id' => 'Cannot delete: a job card on this challan is completed/closed.',
                ]);
            }

            if ((float) $item->received_qty > 0.001 || (float) $item->rejected_qty > 0.001) {
                $accountedFor = (float) $item->received_qty + (float) $item->rejected_qty;
                throw ValidationException::withMessages([
                    'challan_id' => "Cannot delete: {$accountedFor} qty already received/rejected back against this challan. Reverse the process log(s) first.",
                ]);
            }
        }

        DB::transaction(function () use ($challan) {
            foreach ($challan->items as $item) {
                $this->requestRepo->decrementDispatched($item->challan_request_id, (float) $item->dispatched_qty);
                $this->requestRepo->markPending($item->challan_request_id);
                $this->itemRepo->delete($item->id);
            }

            $this->repo->delete($challan->id);
        });
    }

    public function unmarkReceived(int $challanId)
    {
        $challan = $this->repo->findById($challanId);

        if ($challan->status !== JobCardChallan::STATUS_RECEIVED) {
            throw ValidationException::withMessages([
                'status' => 'Only a received challan can be reverted to open.',
            ]);
        }

        return $this->repo->update($challanId, ['status' => JobCardChallan::STATUS_OPEN]);
    }

    // Reverse of recheckAndAdvanceStatus — called when reversing a received process log
    // drops an item's received_qty back below its dispatched_qty.
    public function revertToOpenIfIncomplete(int $challanId): void
    {
        $challan = $this->repo->findById($challanId);

        if ($challan->status !== JobCardChallan::STATUS_RECEIVED) {
            return;
        }

        if (! $this->itemRepo->allReceivedForChallan($challanId)) {
            $this->repo->update($challanId, ['status' => JobCardChallan::STATUS_OPEN]);
        }
    }

    public function close(int $challanId)
    {
        $challan = $this->repo->findById($challanId);

        if ($challan->status !== JobCardChallan::STATUS_RECEIVED) {
            throw ValidationException::withMessages([
                'status' => 'A challan must be received before it can be closed.',
            ]);
        }

        return $this->repo->update($challanId, ['status' => JobCardChallan::STATUS_CLOSED]);
    }

    public function getChallanForPrint(int $challanId): JobCardChallan
    {
        return JobCardChallan::with(['destinationParty', 'items.jobCard.item', 'items.process'])
            ->findOrFail($challanId);
    }

    public function getChallansForJobCard(int $jobCardId)
    {
        return $this->repo->findByJobCard($jobCardId);
    }

    public function getChallans(array $filters, int $perPage = 15)
    {
        return $this->repo->findAll($filters, $perPage);
    }

    public function getChallanCounts(array $filters): array
    {
        return $this->repo->countsByStatus($filters);
    }

    // Called after an outsourced process log increments a challan item's
    // received_qty — flips the header to RECEIVED once every line is fully
    // back in, without requiring a manual action.
    public function recheckAndAdvanceStatus(int $challanId): void
    {
        $challan = $this->repo->findById($challanId);

        if ($challan->status !== JobCardChallan::STATUS_OPEN) {
            return;
        }

        if ($this->itemRepo->allReceivedForChallan($challanId)) {
            $this->repo->update($challanId, ['status' => JobCardChallan::STATUS_RECEIVED]);
        }
    }
}
