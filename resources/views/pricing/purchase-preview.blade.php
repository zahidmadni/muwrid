<section class="mawrid-purchase-preview" aria-labelledby="pricing-preview-heading">
    <div class="mawrid-purchase-preview-intro">
        <h2 id="pricing-preview-heading">{{ __('Follow a purchase through Mawrid') }}</h2>
        <p>{{ __('See what your buyer, approver, and finance team can do with the same order.') }}</p>
    </div>
    <div class="mawrid-purchase-example">
        <div class="mawrid-purchase-example-header">
            <div>
                <p>{{ __('Sample order') }}</p>
                <strong>{{ __('Warehouse packaging restock') }}</strong>
            </div>
            <x-icon name="box" size="24"/>
        </div>
        <div class="mawrid-purchase-steps">
            @foreach([
                ['bag', 'Buyer submits the order', 'Pending', 'The warehouse buyer adds cartons and packing tape to the cart, then submits the order with the delivery address.'],
                ['shield', 'Approver reviews the order', 'Approved', 'An approver checks the quantities and order total before approving the purchase.'],
                ['chart', 'Finance reviews spending', 'Spend overview', 'Finance can review order totals by month and see how much was ordered in each product category.'],
            ] as [$icon, $title, $status, $description])
                <details name="pricing-purchase-steps" @if($loop->first) open @endif>
                    <summary>
                        <span class="mawrid-purchase-step-icon"><x-icon :name="$icon" size="18"/></span>
                        <span>{{ __($title) }}</span>
                        <span class="mawrid-faq-toggle" aria-hidden="true"></span>
                    </summary>
                    <div class="mawrid-purchase-step-body">
                        <p>{{ __($description) }}</p>
                        <span class="mawrid-purchase-status">{{ __($status) }}</span>
                    </div>
                </details>
            @endforeach
        </div>
    </div>
</section>
