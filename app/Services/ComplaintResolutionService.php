<?php

namespace App\Services;

use App\Models\ComplaintResolution;
use App\Models\CustomerComplaint;
use App\Repositories\ComplaintResolutionRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ComplaintResolutionService
{
    public function __construct(protected ComplaintResolutionRepository $repo)
    {
    }

    public function createResolution(int $customerComplaintId, array $data, ?UploadedFile $reportDocument = null): ComplaintResolution
    {
        $complaint = CustomerComplaint::findOrFail($customerComplaintId);

        if ($complaint->status === CustomerComplaint::STATUS_CLOSED) {
            throw ValidationException::withMessages([
                'status' => 'This complaint is already closed and cannot take further resolutions.',
            ]);
        }

        return DB::transaction(function () use ($complaint, $data, $reportDocument) {
            $resolution = $this->repo->create([
                'customer_complaint_id' => $complaint->id,
                'report_number' => $data['report_number'],
                'action_taken' => $data['action_taken'],
                'customer_feedback_reference' => $data['customer_feedback_reference'] ?? null,
                'remark' => $data['remark'] ?? null,
                'resolved_by' => Auth::id(),
                'resolved_at' => now(),
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);

            if ($reportDocument) {
                $path = $reportDocument->store("complaints/{$complaint->id}/resolutions/{$resolution->id}", 'public');
                $resolution->update(['report_document' => $path]);
            }

            $complaint->update([
                'status' => CustomerComplaint::STATUS_RESOLVED,
                'updated_by' => Auth::id(),
            ]);

            return $resolution->fresh(ComplaintResolutionRepository::EAGER_LOADS);
        });
    }

    public function getResolutionsForComplaint(int $customerComplaintId)
    {
        return $this->repo->findByComplaint($customerComplaintId);
    }
}
