<div class="mawrid-shell lp-shell lp-support">
    <section class="lp-payment" aria-labelledby="preview-payment-heading">
        <h2 id="preview-payment-heading">{{ __('Payment methods') }}</h2>
        <p>{{ __('Available payment methods are shown at checkout.') }}</p>
        <ul role="list">
            @foreach(['visa' => 'Visa', 'mastercard' => 'Mastercard', 'mada' => 'mada', 'apple-pay' => 'Apple Pay', 'tabby' => 'Tabby', 'tamara' => 'Tamara'] as $file => $brand)
                <li><img src="{{ asset('images/payments/'.$file.'.png') }}" lang="en" alt="{{ $brand }}" width="288" height="162" loading="lazy" decoding="async"></li>
            @endforeach
        </ul>
    </section>
    <section class="lp-questions" aria-labelledby="preview-faq">
        <h2 id="preview-faq">{{ __('Frequently asked questions') }}</h2>
        <div class="mawrid-help-answers">
            @foreach([
                'What happens when my trial ends?' => 'Your workspace data is preserved. Choose a paid plan to restore procurement access.',
                'How do I manage billing or cancel?' => 'Open Subscription from your workspace to manage your plan. Use the billing portal to update payment details, view invoices, or cancel.',
                'How is the yearly estimate calculated?' => 'Yearly estimate based on 12 monthly payments. Subscriptions are currently billed monthly.',
            ] as $question => $answer)
                <details>
                    <summary>{{ __($question) }} <span class="mawrid-faq-toggle" aria-hidden="true"></span></summary>
                    <p>{{ __($answer) }}</p>
                </details>
            @endforeach
        </div>
        <a class="lp-help-link" href="{{ route('help') }}">{{ __('Help & Support') }}</a>
    </section>
</div>
