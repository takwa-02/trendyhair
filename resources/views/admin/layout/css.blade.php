<link rel="canonical" href="https://keenthemes.com/metronic" />
<!--begin::Fonts-->
<link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Poppins:300,400,500,600,700" />
<!--end::Fonts-->


@if (config('app.locale') == 'ar')
    <!--begin::Vendor Stylesheets(used for this page only)-->
    <link href="{{ assets_url() }}/plugins/custom/fullcalendar/fullcalendar.bundle.css" rel="stylesheet"
        type="text/css" />
    <link href="{{ assets_url() }}/plugins/custom/datatables/datatables.rtl.bundle.css" rel="stylesheet"
        type="text/css" />
    <!--end::Vendor Stylesheets-->

    <!--begin::Page Vendor Stylesheets(used by this page)-->
    <link href="{{ assets_url() }}/plugins/custom/prismjs/prismjs.bundle.rtl.css" rel="stylesheet" type="text/css" />
    <!--end::Page Vendor Stylesheets-->

    <!--begin::Global Stylesheets Bundle(used by all pages)-->
    <link href="{{ assets_url() }}/plugins/global/plugins.bundle.rtl.css" rel="stylesheet" type="text/css" />
    <link href="{{ assets_url() }}/css/style.bundle.rtl.css" rel="stylesheet" type="text/css" />
    <!--end::Global Stylesheets Bundle-->
@else
    <!--begin::Vendor Stylesheets(used for this page only)-->
    <link href="{{ assets_url() }}/plugins/custom/fullcalendar/fullcalendar.bundle.css" rel="stylesheet"
        type="text/css" />
    <link href="{{ assets_url() }}/plugins/custom/datatables/datatables.bundle.css" rel="stylesheet" type="text/css" />
    <!--end::Vendor Stylesheets-->

    <!--begin::Global Stylesheets Bundle(used by all pages)-->
    <link href="{{ assets_url() }}/plugins/global/plugins.bundle.css" rel="stylesheet" type="text/css" />
    <link href="{{ assets_url() }}/plugins/custom/prismjs/prismjs.bundle.css" rel="stylesheet" type="text/css" />
    <link href="{{ assets_url() }}/css/style.bundle.css" rel="stylesheet" type="text/css" />
    <!--end::Global Stylesheets Bundle-->
@endif
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/timepicker/1.3.5/jquery.timepicker.min.css">
{{-- <link href="https://cdnjs.cloudflare.com/ajax/libs/bootbox.js/6.0.0/bootbox.min.css" rel="stylesheet"> --}}
<link href="{{ assets_url() }}/css/main.css?v=0.0001" rel="stylesheet" type="text/css" />
<!--end::Layout Themes-->
<link rel="shortcut icon" href="{{ assets_url() }}/media/logos/logo-small.png" />
<style>
    .brand .brand-logo {
        width: 100px;
    }
</style>

@yield('css')
