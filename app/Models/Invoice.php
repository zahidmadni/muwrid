<?php

namespace App\Models;

use App\Services\HomepageContent;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\URL;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

/** The document for one successful payment. It keeps its own copy of the names, so later changes do not alter it. */
class Invoice extends Model
{
    public const SHARE_DAYS = 30;

    private const SELLER = ['legal_name_en', 'legal_name_ar', 'cr_number', 'address_en', 'address_ar', 'phone', 'email', 'vat_number'];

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

    /** Details that were empty, or a VAT number that was not a real one, on the day of the payment come from the current settings. */
    public function seller(): array
    {
        $saved = array_filter($this->details['seller'] ?? []);
        if (! self::isVatNumber($saved['vat_number'] ?? null)) {
            unset($saved['vat_number']);
        }

        return $saved + array_filter(self::sellerSettings());
    }

    /** Saudi VAT numbers have 15 digits and start and end with 3. */
    private static function isVatNumber(?string $number): bool
    {
        return (bool) preg_match('/^3\d{13}3$/', $number ?? '');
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

    /**
     * What ZATCA's phase 1 QR code holds: seller, VAT number, time, total and VAT, each as tag, length and value.
     * Null until the registered name and a real 15-digit VAT number are saved, so no wrong code is printed.
     */
    public function qr(array $seller): ?string
    {
        $name = $seller['legal_name_ar'] ?? $seller['legal_name_en'] ?? null;
        if (! $this->vat || ! $name || ! self::isVatNumber($seller['vat_number'] ?? null)) {
            return null;
        }
        $values = [mb_strcut($name, 0, 255), $seller['vat_number'], $this->issued_at->copy()->utc()->format('Y-m-d\TH:i:s\Z'),
            number_format($this->amount / 100, 2, '.', ''), number_format($this->vat / 100, 2, '.', '')];

        return base64_encode(implode('', array_map(fn (int $index, string $value) => chr($index + 1).chr(strlen($value)).$value, array_keys($values), $values)));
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

    /** A link that opens only this invoice, without a login. It cannot be guessed or changed to another invoice. */
    public function shareUrl(): string
    {
        // Signed without the domain, so it also holds behind a proxy that changes http and https.
        return url(URL::temporarySignedRoute('invoice.shared', now()->addDays(self::SHARE_DAYS), ['invoice' => $this->id], false));
    }

    /** Opens in the browser as a PDF, in the current language. */
    public function document()
    {
        $folder = storage_path('framework/cache/mpdf');
        File::ensureDirectoryExists($folder);
        $pdf = new Mpdf([
            'mode' => 'utf-8', 'format' => 'A4', 'margin_top' => 10, 'margin_bottom' => 18, 'margin_left' => 10, 'margin_right' => 10, 'margin_footer' => 8,
            'tempDir' => $folder, 'fontDir' => [resource_path('fonts/ibm-plex-sans-arabic')], 'default_font' => 'plex',
            // One typeface with both alphabets. useOTL joins the Arabic letters.
            'fontdata' => ['plex' => ['R' => 'IBMPlexSansArabic-Regular.ttf', 'B' => 'IBMPlexSansArabic-SemiBold.ttf', 'useOTL' => 0xFF, 'useKashida' => 75]],
        ]);
        $pdf->WriteHTML(view('dashboard.invoice', ['invoice' => $this, 'seller' => $this->seller()])->render());

        return response($pdf->Output('', Destination::STRING_RETURN), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$this->number().'.pdf"',
            'Cache-Control' => 'private, no-store',
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}
