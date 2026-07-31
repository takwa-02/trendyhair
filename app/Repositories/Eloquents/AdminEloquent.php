<?php

namespace App\Repositories\Eloquents;

use App\Models\Admin;
use App\Repositories\Uploader;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Role;

/**
 *
 */
class AdminEloquent extends Uploader
{
    /**
     * @var Admin
     */
    private $model;

    /**
     * @param Admin $model
     */
    public function __construct(Admin $model)
    {
        $this->model = $model;
    }

    function index()
    {
        try {
            $page_size = isset($request['page_size']) ? $request['page_size'] : max_pagination();
            $page_number = isset($request['page_number']) ? $request['page_number'] : 1;
            $current_page = isset($request['page_number']) ? $request['page_number'] : 1;

            $query = $this->model->orderBy('created_at', 'desc');

            $count = $query->count();
            $page_count = page_count($count, $page_size);
            $page_number = $page_number - 1;
            $page_number = $page_number > $page_count ? $page_count - 1 : $page_number;

            $admins = $query->take($page_size)->skip((int)$page_number * $page_size)->latest()->get();

            $data = [
                'admins' => $admins,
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

    public function show($id)
    {
        $admin = $this->model->find($id);
        if (!$admin) {
            return response_api(false, 200, 'not found', empObj());
        }
        $adminRoles = $admin->roles()->select('id', 'name')->pluck('id')->toArray();

        $data = [
            'admin' => $admin,
            'adminRoles' => $adminRoles,
            'roles' => Role::where('guard_name', 'admin')->get(),
        ];

        return response_api(true, 200, null, $data);
    }

    function create(array $data)
    {
        try {
            DB::beginTransaction();
            $admin = Admin::create([
                'email' => $data['email'],
                'name' => $data['name'],
                'phone' => $data['phone'],
                'username' => $data['phone'],
                'password' => bcrypt($data['password']) ?? '',
            ]);

            $admin->syncRoles($data['role']);

            if (isset($data['logo'])) {
                // remove previous photo
                $this->removeImage($admin->photo);
                $admin->update([
                    'photo' => $this->storeImage('admins', 'logo'),
                ]);
            }
            DB::commit();

            return response_api(true, 200, __('app.success'), $admin);
        } catch (Exception $ex) {
            DB::rollBack();

            return response_api(false, 422, null, $ex);
        }
    }

    function update(array $data, $id = null)
    {
        $admin = $this->model->find($id);
        $admin->update([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'username' => $data['phone'],
        ]);
        if (isset($data['password'])) {
            $admin->update([
                'password' => bcrypt($data['password']),
            ]);
        }

        if (isset($data['role'])) {
            DB::table('model_has_roles')->where('model_id', $admin->id)->delete();
            $admin->syncRoles($data['role']);
        }

        if (isset($data['logo'])) {
            $this->removeImage($admin->photo);
            $admin->update([
                'photo' => $this->storeImage('admins', 'logo'),
            ]);
        }

        return response_api(true, 200, __('app.success'), $admin);
    }


    function delete($id)
    {
        $admin = $this->model->findOrFail($id);

        if ($admin && $admin->username != 'Administrator') {
            DB::beginTransaction();
            if ($admin->photo) {
                $this->removeImage($admin->getAttributes()['photo']);
            }
            $admin->delete();
            DB::commit();

            return response_api(true, 200, __('app.deleted'), empObj());
        }
        DB::rollback();

        return response_api(false, 422, null, empObj());
    }

    public function postLogin($request)
    {
        $login = $request->phone ?? $request->username;

        $admin = $this->model->newQuery()
            ->where('phone', $login)
            ->orWhere('username', $login)
            ->orWhere('email', $login)
            ->first();

        if ($admin) {
            \request()->merge(['username' => $login]);

            return $this->login();
        }

        return response_api(false, 404, __('app.phone_not_exist'), empObj());
    }

    public function profile()
    {
        return response_api(true, 200, null, auth('admin')->user());
    }

    public function updateProfile($request, $admin_id = null)
    {
        try {
            DB::begintransaction();
            if ($admin_id) {
                // Find the admin by ID
                $admin = $this->model->find($admin_id);
            } else {
                $admin = authAdmin();
            }
            // Update the admin
            $admin->update([
                'name' => $request->name ?? $admin->name,
                'email' => $request->email ?? $admin->email,
                'username' => $request->username ?? $admin->username,
                'phone' => $request->phone ?? $admin->phone,
                'photo' => $request->hasFile('photo') ? $this->storeImage('admins', 'photo') : $admin->photo,
            ]);

            DB::commit();

            return response_api(true, 200, null, $admin);
        } catch (\Exception $ex) {
            DB::rollBack();

            return response_api(false, 422, __('app.update_failed'), ['error' => $ex->getMessage()]);
        }
    }

    // access token
    public function login()
    {
        $response = Route::dispatch(passportTokenRequest());

        $token_obj = json_decode($response->getContent());

        // Handle authentication errors
        if (isset($token_obj->status) && !$token_obj->status) {
            return response_api(false, 422, __('auth.failed'), []);
        }
        if (isset($token_obj->error)) {
            $message = $token_obj->message ?? __('auth.failed');

            if ($token_obj->error === 'invalid_client') {
                $message = __('auth.invalid_oauth_client');
            }

            return response_api(false, 401, $message, []);
        }
        if (!isset($token_obj->access_token)) {
            return response_api(false, 422, __('auth.failed'), []);
        }

        $admin = $this->model->where('phone', request('username', request('phone')))->first();

        if (! $admin) {
            return response_api(false, 422, __('auth.failed'), []);
        }

        if ($admin->status != 'active') {
            return response_api(false, 422, __('app.account_inactive'), []);
        }

        // Prepare the token object
        $token = (object)[
            'token_type' => $token_obj->token_type,
            'expires_in' => $token_obj->expires_in,
            'access_token' => $token_obj->access_token,
            'refresh_token' => $token_obj->refresh_token,
        ];

        // Return success response
        return response_api(true, 200, null, [
            'token' => $token,
            'admin' => $admin,
            'permissions' => $admin->getAllPermissions()->pluck('name')->toArray(),
        ]);
    }

    // refresh token
    function refreshToken()
    {
        $response = Route::dispatch(passportTokenRequest());

        $data = json_decode($response->getContent());
        $statusCode = (int) $response->getStatusCode();

        if (isset($data->error)) {
            return response_api(false, $statusCode, $data->message ?? __('auth.failed'), []);
        }

        // `isset($data->error)` is false when $data is null too, so the old
        // code fell straight through and dereferenced null. This was the
        // single noisiest error in production (thousands of occurrences):
        // any non-JSON or unexpected response from the token endpoint became
        // a 500 instead of a clean auth failure.
        if (! $data || ! isset($data->access_token)) {
            return response_api(false, 401, __('auth.failed'), []);
        }

        return response_api(true, 200, null, [
            'token_type' => $data->token_type ?? 'Bearer',
            'expires_in' => $data->expires_in ?? null,
            'access_token' => $data->access_token,
            'refresh_token' => $data->refresh_token ?? null,
        ]);
    }

    public function logout($admin_id = null)
    {
        // Determine the admin ID and revoke the token
        $admin_id = $admin_id ?? authAdminId();
        $admin = \request()->user();

        // Revoke the user's current access token
        if ($admin) {
            $admin->token()->revoke();
        }

        // Revoke all tokens for the given admin_id if specified
        if ($admin_id) {
            $access_token_ids = DB::table('oauth_access_tokens')
                ->where('user_id', $admin_id)
                ->pluck('id');

            DB::table('oauth_access_tokens')->where('user_id', $admin_id)->update(['revoked' => true]);
            DB::table('oauth_refresh_tokens')->whereIn('access_token_id', $access_token_ids)->update(['revoked' => true]);
        }

        // Return appropriate response based on success
        return response_api(200, __('app.logout_success'), empObj());
    }
}
