<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\EmployeeResource;
use App\Services\AuthService;
use Illuminate\Http\Request;

class AuthController extends ApiController
{
    public function __construct(private AuthService $authService)
    {
    }

    public function login(LoginRequest $request)
    {
        $result = $this->authService->login($request->validated());

        return $this->success('Login successful', [
            'token' => $result['token'],
            'token_type' => $result['token_type'],
            'employee' => EmployeeResource::make($result['employee']),
        ]);
    }

    public function logout(Request $request)
    {
        $this->authService->logout($request->user());

        return $this->success('Logged out successfully');
    }

    public function me(Request $request)
    {
        return $this->success('Profile retrieved', EmployeeResource::make($request->user()));
    }
}
