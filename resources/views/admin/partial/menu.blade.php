<!--begin::Menu-->
<div class="menu menu-column menu-rounded menu-sub-indention fw-semibold fs-6" id="#kt_app_sidebar_menu"
    data-kt-menu="true" data-kt-menu-expand="false">
    @foreach ($menus as $menu)
        <?php
        $menu['permission'] = str_replace(' ', '', str_replace('and', '|', $menu['permission']));
        $menu['link'] = str_replace(' ', '', str_replace('and', '|', $menu['link']));
        $page = deleteAllBetween('/{', '}', Route::getFacadeRoot()->current()->uri());

        $permission_now = \App\Models\Permission::where('link', request()->route()->getName())->first();

        if (isset($menu['id'])) {
            $permission_list = \App\Models\Permission::where('id', $menu['id'])->first();
        }
        $is_true = 0;

        if (isset($permission_now) && isset($permission_list)) {
            if ($permission_now->id == $permission_list->id || in_array($permission_now->id, $permission_list->all_children()->pluck('id')->toArray())) {
                $is_true = 1;
            }
        }
        ?>


        <!--begin:Menu item-->
        <div @if (isset($menu['submenu']) && count($menu['submenu']) > 0) data-kt-menu-trigger="click" @endif
            class="menu-item @if ($is_true) here show @endif menu-accordion">
            <!--begin:Menu link-->
            @if (!(isset($menu['submenu']) && count($menu['submenu']) > 0))
                <a class="menu-link @if ($is_true) active @endif" href="{{ $menu['page'] }}">
                    <span class="menu-icon">
                        {!! $menu['icon'] !!}
                    </span>
                    <span class="menu-title">{{ __('app.menu_title.' . $menu['title']) }}</span>
                </a>
            @else
                <span class="menu-link">
                    <span class="menu-icon">
                        {!! $menu['icon'] !!}
                    </span>

                    <span class="menu-title">{{ __('app.menu_title.' . $menu['title']) }}</span>
                    <span class="menu-arrow"></span>
                </span>
            @endif
            <!--end:Menu link-->
            @if (isset($menu['submenu']) && count($menu['submenu']) > 0)
                <!--begin:Menu sub-->
                <div class="menu-sub menu-sub-accordion">
                    @include(admin_vw() . '.partial.submenu', [
                        'menus' => $menu['submenu'],
                        'isSub' => true,
                    ])
                </div>
                <!--end:Menu sub-->
            @endif
        </div>
        <!--end:Menu item-->
    @endforeach
</div>
<!--end::Menu-->
