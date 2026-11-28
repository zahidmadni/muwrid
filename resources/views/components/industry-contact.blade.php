@props(['industry', 'industryLabel', 'employeeRanges', 'branchRanges', 'selectedOperation' => null, 'operationLabel' => null])

<section class="mawrid-shell mawrid-section mawrid-industry-contact" id="lets-talk" aria-labelledby="lets-talk-heading" data-industry-contact>
    <div class="mawrid-industry-contact-intro">
        <h2 id="lets-talk-heading" tabindex="-1">{{ __("Let's Talk") }}</h2>
        <p class="mawrid-industry-contact-label">{{ $industryLabel }}</p>
        <p>{{ __('Experience new B2B eCommerce Experience and make your business purchases much more easier') }}</p>
    </div>
    <div class="mawrid-industry-contact-form">
        <x-flash/>
        <div class="mawrid-industry-context" data-industry-context @if(!$selectedOperation) hidden @endif>
            <x-icon name="building" size="19"/>
            <div>
                <span>{{ __('Operation') }}</span>
                <strong data-industry-context-label>{{ $selectedOperation ? __($operationLabel) : '' }}</strong>
            </div>
            <button type="button" data-industry-context-clear hidden>{{ __('Clear') }}</button>
        </div>
        <form class="mawrid-inquiry-form" method="POST" action="{{ route('industries.'.$industry.'.inquiry') }}" aria-labelledby="lets-talk-heading">
            @csrf
            <input type="hidden" name="industry" value="{{ $industry }}">
            <input type="hidden" name="operation" value="{{ $selectedOperation }}">
            <label><span>{{ __('Name') }} <b aria-hidden="true">*</b></span>
                <input name="name" value="{{ old('name') }}" autocomplete="name" maxlength="120" required>
            </label>
            <label><span>{{ __('Company Name') }} <b aria-hidden="true">*</b></span>
                <input name="company" value="{{ old('company') }}" autocomplete="organization" maxlength="160" required>
            </label>
            <label><span>{{ __('Number of employees') }} <b aria-hidden="true">*</b></span>
                <select name="employee_range" required>
                    <option value="">{{ __('Select') }}</option>
                    @foreach($employeeRanges as $range)
                        <option value="{{ $range }}" @selected(old('employee_range') === $range)>{{ $range }}</option>
                    @endforeach
                </select>
            </label>
            <label><span>{{ __('Number of branches') }} <b aria-hidden="true">*</b></span>
                <select name="branch_range" required>
                    <option value="">{{ __('Select') }}</option>
                    @foreach($branchRanges as $range)
                        <option value="{{ $range }}" @selected(old('branch_range') === $range)>{{ $range }}</option>
                    @endforeach
                </select>
            </label>
            <label><span>{{ __('Email') }} <b aria-hidden="true">*</b></span>
                <input name="email" type="email" dir="ltr" value="{{ old('email') }}" autocomplete="email" maxlength="255" required>
            </label>
            <label><span>{{ __('Mobile number') }} <b aria-hidden="true">*</b></span>
                <input name="phone" type="tel" dir="ltr" value="{{ old('phone') }}" autocomplete="tel" maxlength="40" required>
            </label>
            <button class="mawrid-button" type="submit">{{ __('Submit') }} <x-icon name="arrow" size="18"/></button>
        </form>
    </div>
</section>
<dialog class="mawrid-industry-contact-drawer" data-industry-drawer aria-labelledby="industry-drawer-heading">
    <div class="mawrid-industry-drawer-heading">
        <div>
            <h2 id="industry-drawer-heading" tabindex="-1">{{ __("Let's Talk") }}</h2>
            <p>{{ $industryLabel }}</p>
        </div>
        <button type="button" data-industry-drawer-close aria-label="{{ __('Close') }}">
            <x-icon name="close" size="20"/>
        </button>
    </div>
    <div data-industry-drawer-body></div>
</dialog>
