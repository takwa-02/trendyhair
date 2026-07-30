@extends(admin_layout_vw() . '.index')

@section('css')
    <link href="{{ assets_url() }}/plugins/global/plugins.bundle.css" rel="stylesheet">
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
                            </svg> {{ __('admin.Send New Notification') }}
                        </h3>
                    </div>
                </div>

                <div class="card-body">
                    <form method="POST" action="{{ url(admin_vw() . '/notifications/create') }}" id="form"
                        enctype="multipart/form-data">
                        @csrf

                        <div class="row">
                            <!-- Title Field -->
                            <div class="col-md-12 form-group mb-5">
                                <label for="title">{{ __('admin.Title') }}</label>
                                <input type="text" class="form-control" id="title" name="title" required
                                    placeholder="{{ __('admin.Title') }}...">
                            </div>

                            <!-- Message Field -->
                            <div class="col-md-12 form-group mb-5">
                                <label for="message">{{ __('admin.Message') }}</label>
                                <textarea type="text" class="form-control" id="message" name="message" required
                                    placeholder="{{ __('admin.Message') }}..." rows="5"></textarea>
                            </div>
                        </div>
                        <div>
                            <!-- Submit and Back Buttons -->
                            <div class="col-md-12 form-group">
                                <button type="submit" class="btn btn-primary">{{ __('admin.Send') }}</button>
                                <a href="{{ url()->previous() }}" class="btn btn-secondary">{{ __('admin.Back') }}</a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            <!--end::Card-->
        </div>
        <!--end::Container-->
    </div>
    <!--end::Entry-->
@endsection

@section('js')
    <script src="{{ assets_url() }}/js/notifications.js" type="text/javascript"></script>
    <script src="{{ assets_url() }}/js/pages/widgets.js"></script>
    <script src="{{ assets_url() }}/js/pages/custom/profile/profile.js"></script>
@endsection
