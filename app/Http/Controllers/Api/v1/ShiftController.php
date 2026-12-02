<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\ShiftResource;
use App\Models\Shift;
use App\Services\ShiftService;
use Illuminate\Http\Request;

class ShiftController extends ApiController
{
    public function __construct(private ShiftService $shiftService)
    {
        $this->middleware($this->lookupPermission('read shifts', 'shifts'))->only(['index', 'show']);
        $this->middleware('permission:write shifts')->only(['store']);
        $this->middleware('permission:modify shifts')->only(['update']);
        $this->middleware('permission:delete shifts')->only(['destroy']);
    }

    public function index(Request $request)
    {
        $shifts = $this->shiftService->list($request->all());

        return $this->paginated('Shifts retrieved', ShiftResource::collection($shifts), $shifts);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'shift_name' => ['required', 'string', 'max:255'],
            'shift_start' => ['required', 'date_format:H:i'],
            'shift_end' => ['required', 'date_format:H:i'],
            'lunch_start' => ['required', 'date_format:H:i'],
            'lunch_end' => ['required', 'date_format:H:i'],
        ]);

        $shift = $this->shiftService->create($data);

        return $this->created('Shift created', ShiftResource::make($shift));
    }

    public function show(Shift $shift)
    {
        $shift = $this->shiftService->find($shift->id);

        return $this->success('Shift retrieved', ShiftResource::make($shift));
    }

    public function update(Request $request, Shift $shift)
    {
        $data = $request->validate([
            'shift_name' => ['sometimes', 'required', 'string', 'max:255'],
            'shift_start' => ['sometimes', 'required', 'date_format:H:i'],
            'shift_end' => ['sometimes', 'required', 'date_format:H:i'],
            'lunch_start' => ['sometimes', 'required', 'date_format:H:i'],
            'lunch_end' => ['sometimes', 'required', 'date_format:H:i'],
        ]);

        $shift = $this->shiftService->update($shift, $data);

        return $this->success('Shift updated', ShiftResource::make($shift));
    }

    public function destroy(Shift $shift)
    {
        if ($this->shiftService->isInUse($shift)) {
            return $this->conflict('Shift is assigned to one or more employees and cannot be deleted');
        }

        $this->shiftService->delete($shift);

        return $this->success('Shift deleted');
    }
}
