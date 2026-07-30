<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\Admin\RoleRequest;
use App\Repositories\Eloquents\RoleEloquent;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use App\Models\Permission;

class RoleController extends Controller
{
    protected $role;

    public function __construct(RoleEloquent $role)
    {
        $this->role = $role;
    }

    public function index(Request $request)
    {
        return $this->role->index($request->all());
    }

    public function show($id)
    {
        return $this->role->show($id);
    }

    public function getAllPermissions()
    {
        return $this->role->getAllPermissions();
    }

    public function store(RoleRequest $request)
    {
        return $this->role->create($request->all());
    }

    public function update(Request $request, $id)
    {
        $requestData = $request->all();

        $permissions = $requestData['permission'];
        $joinedPermissions = [];

        foreach ($permissions as $permission) {
            $per = Permission::where('name', $permission)->first();
            if ($per->parent_id == 0) {
                $joinedPermissions[] = $permission;
            } else {
                $joinedPermissions[] = $permission;
                $parentPermission = Permission::where('id', $per->parent_id)->first()->name;
                $joinedPermissions[] = $parentPermission;
                if (Permission::where('id', $per->parent_id)->first()->parent_id != 0) {
                    $parentOfParent = Permission::where('id', Permission::where('id', $per->parent_id)->first()->parent_id)->first()->name;
                    $joinedPermissions[] = $parentOfParent;
                }
            }
        }

        $joinedPermissions = array_unique($joinedPermissions);

        $requestData['permission'] = $joinedPermissions;

        return $this->role->update($requestData, $id);
    }

    public function destroy($id)
    {
        return $this->role->delete($id);
    }
}
