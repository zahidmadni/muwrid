<section class="mawrid-shell mawrid-section mawrid-workspace" aria-labelledby="workspace-heading">
    <div>
        <h2 id="workspace-heading">{{ __('site.keep_purchasing_under_control') }}</h2>
        <p>{{ __('site.give_buyers_approvers_and_managers_the_access_they_need_review_orders_and_track_spending_in_the_same_workspace') }}</p>
        <div class="mawrid-actions">
            <a class="mawrid-button" href="{{ route('request-demo') }}">{{ __('site.request_a_demo') }}</a>
            <a class="mawrid-button outline" href="{{ route('features') }}">{{ __('site.explore_procurement_features') }}</a>
        </div>
    </div>
    <div class="mawrid-workspace-example">
        <div class="mawrid-workspace-example-header">
            <span><x-icon name="file" size="20"/> {{ __('site.example_purchase_request') }}</span>
            <span class="mawrid-example-status">{{ __('site.pending_approval') }}</span>
        </div>
        <ol>
            <li><x-icon name="bag" size="20"/><div><strong>{{ __('site.buyer_creates_an_order') }}</strong><p>{{ __('site.the_buyer_selects_supplies_and_records_the_delivery_details') }}</p></div></li>
            <li><x-icon name="shield" size="20"/><div><strong>{{ __('site.approver_reviews_the_request') }}</strong><p>{{ __('site.a_team_member_with_approval_permission_reviews_the_items_and_quantities') }}</p></div></li>
            <li><x-icon name="chart" size="20"/><div><strong>{{ __('site.manager_reviews_spending') }}</strong><p>{{ __('site.the_workspace_shows_purchasing_activity_and_category_totals') }}</p></div></li>
        </ol>
    </div>
</section>
