@php
    if ($selected->contains('admin.products')) {
        $selected = $selected->merge(\App\Services\PlatformAccess::PRODUCTS);
    }
@endphp
<div class="platform-roles-permissions" data-permission-picker>
    <div class="permission-picker-toolbar">
        <h2>{{ __('dashboard.permissions') }}</h2>
        <button type="button" class="permission-select-all" data-permission-select-all hidden
            data-select-label="{{ __('platform-access.select_all') }}"
            data-clear-label="{{ __('platform-access.clear_all') }}">{{ __('platform-access.select_all') }}</button>
    </div>
    <div class="permission-grid">
        @foreach($groups as $group => $permissions)
            @php
                $isCatalog = $group === 'Catalog';
                $groupTitle = $group === 'Subscriptions' ? __('dashboard.subscriptions') : __($group);
                $sections = $isCatalog ? collect($permissions)->groupBy(fn ($permission) => explode('.', $permission)[1]) : collect([$group => $permissions]);
            @endphp
            @foreach($sections as $resource => $items)
                <section class="permission-section" data-permission-group aria-label="{{ $isCatalog ? __('catalog.'.$resource) : $groupTitle }}">
                    <div class="permission-section-title">
                        <x-icon :name="$isCatalog ? 'box' : ($group === 'Subscriptions' ? 'card' : 'settings')" size="17"/>
                        <h3>{{ $isCatalog ? __('catalog.'.$resource) : $groupTitle }}</h3>
                    </div>
                    <div class="permission-section-body">
                        <button type="button" class="permission-select-all" data-permission-select-all hidden
                            data-select-label="{{ __('platform-access.select_all') }}"
                            data-clear-label="{{ __('platform-access.clear_all') }}">{{ __('platform-access.select_all') }}</button>
                        <div @class(['permission-choices', 'permission-choices-wide' => !$isCatalog])>
                            @foreach($items as $permission)
                                <label class="permission-choice">
                                    <input type="checkbox" name="permissions[]" value="{{ $permission }}"
                                        @if($isCatalog) aria-label="{{ __('catalog.permissions.'.$permission) }}" @endif
                                        @checked($selected->contains($permission))>
                                    <span>{{ $isCatalog ? __('platform-access.actions.'.\Illuminate\Support\Str::afterLast($permission, '.')) : __('platform-access.permissions.'.$permission) }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </section>
            @endforeach
        @endforeach
    </div>
</div>
