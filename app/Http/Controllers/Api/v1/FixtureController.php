<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\FixtureResource;
use App\Models\Fixture;
use App\Services\FixtureService;
use Illuminate\Http\Request;

class FixtureController extends ApiController
{
    public function __construct(private FixtureService $fixtureService)
    {
        $this->middleware($this->lookupPermission('read fixtures', 'fixtures'))->only(['index', 'show']);
        $this->middleware('permission:write fixtures')->only(['store']);
        $this->middleware('permission:modify fixtures')->only(['update']);
        $this->middleware('permission:delete fixtures')->only(['destroy']);
    }

    public function index(Request $request)
    {
        $fixtures = $this->fixtureService->getFixtures((int) $request->query('per_page', 15), $request->query('search'));

        return $this->paginated('Fixtures retrieved', FixtureResource::collection($fixtures), $fixtures);
    }

    public function show(Fixture $fixture)
    {
        $fixture = $this->fixtureService->getFixtureById($fixture->id);

        return $this->success('Fixture retrieved', FixtureResource::make($fixture));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:100', 'unique:fixtures,code'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'integer'],
        ]);

        $fixture = $this->fixtureService->createFixture($data);

        return $this->created('Fixture created', FixtureResource::make($fixture));
    }

    public function update(Request $request, Fixture $fixture)
    {
        $data = $request->validate([
            'code' => ['sometimes', 'string', 'max:100', "unique:fixtures,code,{$fixture->id}"],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:255'],
            'status' => ['sometimes', 'nullable', 'integer'],
        ]);

        $fixture = $this->fixtureService->updateFixture($fixture->id, $data);

        return $this->success('Fixture updated', FixtureResource::make($fixture));
    }

    public function destroy(Fixture $fixture)
    {
        $this->fixtureService->deleteFixture($fixture->id);

        return $this->success('Fixture deleted');
    }
}
