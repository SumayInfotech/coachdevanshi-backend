{{-- Role permission table. Each checkbox is placed by its name prefix (add_, edit_, view_, delete_); anything else goes under "Other". --}}
@php
    $columns = ['add' => __('roles.create'), 'edit' => __('roles.edit'), 'view' => __('roles.view'), 'delete' => __('roles.delete')];
    $columnOf = function ($permission) use ($columns) {
        $action = \Illuminate\Support\Str::before($permission->name, '_');

        return isset($columns[$action]) ? $action : 'other';
    };
    if ($permissions->flatten(1)->contains(fn ($permission) => $columnOf($permission) === 'other')) {
        $columns['other'] = __('roles.other');
    }

    // Rows are alphabetical, except that the money groups sit right under Client management.
    $permissions = $permissions->sortBy(fn ($items, $group) => match ($group) {
        'payment_management'     => 'client_management~1',
        'plan_amount_management' => 'client_management~2',
        default                  => $group,
    });
@endphp

{{-- position-static: the theme makes .form-check-input absolute, which draws the box over any text in the cell. --}}
<div class="table-responsive">
    <table class="table table-bordered align-middle">
        <thead>
            <tr>
                <th>{{ __('roles.permission_group') }}</th>
                <th class="text-center">{{ __('roles.allow_all') }}</th>
                @foreach($columns as $label)
                    <th class="text-center">{{ $label }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
        @foreach($permissions as $group => $groupPermissions)
            <tr>
                <td>{{ ucfirst(str_replace('_', ' ', $group)) }}</td>

                <!-- Group Select All -->
                <td class="text-center">
                    <input type="checkbox" class="form-check-input position-static m-0 group-select-all" data-group="{{ $group }}">
                </td>

                @foreach($columns as $column => $label)
                    <td class="text-center" data-column="{{ $column }}">
                        @foreach($groupPermissions->filter(fn ($permission) => $columnOf($permission) === $column) as $permission)
                            <label class="d-inline-flex align-items-center gap-2 mb-0" title="{{ $permission->display_name }}">
                                <input type="checkbox"
                                       name="permissions[]"
                                       value="{{ $permission->name }}"
                                       class="form-check-input position-static m-0 permission-checkbox"
                                       data-group="{{ $group }}"
                                       aria-label="{{ $permission->display_name }}"
                                       {{ in_array($permission->name, $selected) ? 'checked' : '' }}>
                                @if($column === 'other')
                                    <span class="small text-muted">{{ $permission->display_name }}</span>
                                @endif
                            </label>
                        @endforeach
                    </td>
                @endforeach
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
