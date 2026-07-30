@forelse ($permissions as $permission)
    <div class="permission-item mb-2">
        <label
            class="form-check form-check-custom form-check-solid
                      @if ($permission->parent_id == 0) fw-bold d-block mb-2 @endif">
            <input class="form-check-input h-20px w-20px me-2" type="checkbox" name="permission[]"
                value="{{ $permission->name }}" @if (!empty($role) && in_array($permission->name, $rolePermissions)) checked @endif>

            <span class="form-check-label">
                {{ ucfirst($permission->name) }}
            </span>
        </label>

        {{-- Children --}}
        @if ($permission->childs()->exists())
            <div class="permission-children ms-5 ps-3 border-start">
                @include('admin.roles.recursive', ['permissions' => $permission->childs])
            </div>
        @endif
    </div>
@empty
    <p class="text-muted fst-italic">No permissions found.</p>
@endforelse
