@extends(admin_layout_vw() . '.index')
@section('css')
@endsection
@section('content')
    <!--begin::Entry-->
    <div class="app-content flex-column-fluid">
        <!--begin::Container-->
        <div id="kt_app_content_container" class="app-container container-xxl">
            <div class="card mb-5 mb-xl-8">
                <!--begin::Card-->
                <div class="card-header border-0 pt-5">
                    <h3 class="card-title align-items-start flex-column">
                        <span class="card-label fw-bold fs-3 mb-1"> <svg xmlns="http://www.w3.org/2000/svg"
                                xmlns:xlink="http://www.w3.org/1999/xlink" width="24px" height="24px" viewBox="0 0 24 24"
                                version="1.1">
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
                            </svg> {{ $title }}</span>
                    </h3>
                    <div class="card-toolbar">
                        <!--begin::Button-->
                        <a href="{{ url(admin_admin_url() . '/create') }}"
                            class="btn btn-color-primary btn-light-primary add-new-mdl">
                            <span class="svg-icon svg-icon-md">
                                <!--begin::Svg Icon | path:assets/media/svg/icons/Design/Flatten.svg-->
                                <svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"
                                    width="24px" height="24px" viewBox="0 0 24 24" version="1.1">
                                    <g stroke="none" stroke-width="1" fill="none" fill-rule="evenodd">
                                        <rect x="0" y="0" width="24" height="24" />
                                        <circle fill="#000000" cx="9" cy="15" r="6" />
                                        <path
                                            d="M8.8012943,7.00241953 C9.83837775,5.20768121 11.7781543,4 14,4 C17.3137085,4 20,6.6862915 20,10 C20,12.2218457 18.7923188,14.1616223 16.9975805,15.1987057 C16.9991904,15.1326658 17,15.0664274 17,15 C17,10.581722 13.418278,7 9,7 C8.93357256,7 8.86733422,7.00080962 8.8012943,7.00241953 Z"
                                            fill="#000000" opacity="0.3" />
                                    </g>
                                </svg>
                                <!--end::Svg Icon-->
                            </span>{{ __('admin.Add New') }}</a>

                        <!--end::Button-->
                    </div>
                </div>
                <div class="card-body pt-3">
                    <!--begin::Search Form-->
                    <form method="POST" class="form" action="#">
                        @csrf

                        <div class="mb-7 the_form">
                            <div class="row align-items-center">
                                <div class="col-md-12 mb-4">
                                    <div class="row align-items-center">
                                        <div class="col-md my-3 my-md-0">
                                            <div class="input-icon">
                                                <input type="text" class="form-control form-control-solid"
                                                    placeholder="{{ __('admin.Name') }}" id="name" name="name" />
                                                <span><i class="flaticon2-search-1 text-muted"></i></span>
                                            </div>
                                        </div>
                                        <div class="col-md my-3 my-md-0">
                                            <div class="input-icon">
                                                <input type="text" class="form-control form-control-solid"
                                                    placeholder="{{ __('admin.Email') }}" id="email" name="email" />
                                                <span><i class="flaticon2-search-1 text-muted"></i></span>
                                            </div>
                                        </div>
                                        <div class="col-md my-3 my-md-0">
                                            <div class="input-group">
                                                <select data-control="select2" data-placeholder="{{ __('admin.Account Status') }}..." class="form-select2 form-select form-select-solid" name="is_active" id="is_active">
                                                    <option value=""></option>
                                                    <option value="active">{{ __('admin.Active') }}</option>
                                                    <option value="inactive">{{ __('admin.Inactive') }}</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row align-items-center mt-4">
                                        <div class="col-md-12 text-center my-md-0 mt-4">
                                            <a href="#"
                                                class="btn btn-light-primary px-6 font-weight-bold filter-submit">{{ __('admin.Search') }}</a>
                                            <a href="#"
                                                class="btn btn-light-danger px-6 font-weight-bold filter-cancel">{{ __('admin.Empty Fields') }}</a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                    <!--end::Search Form-->
                    <!--end: Search Form-->
                    <!--begin: Datatable-->
                    <div class="portlet-body">
                        <table class="table table-striped border rounded gy-5 gs-7" id="admin_tbl">
                            <thead>
                                <tr class="fw-bold fs-6 text-gray-800 px-7">
                                    <th title="Field #1">#</th>
                                    <th title="Field #2">{{ __('admin.Photo') }}</th>
                                    <th title="Field #2">{{ __('admin.Name') }}</th>
                                    <th title="Field #3">{{ __('admin.Email') }}</th>
                                    <th title="Field #4">{{ __('admin.Is active') }}</th>
                                    <th title="Field #5">{{ __('admin.Action') }}</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                    <!--end: Datatable-->
                </div>
                <!--end::Card-->
            </div>
        </div>
        <!--end::Container-->
    </div>
    <!--end::Entry-->
@stop
@section('js')
    <script src="{{ assets_url('admin') }}/js/admins.js" type="text/javascript"></script>
@endsection
