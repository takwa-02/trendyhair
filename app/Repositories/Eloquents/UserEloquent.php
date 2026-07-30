<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\ProfileResource;
use App\Jobs\SmsJob;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\FcmToken;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Repositories\Uploader;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;


/**
 *
 */
class UserEloquent extends Uploader
{

    /**
     * @var \App\Models\User
     */
    private $model;

    /**
     * @param \App\Models\User $model
     */
    public function __construct(User $model)
    {
        $this->model = $model;
    }

    public function anyData($request)
    {
        try {
            $page_size = isset($request['page_size']) ? $request['page_size'] : max_pagination();
            $page_number = isset($request['page_number']) ? $request['page_number'] : 1;
            $current_page = isset($request['page_number']) ? $request['page_number'] : 1;

            $search = isset($request['search']) ? trim((string) $request['search']) : '';

            $query = $this->model->orderBy('created_at', 'desc')
                ->when($search !== '', function ($q) use ($search) {
                    $q->where(function ($sub) use ($search) {
                        $sub->where('name', 'LIKE', "%{$search}%")
                            ->orWhere('phone', 'LIKE', "%{$search}%");
                    });
                });

            $count = $query->count();
            $page_count = page_count($count, $page_size);
            $page_number = $page_number - 1;
            $page_number = $page_number > $page_count ? $page_count - 1 : $page_number;

            $users = $query->take($page_size)->skip((int)$page_number * $page_size)->latest()->get();

            $data = [
                'data' => ProfileResource::collection($users),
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

    public function showDash($id)
    {
        try {
            $user = $this->model->find($id);
            return response_api(true, 200, null, new ProfileResource($user));
        } catch (\Exception $e) {
            return response_api(false, 500, $e->getMessage(), []);
        }
    }

    public function create($request)
    {
        try {
            DB::beginTransaction();

            $data = [
                'phone' => $request->phone,
                'name' => $request->name,
                'email' => $request->email,
                'password' => $request->password,
                'is_active' => $request->is_active,
                'is_verify' => 1,
                'lang' => 'en',
            ];

            // Handle photo upload if provided
            if ($request->hasFile('photo')) {
                $data['photo'] = $this->storeImage('users', 'photo');
            }
            // Create the user
            $user = User::create($data);

            DB::commit();
            return response_api(true, 200, __('app.success'),  new ProfileResource($user));
        } catch (\Exception $ex) {
            DB::rollBack();

            return response_api(false, 422, null, $ex);
        }
    }


    public function update($request, $user_id = null)
    {
        try {
            DB::begintransaction();
            if ($user_id) {
                // Find the user by ID
                $user = $this->model->find($user_id);
            } else {
                $user = authApi();
            }
            // Update the user
            $user->update([
                'name' => $request->name ?? $user->name,
                'email' => $request->email ?? null,
                'phone' => $request->phone ?? $user->phone,
                'photo' => $request->hasFile('photo') ? $this->storeImage('users', 'photo') : $user->photo,
                'lang' => $request->lang ?? $user->lang,
            ]);

            if ($request->password) {
                $user->update([
                    'password' => $request->password,
                ]);
            }
            DB::commit();

            return response_api(true, 200, null, new ProfileResource($user));
        } catch (\Exception $ex) {
            DB::rollBack();

            return response_api(false, 422, __('app.update_failed'), ['error' => $ex->getMessage()]);
        }
    }

    function changeStatus(array $data, $id)
    {
        $user = $this->model->find($id);
        if (isset($user)) {
            $user->is_active = $data['status'] == 'true' ? 1 : 0;
            if ($user->save()) {
                return response_api(true, 200, null, $user);
            }
        }

        return response_api(false, 422);
    }

    function delete($id)
    {
        $user = $this->model->findOrFail($id);

        if ($user) {
            DB::beginTransaction();
            if ($user->photo) {
                $this->removeImage($user->getAttributes()['photo']);
            }
            $user->delete();
            DB::commit();

            return response_api(true, 200, __('app.deleted'), empObj());
        }
        DB::rollback();

        return response_api(false, 422, null, empObj());
    }


    // access token
    public function login(bool $accountJustCreated = false)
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
                $message = __('auth.invalid_oauth_client_user');
            }

            return response_api(false, 401, $message, []);
        }
        if (!isset($token_obj->access_token)) {
            return response_api(false, 422, __('auth.failed'), []);
        }

        $user = $this->model->where('phone', request('username', request('phone')))->first();

        if (! $user) {
            return response_api(false, 422, __('auth.failed'), []);
        }

        if (! $user->is_active) {
            return response_api(false, 422, __('app.account_inactive'), []);
        }

        // Save FCM token
        // saveFcmToken($user, \request()->get('fcm_token'), \request()->get('device_id'), \request()->get('device_type'));

        // Handle unverified account
        if (!$user->is_verify) {
            return response_api(true, 200, __('app.account_unverified'), [
                'token' => null,
                'user' => $user,
            ]);
        }

        // Prepare the token object
        $token = (object)[
            'token_type' => $token_obj->token_type,
            'expires_in' => $token_obj->expires_in,
            'access_token' => $token_obj->access_token,
            'refresh_token' => $token_obj->refresh_token,
        ];


        $isAr = \request()->header('lang') == 'ar';
        $message = $accountJustCreated
            ? ($isAr ? 'تم إنشاء حساب بنجاح' : 'Account created successfully')
            : ($isAr ? 'تم تسجيل الدخول بنجاح' : 'Login successful');

        // Return success response
        return response_api(true, 200, $message, [
            'token' => $token,
            'user' => $user,
        ]);
    }

    // refresh token
    function refreshToken()
    {
        $response = Route::dispatch(passportTokenRequest());

        $data = json_decode($response->getContent());
        $statusCode = json_decode($response->getStatusCode());

        if (isset($data->error))
            return response_api(false, $statusCode, $data->message, []);
        return response_api(true, 200, null, [
            'token_type' => $data->token_type,
            'expires_in' => $data->expires_in,
            'access_token' => $data->access_token,
            'refresh_token' => $data->refresh_token,
        ]);
    }


    public function profile()
    {
        return response_api(true, 200, null, new ProfileResource(auth()->user()));
    }


    public function postLogin($request)
    {
        // Attempt to find the user by phone
        $user = $this->model->where('phone', $request->phone)->first();
        $msg = [];

        if ($user) {
            // Handle login via the AppLoginRepository
            \request()->merge(['username' => $request->phone]);
            return $this->login();
        }

        return response_api(false, 404, __('app.phone_not_exist'), empObj());
    }


    public function register($request)
    {
        if ($this->model->where('phone', $request->phone)->exists()) {
            return response_api(false, 422, __('app.phone_already_registered'), empObj());
        }

        DB::beginTransaction();

        try {
            $user = $this->model->create([
                'phone' => $request->phone,
                'name' => $request->name,
                'email' => null,
                'password' => $request->password,
                'is_active' => 1,
                'is_verify' => 1,
            ]);

            \request()->merge(['username' => $request->phone]);

            $response = $this->login(true);
            $payload = json_decode($response->getContent(), true);

            if (! ($payload['status'] ?? false)) {
                DB::rollBack();

                return $response;
            }

            DB::commit();

            return $response;
        } catch (\Exception $ex) {
            DB::rollBack();

            return response_api(false, 422, __('app.error'), ['error' => $ex->getMessage()]);
        }
    }



    public function softDelete($user_id = null)
    {
        $user_id = (int) ($user_id ?? authApiId());
        $user = \request()->user() ?? $this->model->newQuery()->find($user_id);

        if (! $user || (int) $user->id !== $user_id) {
            return response_api(false, 404, __('app.user_not_found'), empObj());
        }

        $email = $user->getRawOriginal('email') ?? $user->email;
        $phone = $user->getRawOriginal('phone') ?? $user->phone;

        DB::transaction(function () use ($user, $user_id, $email, $phone) {
            $this->revokePassportTokensForUser($user_id);

            DB::table('oauth_auth_codes')->where('user_id', $user_id)->update(['revoked' => true]);

            $cartIds = Cart::query()->where('user_id', $user_id)->pluck('id');
            if ($cartIds->isNotEmpty()) {
                CartItem::query()->whereIn('cart_id', $cartIds)->delete();
                Cart::query()->where('user_id', $user_id)->delete();
            }

            DB::table('favorites')
                ->where('user_id', $user_id)
                ->whereNull('deleted_at')
                ->update(['deleted_at' => now()]);

            $orderIds = Order::query()->where('user_id', $user_id)->pluck('id');
            if ($orderIds->isNotEmpty()) {
                OrderItem::query()->whereIn('order_id', $orderIds)->delete();
                Order::query()->where('user_id', $user_id)->delete();
            }

            WalletTransaction::query()->where('user_id', $user_id)->delete();

            DB::table('sessions')->where('user_id', $user_id)->delete();

            if ($email) {
                DB::table('password_reset_tokens')->where('email', $email)->delete();
            }

            $updates = [];
            if ($phone !== null && $phone !== '') {
                $updates['phone'] = $phone.'_'.$user_id.'_d';
            }
            if ($email !== null && $email !== '') {
                $updates['email'] = $email.'_'.$user_id.'_d';
            }
            if ($updates !== []) {
                $user->update($updates);
            }

            $user->delete();
        });

        return response_api(true, 200, __('app.success'), empObj());
    }

    private function revokePassportTokensForUser(int $userId): void
    {
        $accessTokenIds = DB::table('oauth_access_tokens')
            ->where('user_id', $userId)
            ->pluck('id');

        DB::table('oauth_refresh_tokens')
            ->whereIn('access_token_id', $accessTokenIds)
            ->update(['revoked' => true]);

        DB::table('oauth_access_tokens')
            ->where('user_id', $userId)
            ->update(['revoked' => true]);
    }

    /**
     * @param $user_id
     *
     * @return \Illuminate\Http\JsonResponse
     * @throws \Psr\Container\ContainerExceptionInterface
     * @throws \Psr\Container\NotFoundExceptionInterface
     */
    public function logout($user_id = null)
    {
        // Determine the user ID and revoke the token
        $user_id = $user_id ?? authApiId();
        $user = \request()->user();

        // Revoke the user's current access token
        if ($user) {
            $user->token()->revoke();
        }

        if ($user_id) {
            $this->revokePassportTokensForUser((int) $user_id);
        }

        // Reset device token status
        // $device_reset = false;

        // Update FCM token status based on provided device info
        $device_reset = FcmToken::where('user_id', $user_id)
            ->when(\request()->filled('device_id'), function ($query) {
                $query->where('device_id', \request()->get('device_id'));
            })
            ->when(\request()->filled('device_type'), function ($query) {
                $query->where('device_type', \request()->get('device_type'));
            })
            ->update(['status' => 'off']);

        // If no specific device info provided, reset status for all FCM tokens of 'cooker' or 'customer' type
        if (!$device_reset) {
            $device_reset = FcmToken::where('user_id', $user_id)->update(['status' => 'off']);
        }

        // Return appropriate response based on success
        return response_api(
            $device_reset,
            $device_reset ? 200 : 422,
            $device_reset ? __('app.logout_success') : __('app.logout_failed'),
            empObj()
        );
    }
}
