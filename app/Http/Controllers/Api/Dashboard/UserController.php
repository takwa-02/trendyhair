<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\User\CreateUserRequest;
use App\Http\Requests\Panel\User\UpdateUserRequest;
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

    public function index(Request $request)
    {
        return $this->user->anyData($request->all());
    }

    public function show($id)
    {
        return $this->user->showDash($id);
    }

    public function store(CreateUserRequest $request)
    {
        return $this->user->create($request);
    }

    public function update(UpdateUserRequest $request, $id)
    {
        return $this->user->update($request, $id);
    }

    public function destroy($id)
    {
        return $this->user->delete($id);
    }
}
