<?php

namespace App\Models;

use App\Services\HomepageContent;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

/** The document for one successful payment. It keeps its own copy of the names, so later changes do not alter it. */
class Invoice extends Model
{
    private const SELLER = ['address_en', 'address_ar', 'phone', 'email', 'vat_number'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'vat' => 'integer', 'details' => 'array', 'issued_at' => 'datetime'];
    }

    public static function issue(PaymentTransaction $payment, ?CarbonInterface $start = null, ?CarbonInterface $end = null): self
    {
        return DB::transaction(fn () => static::where('payment_transaction_id', $payment->id)->first() ?? static::create([
            'sequence' => (int) static::lockForUpdate()->max('sequence') + 1,
            'payment_transaction_id' => $payment->id, 'company_id' => $payment->company_id,
            'amount' => $payment->amount, 'vat' => $payment->vat, 'issued_at' => $payment->paid_at ?? now(),
            'details' => [
                'purpose' => $payment->purpose, 'option' => $payment->option, 'reference' => $payment->reference,
                'plan_en' => $payment->purpose === 'wallet' ? null : PricingPlan::label($payment->plan, 'en'),
                'plan_ar' => $payment->purpose === 'wallet' ? null : PricingPlan::label($payment->plan, 'ar'),
                'discount' => $payment->discount ?? 0, 'discount_code' => $payment->discountCode?->code,
                'starts' => $start?->toIso8601String(), 'ends' => $end?->toIso8601String(),
                'company' => $payment->company?->name, 'name' => $payment->user?->name, 'email' => $payment->user?->email,
                'seller' => self::sellerSettings(),
            ],
        ]), 3);
    }

    private static function sellerSettings(): array
    {
        return array_intersect_key(app(HomepageContent::class)->get()['settings'] ?? [], array_flip(self::SELLER));
    }

    /** Details that were still empty on the day of the payment are filled from the current settings. */
    public function seller(): array
    {
        return array_filter($this->details['seller'] ?? []) + array_filter(self::sellerSettings());
    }

    public function payment()
    {
        return $this->belongsTo(PaymentTransaction::class, 'payment_transaction_id');
    }

    public function number(): string
    {
        return sprintf('INV-%06d', $this->sequence);
    }

    public function isRecharge(): bool
    {
        return $this->details['purpose'] === 'wallet';
    }

    public function title(): string
    {
        return $this->isRecharge() ? __('payments.wallet_recharged') : __('payments.wallet_paid', ['plan' => $this->details[app()->isLocale('ar') ? 'plan_ar' : 'plan_en']]);
    }

    /** Halalas before VAT and before the discount. */
    public function subtotal(): int
    {
        return $this->amount - $this->vat + $this->discount();
    }

    public function discount(): int
    {
        return $this->details['discount'] ?? 0;
    }

    public function period(): ?string
    {
        return $this->details['ends'] === null ? null
            : collect(['starts', 'ends'])->map(fn ($key) => Carbon::parse($this->details[$key])->setTimezone(config('app.timezone'))->translatedFormat('d M Y'))->join(' - ');
    }

    /** Opens in the browser as a PDF, in the current language. */
    public function document()
    {
        $folder = storage_path('framework/cache/mpdf');
        File::ensureDirectoryExists($folder);
        $pdf = new Mpdf([
            'mode' => 'utf-8', 'format' => 'A4', 'margin_top' => 18, 'margin_bottom' => 18, 'margin_left' => 18, 'margin_right' => 18,
            'tempDir' => $folder, 'default_font' => app()->isLocale('ar') ? 'xbriyaz' : 'freesans',
            // A name in the other language gets a font that has its letters.
            'autoScriptToLang' => true, 'autoLangToFont' => true,
        ]);
        $pdf->WriteHTML(view('dashboard.invoice', ['invoice' => $this, 'seller' => $this->seller()])->render());

        return response($pdf->Output('', Destination::STRING_RETURN), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$this->number().'.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
