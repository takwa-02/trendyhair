<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\Admin\AdminLoginRequest;
use App\Http\Requests\Panel\Admin\CreateAdminRequest;
use App\Http\Requests\Panel\Admin\UpdateAdminRequest;
use App\Repositories\Eloquents\AdminEloquent;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    private $admin;

    /**
     * @param \App\Repositories\Eloquents\AdminEloquent $adminEloquent
     */
    public function __construct(AdminEloquent $adminEloquent)
    {
        $this->admin = $adminEloquent;
    }

    public function index(Request $request)
    {
        return $this->admin->index($request->all());
    }

    public function show($id)
    {
        return $this->admin->show($id);
    }

    public function store(CreateAdminRequest $request)
    {
        return $this->admin->create($request->all());
    }

    public function update(UpdateAdminRequest $request, $id = null)
    {
        return $this->admin->update($request->all(), $id);
    }

    public function destroy($id)
    {
        return $this->admin->delete($id);
    }

    public function profile()
    {
        return $this->admin->profile();
    }

    public function login(AdminLoginRequest $request)
    {
        return $this->admin->postLogin($request);
    }

    public function updateProfile(Request $request)
    {
        return $this->admin->updateProfile($request);
    }

    public function refreshToken(Request $request)
    {
        return $this->admin->refreshToken();
    }

    public function logout(Request $request)
    {
        return $this->admin->logout();
    }
}
