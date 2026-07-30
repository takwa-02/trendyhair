<?php

namespace App\Repositories\Eloquents;

use App\Models\Permission;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

/**
 *
 */
class RoleEloquent
{
    /**
     * @var \Spatie\Permission\Models\Role
     */
    private $model;
    private $guard_name;

    /**
     * @param \Spatie\Permission\Models\Role $model
     */
    public function __construct(Role $model)
    {
        $this->model = $model;
        $this->guard_name = 'admin';
    }

    function index()
    {
        try {
            $page_size = isset($request['page_size']) ? $request['page_size'] : max_pagination();
            $page_number = isset($request['page_number']) ? $request['page_number'] : 1;
            $current_page = isset($request['page_number']) ? $request['page_number'] : 1;

            $query = $this->model->where('guard_name', $this->guard_name)->orderBy('created_at', 'desc');

            $count = $query->count();
            $page_count = page_count($count, $page_size);
            $page_number = $page_number - 1;
            $page_number = $page_number > $page_count ? $page_count - 1 : $page_number;

            $roles = $query->take($page_size)->skip((int)$page_number * $page_size)->latest()->get();

            $data = [
                'roles' => $roles,
                'pagination' => [
                    'current_page' => intval($current_page),
                    'total_pages' => $page_count,
                    'total_items' => $count,
                    'page_size' => intval($page_size),
                ]
            ];
            return response_api(true, 200, null, $data);
        } catch (\Exception $e) {
            return response_api(false, 500, $e->getMessage(), []);
        }
    }

    function show($id)
    {
        $role = Role::where('guard_name', 'admin')->find($id);
        if (!$role) {
            return response_api(false, 200, 'not found', empObj());
        }
        $permissions = Permission::where('parent_id', 0)->where('guard_name', 'admin')->get();
        $rolePermissions = $role->permissions->pluck('name')->toArray();

        $data = [
            'role' => $role,
            'permissions' => $permissions,
            'rolePermissions' => $rolePermissions,
        ];

        return response_api(true, 200, null, $data);
    }

    function getAllPermissions()
    {
        $permissions = Permission::where('guard_name', 'admin')->get();
        $data = [
            'permissions' => $permissions,
        ];
        return response_api(true, 200, null, $data);
    }

    /**
     * @param array $data
     * @return \Illuminate\Database\Eloquent\Collection
     */
    function getAll(array $data)
    {
        return $this->model->all();
    }

    /**
     * @param $id
     * @return mixed
     */
    function getById($id)
    {
        return $this->model->findorfail($id);
    }

    /**
     * @param array $data
     * @return \Illuminate\Http\JsonResponse
     */
    function create(array $data)
    {
        try {
            DB::beginTransaction();

            $role = Role::create([
                'name' => $data['name'],
                'guard_name' => $this->guard_name
            ]);
            $role->syncPermissions($data['permission']);

            DB::commit();
            return response_api(true, 200, __('app.success'), $role);
        } catch (\Exception $ex) {
            DB::rollBack();
            return response_api(false, 422, null, []);
        }
    }

    /**
     * @param array $data
     * @param $id
     * @return \Illuminate\Http\JsonResponse
     */
    function update(array $data, $id = null)
    {
        $role = $this->model->where('guard_name', $this->guard_name)->find($id);
        try {
            $role->update([
                'name' => $data['name'],
            ]);
            $role->syncPermissions($data['permission']);
            return response_api(true, 200, __('app.success'), $role);
        } catch (\Exception $ex) {
            return response_api(false, 422, __('app.error'));
        }
    }

    /**
     * @param $id
     * @return \Illuminate\Http\JsonResponse
     */
    function delete($id)
    {
        $role = $this->model->where('guard_name', $this->guard_name)->find($id);

        if (isset($role) && $role->delete()) {
            return response_api(true, 200, __('app.deleted'), []);
        }

        return response_api(false, 422, __('app.no_deleted'), []);
    }

    /**
     * @return mixed
     */
    function count()
    {
        return $this->model->count();
    }
}
