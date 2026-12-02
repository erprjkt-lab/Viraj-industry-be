<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\MaterialGradeResource;
use App\Models\MaterialGrade;
use App\Services\MaterialGradeService;
use Illuminate\Http\Request;

class MaterialGradeController extends ApiController
{
    public function __construct(private MaterialGradeService $materialGradeService)
    {
        $this->middleware($this->lookupPermission('read material-grades', 'material-grades'))->only(['index', 'show']);
        $this->middleware('permission:write material-grades')->only(['store']);
        $this->middleware('permission:modify material-grades')->only(['update']);
        $this->middleware('permission:delete material-grades')->only(['destroy']);
    }

    public function index(Request $request)
    {
        $materialGrades = $this->materialGradeService->getMaterialGrades((int) $request->query('per_page', 15), $request->query('search'));

        return $this->paginated('Material grades retrieved', MaterialGradeResource::collection($materialGrades), $materialGrades);
    }

    public function show(MaterialGrade $materialGrade)
    {
        $materialGrade = $this->materialGradeService->getMaterialGradeById($materialGrade->id);

        return $this->success('Material grade retrieved', MaterialGradeResource::make($materialGrade));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'material_grade' => ['required', 'string', 'max:100', 'unique:material_grades,material_grade'],
            'material_type' => ['nullable', 'string', 'max:100'],
            'standard' => ['nullable', 'string', 'max:100'],
            'specification' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'integer'],
        ]);

        $materialGrade = $this->materialGradeService->createMaterialGrade($data);

        return $this->created('Material grade created', MaterialGradeResource::make($materialGrade));
    }

    public function update(Request $request, MaterialGrade $materialGrade)
    {
        $data = $request->validate([
            'material_grade' => ['sometimes', 'string', 'max:100', "unique:material_grades,material_grade,{$materialGrade->id}"],
            'material_type' => ['sometimes', 'nullable', 'string', 'max:100'],
            'standard' => ['sometimes', 'nullable', 'string', 'max:100'],
            'specification' => ['sometimes', 'nullable', 'string', 'max:255'],
            'status' => ['sometimes', 'nullable', 'integer'],
        ]);

        $materialGrade = $this->materialGradeService->updateMaterialGrade($materialGrade->id, $data);

        return $this->success('Material grade updated', MaterialGradeResource::make($materialGrade));
    }

    public function destroy(MaterialGrade $materialGrade)
    {
        $this->materialGradeService->deleteMaterialGrade($materialGrade->id);

        return $this->success('Material grade deleted');
    }
}
