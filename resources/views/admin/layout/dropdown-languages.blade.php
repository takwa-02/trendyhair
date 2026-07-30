<?php $result = array_intersect_key(\Mcamara\LaravelLocalization\Facades\LaravelLocalization::getSupportedLocales(), getLanguages(null, 1));
    $currentLanguage = config('app.locale');
?>

<div class="menu-item px-5" data-kt-menu-trigger="{default: 'click', lg: 'hover'}" data-kt-menu-placement="left-start"
    data-kt-menu-offset="-15px, 0">
    <a href="#" class="menu-link px-5">
        <span class="menu-title position-relative">{{ __("admin.Language") }}
            <span class="fs-8 rounded bg-light px-3 py-2 position-absolute translate-middle-y top-50 end-0">{{ __('app.' . $currentLanguage) }}
                <img class="w-15px h-15px rounded-1 ms-2" src="@if ($currentLanguage == 'en') {{ asset('assets/media/flags/united-states.svg') }} @endif
                        @if ($currentLanguage == 'ar') {{ asset('assets/media/flags/saudi-arabia.svg') }} @endif"
                    alt="" /></span></span>
    </a>
    <!--begin::Menu sub-->
    <div class="menu-sub menu-sub-dropdown w-175px py-4">
        @foreach ($result as $localeCode => $properties)
            <!--begin::Menu item-->
            <div class="menu-item px-3">
                <a href="{{ LaravelLocalization::getLocalizedURL($localeCode, null, [], true) }}" class="menu-link d-flex px-5">
                    <span class="symbol symbol-20px me-4">
                        <img class="rounded-1" src="@if ($localeCode == 'en') {{ asset('assets/media/flags/united-states.svg') }} @endif
                        @if ($localeCode == 'ar') {{ asset('assets/media/flags/saudi-arabia.svg') }} @endif" alt="" />
                    </span>{{ __('app.' . $localeCode) }}</a>
            </div>
            <!--end::Menu item-->
        @endforeach
    </div>
    <!--end::Menu sub-->
</div>
