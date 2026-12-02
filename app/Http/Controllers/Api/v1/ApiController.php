<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Http\Response as Res;

class ApiController extends Controller
{
    protected function lookupPermission(string $permission, string $lookup): string
    {
        $permissions = [$permission];

        foreach (config("rbac_modules.lookup_access.{$lookup}", []) as $module) {
            foreach (['read', 'write', 'modify'] as $action) {
                $permissions[] = "{$action} {$module}";
            }
        }

        return 'permission:' . implode('|', $permissions);
    }

    protected function success(string $message = 'Success', mixed $data = null, int $code = Res::HTTP_OK): JsonResponse
    {
        $response = [
            'status' => 'success',
            'message' => $message,
        ];

        if ($data !== null) {
            $response['data'] = $data;
        }

        return response()->json($response, $code);
    }

    protected function paginated(string $message, ResourceCollection $resource, LengthAwarePaginator $paginator): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => $message,
            'data' => $resource,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ]);
    }

    /**
     * Same envelope as paginated(), for paginators already carrying plain arrays
     * (report services that transform() their collection) instead of a Resource.
     */
    protected function paginatedArray(string $message, LengthAwarePaginator $paginator): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => $message,
            'data' => $paginator->getCollection()->values()->all(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ]);
    }

    protected function created(string $message = 'Resource created', mixed $data = null): JsonResponse
    {
        return $this->success($message, $data, Res::HTTP_CREATED);
    }

    protected function error(string $message = 'Error', int $code = Res::HTTP_BAD_REQUEST): JsonResponse
    {
        return response()->json([
            'status' => 'error',
            'message' => $message,
        ], $code);
    }

    protected function notFound(string $message = 'Resource not found'): JsonResponse
    {
        return $this->error($message, Res::HTTP_NOT_FOUND);
    }

    protected function conflict(string $message = 'Conflict'): JsonResponse
    {
        return $this->error($message, Res::HTTP_CONFLICT);
    }

    /**
     * Optimistic-concurrency guard for edits: if the request carries the
     * `updated_at` it last saw and the record has moved on since, abort with
     * 409 instead of silently overwriting someone else's change.
     *
     * Opt-in by the client — requests that don't send `updated_at` are
     * unaffected, so this never changes behavior for callers that haven't
     * adopted the conflict check yet.
     */
    protected function assertNotStale($model, ?string $clientUpdatedAt): void
    {
        if (empty($clientUpdatedAt) || ! $model->updated_at) {
            return;
        }

        try {
            $isStale = ! $model->updated_at->equalTo($clientUpdatedAt);
        } catch (\Exception $e) {
            return;
        }

        if ($isStale) {
            abort(Res::HTTP_CONFLICT, 'This record was changed by someone else. Please reload and try again.');
        }
    }
}
