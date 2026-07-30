<!--begin::Javascript-->
<script>var hostUrl = "assets/";</script>
<!--begin::Global Javascript Bundle(mandatory for all pages)-->
<!--begin::Global Javascript Bundle(mandatory for all pages)-->
<script src="{{ assets_url() }}/plugins/global/plugins.bundle.js"></script>
<script src="{{ assets_url() }}/js/scripts.bundle.js"></script>
<script src="{{ assets_url() }}/plugins/custom/datatables/datatables.bundle.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-switch/3.3.4/js/bootstrap-switch.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/timepicker/1.3.5/jquery.timepicker.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootbox.js/6.0.0/bootbox.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.6/dist/umd/popper.min.js"></script>
<!--end::Global Javascript Bundle-->
<!--begin::Vendors Javascript(used for this page only)-->
<script src="{{ assets_url() }}/plugins/custom/fullcalendar/fullcalendar.bundle.js"></script>
<script src="https://cdn.amcharts.com/lib/5/index.js"></script>
<script src="https://cdn.amcharts.com/lib/5/xy.js"></script>
<script src="https://cdn.amcharts.com/lib/5/percent.js"></script>
<script src="https://cdn.amcharts.com/lib/5/radar.js"></script>
<script src="https://cdn.amcharts.com/lib/5/themes/Animated.js"></script>
<script src="https://cdn.amcharts.com/lib/5/map.js"></script>
<script src="https://cdn.amcharts.com/lib/5/geodata/worldLow.js"></script>
<script src="https://cdn.amcharts.com/lib/5/geodata/continentsLow.js"></script>
<script src="https://cdn.amcharts.com/lib/5/geodata/usaLow.js"></script>
<script src="https://cdn.amcharts.com/lib/5/geodata/worldTimeZonesLow.js"></script>
<script src="https://cdn.amcharts.com/lib/5/geodata/worldTimeZoneAreasLow.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<!--end::Vendors Javascript-->
<!--begin::Custom Javascript(used for this page only)-->
<script src="{{ assets_url() }}/js/widgets.bundle.js"></script>
<script src="{{ assets_url() }}/js/custom/widgets.js"></script>
<script src="{{ assets_url() }}/js/custom/apps/chat/chat.js"></script>
<script src="{{ assets_url() }}/js/custom/utilities/modals/upgrade-plan.js"></script>
<script src="{{ assets_url() }}/js/custom/utilities/modals/create-app.js"></script>
<script src="{{ assets_url() }}/js/custom/utilities/modals/new-target.js"></script>
<script src="{{ assets_url() }}/js/custom/utilities/modals/users-search.js"></script>
<!--end::Custom Javascript-->
<script src="{{ assets_url() }}/js/main.js" type="text/javascript"></script>

<script type="text/javascript" src="{{ assets_url() }}/app-js/app.js"></script>
<script>
    var currentLang = localStorage.getItem("lang") || "en"; // Default to EN

    var baseURL = '{{ url(admin_vw()) }}'
    var baseAssets = '{{ url('assets') }}'
    var csrf_token = $('meta[name="csrf-token"]').attr('content')
    $(window).keydown(function (event) {
        if (event.keyCode == 13) {
            event.preventDefault()
            return false
        }
    })
</script>

@yield('js')
