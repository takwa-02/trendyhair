@extends(admin_layout_vw() . '.index')
@section('css')
@endsection
@section('content')
    <!--begin::Entry-->
    <div class="app-content flex-column-fluid">
        <!--begin::Container-->
        <div id="kt_app_content_container" class="app-container container-xxl">
            <div class="row">
                <div class="col-md-12">
                    <!--begin::Card-->
                    <div class="card mb-5 mb-xl-8">
                        <div class="card-header border-0 pt-5">
                            <h3 class="card-title align-items-start flex-column">
                                <span class="card-label fw-bold fs-3 mb-1"><span
                                        class="{{ $icon ?? '' }}  m-1"></span>{{ $title }}</span>
                            </h3>
                        </div>
                        @if (!isset($role))
                            <form method="POST" action="{{ route('admin.roles.store') }}" class="form-horizontal form"
                                enctype="multipart/form-data" id="formAdd">
                            @else
                                <form method="POST" action="{{ route('admin.roles.update', $role->id) }}"
                                    class="form-horizontal form" enctype="multipart/form-data" id="formEdit">
                                    @method('PUT')
                        @endif

                        @csrf
                        <div class="card-body pt-10">
                            <div class="row mb-5">
                                <div class="col-md-12 fv-row">
                                    <label class="required fs-5 fw-semibold mb-2"
                                        for="name">{{ __('admin.Name') }}</label>
                                    <input type="text" class="form-control form-control-solid" id="name"
                                        name="name" placeholder="{{ __('admin.Name') }}"
                                        value="{{ old('name') ?? ($role->name ?? '') }}">
                                </div>
                            </div>
                            <br>

                            <div class="d-flex">
                                <label class="form-check form-check-custom form-check-solid me-10">
                                    <input class="form-check-input h-20px w-20px" type="checkbox" id="#checkAll"
                                        onClick="toggle(this)">
                                    <span class="form-check-label fw-semibold">{{ __('admin.Select All') }}</span>
                                </label>
                            </div>
                            <br>

                            <div class="permission-tree">
                                @forelse ($permissions as $permission)
                                    <div class="permission-item mb-2">
                                        {{-- Parent / Child Permission --}}
                                        <label
                                            class="form-check form-check-custom form-check-solid
                                                    @if ($permission->parent_id == 0) fw-bold d-block mb-2 @endif">
                                            <input class="form-check-input h-20px w-20px me-2" type="checkbox"
                                                name="permission[]" value="{{ $permission->name }}"
                                                @if (!empty($role) && in_array($permission->name, $rolePermissions)) checked @endif>

                                            <span class="form-check-label">
                                                {{ ucfirst($permission->name) }}
                                            </span>
                                        </label>

                                        {{-- Children --}}
                                        @if ($permission->childs()->exists())
                                            <div class="permission-children ms-5 ps-3 border-start">
                                                @include('admin.roles.recursive', [
                                                    'permissions' => $permission->childs,
                                                ])
                                            </div>
                                        @endif
                                    </div>
                                @empty
                                    <p class="text-muted fst-italic">No permissions found.</p>
                                @endforelse
                            </div>

                            <br>

                            <div class="card-footer d-flex justify-content-end">
                                <button type="submit" class="btn btn-primary mr-2">{{ __('admin.Submit') }}</button>
                                <a type="reset" class="btn btn-secondary"
                                    href="{{ url()->previous() }}">{{ __('admin.Cancel') }}</a>
                            </div>
                        </div>

                        </form>
                    </div>
                </div>
            </div>
            <!--end::Container-->
        </div>
        <!--end::Entry-->
    </div>
@endsection
@section('js')
    <script src="{{ assets_url() }}/js/roles.js" type="text/javascript"></script>
    <script>
        $(function() {
            $(":checkbox").click(function() {
                $(this).parent().next().find(":checkbox").prop("checked", $(this).prop("checked"));
                $(this).parents(".the_parent").each(function() {
                    $(this).prev().children(":checkbox").prop("checked", $(this).find(":checked")
                        .length > 0);
                });

            });
        });

        function toggle(source) {
            checkboxes = $(":checkbox");
            for (var i = 0, n = checkboxes.length; i < n; i++) {
                checkboxes[i].checked = source.checked;
            }
        }
    </script>
@stop
