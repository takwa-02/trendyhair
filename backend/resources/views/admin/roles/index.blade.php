@extends(admin_layout_vw() . '.index')
@section('css')
@endsection
@section('content')
    <!--begin::Entry-->
    <div class="app-content flex-column-fluid">
        <!--begin::Container-->
        <div id="kt_app_content_container" class="app-container container-xxl">
            <!--begin::Card-->
            <div class="card mb-5 mb-xl-8">

                <div class="card-header border-0 pt-5">
                    <h3 class="card-title align-items-start flex-column">
                        <span class="card-label fw-bold fs-3 mb-1"><span class="{{ $icon ?? '' }}  m-1"></span>
                            {{ $title }}</span>
                    </h3>
                    <div class="card-toolbar">
                        <!--begin::Button-->
                        <a href="{{ route('admin.roles.create') }}"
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
                <div class="card-body border-top">
                    <!--begin::Search Form-->
                    <form method="POST" action="#">
                        <div class="mb-7 the_form">
                            <div class="row align-items-center">
                                <div class="col-md-12">
                                    <div class="col-md my-3 my-md-0">
                                        <div class="input-icon">
                                            <input type="text" class="form-control form-control-solid"
                                                placeholder="{{ __('admin.Name') }}" id="name" name="name" />
                                            <span><i class="flaticon2-search-1 text-muted"></i></span>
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

                        <table class="table table-striped border rounded gy-5 gs-7" id="role_tbl">
                            <thead>
                                <tr class="fw-bold fs-6 text-gray-800 px-7">
                                    <th title="Field #1">#</th>
                                    <th title="Field #2">{{ __('admin.Name') }}</th>
                                    <th title="Field #4">{{ __('admin.Action') }}</th>
                                </tr>
                            </thead>
                        </table>
                    </div>


                    <!--end: Datatable-->
                </div>
            </div>
            <!--end::Card-->
        </div>
        <!--end::Container-->
    </div>
    <!--end::Entry-->
@stop
@section('js')
    <script src="{{ assets_url() }}/js/roles.js" type="text/javascript"></script>
@stop
