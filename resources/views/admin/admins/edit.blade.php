@extends(admin_layout_vw() . '.index')
@section('css')
@endsection
@section('content')
    <!--begin::Entry-->
    <div class="d-flex flex-column-fluid">
        <!--begin::Container-->
        <div class="container">
            <!--begin::Card-->
            <div class="card card-custom">
                <div class="card-header flex-wrap border-0 pt-6 pb-0">
                    <div class="card-title">
                        <h3 class="card-label">

                            <svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="24px"
                                height="24px" viewBox="0 0 24 24" version="1.1">
                                <g stroke="none" stroke-width="1" fill="none" fill-rule="evenodd">
                                    <rect x="0" y="0" width="24" height="24" />
                                    <path
                                        d="M4,4 L11.6314229,2.5691082 C11.8750185,2.52343403 12.1249815,2.52343403 12.3685771,2.5691082 L20,4 L20,13.2830094 C20,16.2173861 18.4883464,18.9447835 16,20.5 L12.5299989,22.6687507 C12.2057287,22.8714196 11.7942713,22.8714196 11.4700011,22.6687507 L8,20.5 C5.51165358,18.9447835 4,16.2173861 4,13.2830094 L4,4 Z"
                                        fill="#000000" opacity="0.3" />
                                    <path
                                        d="M12,11 C10.8954305,11 10,10.1045695 10,9 C10,7.8954305 10.8954305,7 12,7 C13.1045695,7 14,7.8954305 14,9 C14,10.1045695 13.1045695,11 12,11 Z"
                                        fill="#000000" opacity="0.3" />
                                    <path
                                        d="M7.00036205,16.4995035 C7.21569918,13.5165724 9.36772908,12 11.9907452,12 C14.6506758,12 16.8360465,13.4332455 16.9988413,16.5 C17.0053266,16.6221713 16.9988413,17 16.5815,17 C14.5228466,17 11.463736,17 7.4041679,17 C7.26484009,17 6.98863236,16.6619875 7.00036205,16.4995035 Z"
                                        fill="#000000" opacity="0.3" />
                                </g>
                            </svg> {{ $title }}
                        </h3>
                    </div>

                </div>
                <div class="card-body border-top">
                    <form method="POST" action="{{ url(admin_vw() . '/admins/' . $admin->id . '/edit') }}" id="formAdd">
                        @csrf
                        @method('PUT')
                        <div class="fv-row mb-10">
                            <!--begin::Label-->
                            <label class="d-block fw-semibold fs-6 mb-5">
                                <span class="required">{{ __('admin.Logo') }}</span>
                                <span class="ms-1" data-bs-toggle="tooltip"
                                    title="E.g. Select a logo to represent the company that's running the campaign.">
                                    <i class="ki-duotone ki-information-5 text-gray-500 fs-6">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                        <span class="path3"></span>
                                    </i>
                                </span>
                            </label>
                            <!--end::Label-->
                            <!--begin::Image input placeholder-->
                            <style>
                                .image-input-placeholder {
                                    background-image: url('{{ $admin->photo ?? asset("assets/media/svg/files/blank-image.svg") }}');
                                }

                                [data-bs-theme="dark"] .image-input-placeholder {
                                    background-image: url('{{ $admin->photo ?? asset("assets/media/svg/files/blank-image-dark.svg") }}');
                                }
                            </style>
                            <!--end::Image input placeholder-->
                            <!--begin::Image input-->
                            <div class="image-input image-input-empty image-input-outline image-input-placeholder"
                                data-kt-image-input="true">
                                <!--begin::Preview existing avatar-->
                                <div class="image-input-wrapper w-125px h-125px"></div>
                                <!--end::Preview existing avatar-->
                                <!--begin::Label-->
                                <label class="btn btn-icon btn-circle btn-active-color-primary w-25px h-25px bg-body shadow"
                                    data-kt-image-input-action="change" data-bs-toggle="tooltip" title="Change avatar">
                                    <i class="ki-duotone ki-pencil fs-7">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                    <!--begin::Inputs-->
                                    <input type="file" name="logo" accept=".png, .jpg, .jpeg" />
                                    <input type="hidden" name="logo_remove" />
                                    <!--end::Inputs-->
                                </label>
                                <!--end::Label-->
                                <!--begin::Cancel-->
                                <span class="btn btn-icon btn-circle btn-active-color-primary w-25px h-25px bg-body shadow"
                                    data-kt-image-input-action="cancel" data-bs-toggle="tooltip" title="Cancel avatar">
                                    <i class="ki-duotone ki-cross fs-2">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                </span>
                                <!--end::Cancel-->
                                <!--begin::Remove-->
                                <span class="btn btn-icon btn-circle btn-active-color-primary w-25px h-25px bg-body shadow"
                                    data-kt-image-input-action="remove" data-bs-toggle="tooltip" title="Remove avatar">
                                    <i class="ki-duotone ki-cross fs-2">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                </span>
                                <!--end::Remove-->
                            </div>
                            <!--end::Image input-->
                            <!--begin::Hint-->
                            <div class="form-text">Allowed file types: png, jpg, jpeg.</div>
                            <!--end::Hint-->
                        </div>

                        <div class="row mb-5">
                            <div class="col-md-12 fv-row">
                                <label class="required fs-5 fw-semibold mb-2" for="name">{{ __('admin.Name') }}</label>
                                <input type="text" class="form-control form-control-solid" id="name" name="name"
                                    placeholder="{{ __('admin.Name') }}" value="{{ $admin->name ?? '' }}">
                            </div>
                        </div>

                        <div class="row mb-5">
                            <div class="col-md-12 fv-row">
                                <label class="required fs-5 fw-semibold mb-2" for="email">{{ __('admin.Email') }}</label>
                                <input type="email" class="form-control form-control-solid" id="email" name="email"
                                    placeholder="{{ __('admin.Email') }}" value="{{ $admin->email ?? '' }}">
                            </div>
                        </div>

                        <div class="row mb-5">
                            <div class="col-md-12 fv-row">
                                <label class="required fs-5 fw-semibold mb-2"
                                    for="password">{{ __('admin.Password') }}</label>
                                <input type="password" class="form-control form-control-solid" id="password"
                                    name="password" placeholder="{{ __('admin.Password') }}">
                            </div>
                        </div>

                        <div class="row mb-5">
                            <div class="col-md-12 fv-row">
                                <label class="required fs-5 fw-semibold mb-2"
                                    for="password_confirmation">{{ __('admin.Confirm Password') }}</label>
                                <input type="password" class="form-control form-control-solid" id="password_confirmation"
                                    name="password_confirmation" placeholder="{{ __('admin.Password') }}">
                            </div>
                        </div>

                        @if (authAdmin()->hasRole('Super Administrator'))
                            <div class="row mb-5">
                                <label class="required form-label fw-semibold" for="role">{{ __('admin.Role') }}</label>
                                <div>
                                    <select class="form-select form-select-solid" multiple="multiple" data-kt-select2="true"
                                        data-close-on-select="false" data-placeholder="{{ __('admin.Select a role') }}..."
                                        data-allow-clear="true" name="role">
                                        <option value=""></option>
                                        @foreach ($roles as $role)
                                            <option value="{{ $role->name }}"
                                            @if (in_array($role->id, $adminRoles)) selected @endif>
                                            {{ $role->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        @endif


                        <button type="submit" class="btn btn-primary">{{ __('admin.Save') }}</button>
                        <button type="button" class="btn btn-secondary"
                            data-dismiss="modal">{{ __('admin.Close') }}</button>
                    </form>
                </div>

            </div>
            <!--end::Card-->
        </div>
        <!--end::Container-->
    </div>
    <!--end::Entry-->
@stop
@section('js')
    <script src="{{ assets_url('admin') }}/js/admins.js" type="text/javascript"></script>
    <script src="{{ assets_url() }}/js/pages/widgets.js"></script>
    <script src="{{ assets_url() }}/js/pages/custom/profile/profile.js"></script>
    <script>
        const closeButton = document.querySelector('.btn-secondary[data-dismiss="modal"]');

        closeButton.addEventListener('click', () => {
            window.location.href = '/admin/admins';
        });
    </script>
@endsection
