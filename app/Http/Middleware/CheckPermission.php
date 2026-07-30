<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;

class CheckPermission
{
    public function handle(Request $request, Closure $next)
    {
        /************/


        $admin = auth()->guard('admin')->user();
//        auth()->guard('admin')->logout();
        if ($admin != NULL) {
            /*********************************/

            $routeName = Route::currentRouteName();

//            dd($routeName);
            $link = Permission::where('guard_name', 'admin')->where('link', $routeName)->first();
//                        dd($link);
//                        dd($admin);
//             dd($admin->hasPermissionTo($link->name));
            //معناة انة الرابط علية صلاحيات
            if ($link != NULL) {
                $hasLink = $admin->hasPermissionTo($link->name);

                if (!$hasLink) {
                    if (request()->wantsJson() || request()->ajax())
                        return response_api(false, 403, 'error you don\'t have permission to do that (http 403)', []);
                    else
                    {
//                        return redirect('/no-access');
                        return redirect()->back();
                    }

                } else {
                    session()->flash('permission_id', $link->id);
                    return $next($request);
                }
            }
        }

        return $next($request);
    }
}
