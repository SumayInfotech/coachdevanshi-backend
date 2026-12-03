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
@endphp

<div class="table-responsive">
    <table class="table table-bordered">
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
                    <input type="checkbox" class="form-check-input group-select-all" data-group="{{ $group }}">
                </td>

                @foreach($columns as $column => $label)
                    <td class="text-center" data-column="{{ $column }}">
                        @foreach($groupPermissions->filter(fn ($permission) => $columnOf($permission) === $column) as $permission)
                            <input type="checkbox"
                                   name="permissions[]"
                                   value="{{ $permission->name }}"
                                   class="form-check-input permission-checkbox"
                                   data-group="{{ $group }}"
                                   title="{{ $permission->display_name }}"
                                   aria-label="{{ $permission->display_name }}"
                                   {{ in_array($permission->name, $selected) ? 'checked' : '' }}>
                            @if($column === 'other')
                                <div class="small text-muted">{{ $permission->display_name }}</div>
                            @endif
                        @endforeach
                    </td>
                @endforeach
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
