<section class="mawrid-shell mawrid-section mawrid-hospitality-workflow" aria-labelledby="{{ $industry }}-workflow-heading">
    <div class="mawrid-hospitality-workflow-copy">
        <h2 id="{{ $industry }}-workflow-heading">{{ __($workflowHeading) }}</h2>
        <p>{{ __('See the same purchase from three perspectives. The buyer prepares it, an approver reviews it, and the manager can track spending in the workspace.') }}</p>
        <x-industry-contact-link :industry="$industry" :operation="$workflowOperation" :operation-label="$operations[$workflowOperation]['label']" class="outline"/>
    </div>
    <div class="mawrid-hospitality-workflow-demo" data-buying-guides>
        @php
            $steps = [
                ['Buyer', 'bag', 'Draft', 'Buyer creates an order', 'The buyer selects supplies and records the delivery details.'],
                ['Approver', 'shield', 'Awaiting approval', 'Approver reviews the request', 'A team member with approval permission reviews the items and quantities.'],
                ['Manager', 'chart', 'Approved', 'Manager reviews spending', 'The workspace shows purchasing activity and category totals.'],
            ];
        @endphp
        <div class="mawrid-hospitality-workflow-heading">
            <span><x-icon name="file" size="20"/> {{ __('Example purchase request') }}</span>
            <strong>{{ __($workflowTitle) }}</strong>
        </div>
        <div class="mawrid-hospitality-workflow-tabs" data-guide-tabs aria-label="{{ __('Purchasing roles') }}" hidden>
            @foreach($steps as [$role, $icon])
                <button type="button" id="{{ $industry }}-role-{{ $loop->index }}" data-guide-tab aria-controls="{{ $industry }}-step-{{ $loop->index }}">
                    <x-icon :name="$icon" size="17"/> {{ __($role) }}
                </button>
            @endforeach
        </div>
        <ul class="mawrid-hospitality-workflow-items" aria-label="{{ __('Sample buying list') }}">
            @foreach($workflowItems as $item => $quantity)
                <li><span>{{ __($item) }}</span><span>{{ __('Qty') }} <bdi>{{ $quantity }}</bdi></span></li>
            @endforeach
        </ul>
        @foreach($steps as [$role, $icon, $status, $heading, $description])
            <div class="mawrid-hospitality-workflow-step" id="{{ $industry }}-step-{{ $loop->index }}" data-guide-panel>
                <span class="mawrid-hospitality-workflow-status">{{ __($status) }}</span>
                <h3>{{ __($heading) }}</h3>
                <p>{{ __($description) }}</p>
            </div>
        @endforeach
    </div>
</section>
