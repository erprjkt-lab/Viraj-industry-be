<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class EmployeeResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'employee_code' => $this->employee_code,
            'employee_name' => $this->employee_name,
            'name' => $this->name,
            'gender' => $this->gender,
            'date_of_birth' => $this->date_of_birth?->toDateString(),
            'branch' => $this->branch,
            'department_id' => $this->department_id,
            'department_name' => $this->whenLoaded('department', fn () => $this->department?->name),
            'designation_id' => $this->designation_id,
            'designation_name' => $this->whenLoaded('designation', fn () => $this->designation?->name),
            'shift_id' => $this->shift_id,
            'shift_name' => $this->whenLoaded('shift', fn () => $this->shift?->shift_name),
            'joining_date' => $this->joining_date?->toDateString(),
            'employee_type' => $this->employee_type,
            'salary' => $this->salary,
            'work_location' => $this->work_location,
            'status' => $this->status,
            'role' => $this->role,
            'email' => $this->email,
            'username' => $this->username,
            'phone_number' => $this->phone_number,
            'roles' => $this->roles->pluck('name'),
            'permissions' => $this->getAllPermissions()->pluck('name'),
            'created_at' => $this->created_at?->toISOString(),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
        ];
    }
}
