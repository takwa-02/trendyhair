<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\User\LoginRequest;
use App\Http\Requests\Api\User\RegisterRequest;
use App\Http\Requests\Api\User\UpdateRequest;
use App\Repositories\Eloquents\UserEloquent;
use Illuminate\Http\Request;

class UserController extends Controller
{
    private $user;

    /**
     * @param \App\Repositories\Eloquents\UserEloquent $userEloquent
     */
    public function __construct(UserEloquent $userEloquent)
    {
        $this->user = $userEloquent;
    }

    public function profile()
    {
        return $this->user->profile();
    }

    public function login(LoginRequest $request)
    {
        return $this->user->postLogin($request);
    }

    public function register(RegisterRequest $request)
    {
        return $this->user->register($request);
    }

    public function update(UpdateRequest $request)
    {
        return $this->user->update($request);
    }

    public function refreshToken(Request $request)
    {
        return $this->user->refreshToken();
    }

    public function softDelete(Request $request)
    {
        return $this->user->softDelete();
    }

    public function logout(Request $request)
    {
        return $this->user->logout();
    }
}
