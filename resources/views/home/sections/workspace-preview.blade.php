<section class="mawrid-shell mawrid-section mawrid-workspace" aria-labelledby="workspace-heading">
    <div>
        <h2 id="workspace-heading">{{ __('Keep purchasing under control') }}</h2>
        <p>{{ __('Give buyers, approvers, and managers the access they need. Review orders and track spending in the same workspace.') }}</p>
        <div class="mawrid-actions">
            <a class="mawrid-button" href="{{ route('request-demo') }}">{{ __('Request a Demo') }}</a>
            <a class="mawrid-button outline" href="{{ route('features') }}">{{ __('Explore procurement features') }}</a>
        </div>
    </div>
    <div class="mawrid-workspace-example">
        <div class="mawrid-workspace-example-header">
            <span><x-icon name="file" size="20"/> {{ __('Example purchase request') }}</span>
            <span class="mawrid-example-status">{{ __('Pending approval') }}</span>
        </div>
        <ol>
            <li><x-icon name="bag" size="20"/><div><strong>{{ __('Buyer creates an order') }}</strong><p>{{ __('The buyer selects supplies and records the delivery details.') }}</p></div></li>
            <li><x-icon name="shield" size="20"/><div><strong>{{ __('Approver reviews the request') }}</strong><p>{{ __('A team member with approval permission reviews the items and quantities.') }}</p></div></li>
            <li><x-icon name="chart" size="20"/><div><strong>{{ __('Manager reviews spending') }}</strong><p>{{ __('The workspace shows purchasing activity and category totals.') }}</p></div></li>
        </ol>
    </div>
</section>
