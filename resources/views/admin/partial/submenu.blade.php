@foreach ($menus as $menu)
    <?php
    $menu['permission'] = str_replace(' ', '', str_replace('and', '|', $menu['permission']));
    $menu['link'] = str_replace(' ', '', str_replace('and', '|', $menu['link']));

    $permission_now = \App\Models\Permission::where('link', request()->route()->getName())->first();
    $permission_list = isset($menu['id']) ? \App\Models\Permission::find($menu['id']) : null;

    $is_true = 0;

    if ($permission_now && $permission_list) {
        if ($permission_now->id == $permission_list->id || in_array($permission_now->id, $permission_list->all_children()->pluck('id')->toArray())) {
            $is_true = 1;
        }
    }
    ?>

    <div class="menu-item {{ isset($menu['submenu']) ? 'menu-accordion' : '' }} {{ $is_true ? 'here show' : '' }}"
        @if (isset($menu['submenu'])) data-kt-menu-trigger="click" @endif>

        <!--begin:Menu link-->
        <span class="menu-link">
            <span class="menu-bullet">
                <span class="bullet bullet-dot"></span>
            </span>

            @if (empty($menu['submenu']))
                <a class="menu-title" href="{{ $menu['page'] }}">{{ __('app.menu_title.' . $menu['title']) }}</a>
            @else
                <span class="menu-title">{{ __('app.menu_title.' . $menu['title']) }}</span>
                <span class="menu-arrow"></span>
            @endif
        </span>
        <!--end:Menu link-->

        @if (!empty($menu['submenu']))
            <!--begin:Menu sub-->
            <div class="menu-sub menu-sub-accordion menu-active-bg">
                @include(admin_vw() . '.partial.submenu', [
                    'menus' => $menu['submenu'],
                    'isSub' => true,
                ])
            </div>
            <!--end:Menu sub-->
        @endif

    </div>
@endforeach
