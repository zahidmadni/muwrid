<?php

namespace App\Http\Controllers;

use App\Models\BuyerOrderDraft;
use App\Models\Product;
use App\Models\User;
use App\Services\BuyerOrderPricing;
use App\Services\BuyerPrices;
use App\Services\ProductCatalogue\CatalogueTotals;
use App\Services\ProductCatalogue\CatalogueWorkbook;
use App\Services\WorkspaceService;
use Illuminate\Database\Eloquent\Builder;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BuyerOrderComposerController extends Controller
{
    /** Order fields a buyer may set. Anything else sent (warehouse, payment, prices, …) is ignored. */
    private const DETAILS = ['reference', 'department', 'address', 'priority', 'required_date', 'receiver_name', 'receiver_mobile', 'notes'];

    public function __construct(private readonly BuyerOrderPricing $pricing) {}

    public function create(Request $request)
    {
        $buyer = $this->buyer($request);
        $draft = $this->drafts($buyer)->first();
        $details = [
            'reference' => '', 'department' => '', 'address' => $buyer->address ?? '', 'priority' => 'normal',
            'required_date' => '', 'receiver_name' => $buyer->name ?? '', 'receiver_mobile' => $buyer->mobile ?? '', 'notes' => '',
        ];
        $orderQuery = $buyer->company->orders();

        return response()->view('dashboard.buyer-order-create', ['config' => [
            // The page uses the admin Create order layout, so it takes its labels and overrides them for buyers.
            'labels' => array_replace(__('order-create'), __('buyer-order-create')),
            'details' => array_replace($details, Arr::only($draft?->details ?? [], self::DETAILS)),
            'quote' => $this->pricing->quote($draft?->lines ?? [], buyer: $buyer),
            'step' => $draft?->step ?? 1,
            'saved' => $draft !== null,
            'token' => $draft?->token ?? Str::uuid()->toString(),
            'csrf' => csrf_token(),
            'departments' => $orderQuery->distinct()->orderBy('department')->limit(100)->pluck('department'),
            'today' => today()->toDateString(),
            'priorities' => ['normal', 'high', 'urgent'],
            'maxLines' => BuyerOrderPricing::MAX_LINES,
            'locale' => app()->isLocale('ar') ? 'ar-SA' : 'en-SA',
            'currency' => asset('images/saudi-riyal.svg'),
            'urls' => [
                'orders' => route('orders'), 'products' => route('buyer.orders.products'),
                'quote' => route('buyer.orders.quote'), 'draft' => route('buyer.orders.draft'),
                'import' => route('buyer.orders.import'), 'template' => route('buyer.orders.template'),
                'reference' => route('buyer.orders.reference'),
                'submit' => route('buyer.orders.submit'),
            ],
        ]])->header('Cache-Control', 'private, no-store');
    }

    public function products(Request $request)
    {
        $buyer = $this->buyer($request);
        $data = $this->validated($request, ['q' => 'nullable|string|max:100', 'page' => 'nullable|integer|min:1|max:10000'], 'invalid_search');
        $term = $data['q'] ?? '';
        $products = Product::visibleToCustomers()->with('catalogUnit:id,translations')
            ->when($term !== '', fn (Builder $query) => $query->where(fn (Builder $matching) => $matching
                ->matchingCatalogText($term)
                ->orWhereHas('brand', fn (Builder $brand) => $brand->matchingCatalogText($term))
                ->orWhereHas('primaryCategory', fn (Builder $category) => $category->matchingCatalogText($term))
                ->orWhereHas('subcategory', fn (Builder $category) => $category->matchingCatalogText($term))))
            ->orderByCatalogName()->simplePaginate(12);
        app(BuyerPrices::class)->apply($products->getCollection(), $buyer);
        $requiresStock = CatalogueTotals::requiresStock();

        return $this->json([
            'products' => $products->getCollection()->map(fn (Product $product) => $this->pricing->product($product, $requiresStock)),
            'more' => $products->hasMorePages(),
            'page' => $products->currentPage(),
        ]);
    }

    public function quote(Request $request)
    {
        $this->buyer($request);
        $data = $this->validated($request, $this->lineRules(), 'invalid_lines');

        return $this->json($this->pricing->quote($data['lines'], buyer: $request->user()));
    }

    public function saveDraft(Request $request)
    {
        $buyer = $this->buyer($request);
        $data = $this->validated($request, [
            ...$this->lineRules(), ...$this->detailRules(false),
            'token' => 'required|uuid', 'step' => 'required|integer|between:1,3',
        ], 'invalid_draft');
        $data['token'] = strtolower($data['token']);
        $data['details'] = $this->details($data['details']);
        $data['lines'] = $this->lines($data['lines']);

        DB::transaction(function () use ($buyer, $data) {
            User::whereKey($buyer->id)->lockForUpdate()->firstOrFail();
            $this->checkDraftToken($buyer, $data['token']);
            if ($buyer->company->orders()->where('buyer_submission_token', $data['token'])->exists()) {
                throw ValidationException::withMessages(['draft' => __('buyer-order-create.already_sent')]);
            }

            $this->drafts($buyer)->updateOrCreate([
                'company_id' => $buyer->company_id, 'user_id' => $buyer->id,
            ], [
                'token' => $data['token'], 'details' => $data['details'], 'lines' => $data['lines'], 'step' => $data['step'],
            ]);
        }, 3);

        return $this->json(['saved' => true]);
    }

    public function reference(Request $request)
    {
        $this->buyer($request);

        return $this->json(['reference' => Order::generateReference()]);
    }

    public function template(Request $request)
    {
        $this->buyer($request);
        $file = CatalogueWorkbook::write([
            'Order' => [['sku', 'quantity']],
            'Instructions' => [[__('buyer-order-create.file_instructions')]],
        ]);

        return response()->download($file, 'order-products.xlsx')->deleteFileAfterSend();
    }

    public function import(Request $request)
    {
        $this->buyer($request);
        $data = $this->validated($request, ['file' => ['required', 'file', 'extensions:xlsx', 'max:2048']], 'invalid_file');
        $rows = CatalogueWorkbook::orderLines($data['file']->getRealPath(), BuyerOrderPricing::MAX_LINES, BuyerOrderPricing::MAX_QUANTITY);

        return $this->json(['lines' => $this->pricing->import($rows)]);
    }

    public function submit(Request $request)
    {
        $buyer = $this->buyer($request);
        $token = strtolower($this->validated($request, ['token' => 'required|uuid'], 'invalid_draft')['token']);
        $order = DB::transaction(function () use ($request, $buyer, $token) {
            User::whereKey($buyer->id)->lockForUpdate()->firstOrFail();
            $existing = $buyer->company->orders()->where('user_id', $buyer->id)->where('buyer_submission_token', $token)->first();
            if ($existing !== null) {
                return $existing;
            }
            $this->checkDraftToken($buyer, $token);

            $data = $this->validated($request, [
                ...$this->lineRules(true), ...$this->detailRules(true), 'fingerprint' => 'required|regex:/^[a-f0-9]{64}$/D',
            ], 'invalid_order');
            $details = $this->details($data['details']);
            $this->checkReceiver($details);
            $quote = $this->pricing->quote($this->lines($data['lines']), lock: true, buyer: $buyer);
            if ((array) $quote['errors'] !== [] || ! hash_equals($quote['fingerprint'], $data['fingerprint'])) {
                throw ValidationException::withMessages(['lines' => __('buyer-order-create.quote_changed')]);
            }

            $order = $buyer->company->orders()->create([
                ...$quote['totals'], 'user_id' => $buyer->id, 'buyer_submission_token' => $token,
                'source' => 'buyer', 'created_by' => $buyer->id, 'reference' => $details['reference'],
                'receiver_name' => $details['receiver_name'], 'receiver_mobile' => $details['receiver_mobile'],
                'number' => 'LW-'.now()->format('ymd').'-'.strtoupper(Str::random(6)),
                'status' => 'pending', 'department' => $details['department'], 'delivery_address' => $details['address'],
                'priority' => $details['priority'], 'required_delivery_date' => $details['required_date'] ?? null,
                'notes' => $details['notes'] ?? null,
            ]);
            $this->pricing->saveItems($order, $quote['lines'], $buyer);
            $this->drafts($buyer)->where('token', $token)->delete();

            return $order;
        }, 3);

        $request->session()->flash('success', __('buyer-order-create.submitted'));

        return $this->json(['url' => route('orders.show', $order)]);
    }

    private function buyer(Request $request): User
    {
        abort_unless($request->user()->hasRole(WorkspaceService::BUYER_PAGE_ROLES), 403);

        return $request->user();
    }

    private function drafts(User $buyer): Builder
    {
        return BuyerOrderDraft::query()->where('company_id', $buyer->company_id)->where('user_id', $buyer->id);
    }

    private function checkDraftToken(User $buyer, string $token): void
    {
        $saved = $this->drafts($buyer)->value('token');
        if ($saved !== null && $saved !== $token) {
            throw ValidationException::withMessages(['draft' => __('buyer-order-create.draft_conflict')]);
        }
    }

    private function lineRules(bool $required = false): array
    {
        return [
            'lines' => ($required ? 'required|min:1' : 'present').'|array|list|max:'.BuyerOrderPricing::MAX_LINES,
            'lines.*' => 'required|array',
            'lines.*.id' => 'required|integer|min:1|distinct',
            'lines.*.quantity' => 'required|integer|between:1,'.BuyerOrderPricing::MAX_QUANTITY,
        ];
    }

    private function detailRules(bool $required): array
    {
        $presence = $required ? 'required' : 'nullable';

        return [
            'details' => 'required|array',
            'details.reference' => 'nullable|string|max:64',
            'details.department' => $presence.'|string|max:100',
            'details.address' => $presence.'|string|max:1000',
            'details.priority' => 'required|in:normal,high,urgent',
            'details.required_date' => 'nullable|date_format:Y-m-d'.($required ? '|after_or_equal:today' : ''),
            'details.receiver_name' => 'nullable|string|max:120',
            'details.receiver_mobile' => 'nullable|string|max:20',
            'details.notes' => 'nullable|string|max:2000',
        ];
    }

    /** Only the buyer's own order fields, with blanks stored as null and the mobile number tidied. */
    private function details(array $details): array
    {
        $details = array_replace(array_fill_keys(self::DETAILS, null), Arr::only($details, self::DETAILS));
        foreach (['reference', 'receiver_name', 'receiver_mobile', 'notes', 'required_date'] as $field) {
            $details[$field] = trim((string) $details[$field]) ?: null;
        }
        $details['receiver_mobile'] = $details['receiver_mobile'] === null ? null : preg_replace('/[\s\-()]/', '', $details['receiver_mobile']);
        $details['priority'] ??= 'normal';

        return $details;
    }

    /** Only product and quantity: prices always come from the server's quote. */
    private function lines(array $lines): array
    {
        return array_map(fn (array $line) => ['id' => (int) $line['id'], 'quantity' => (int) $line['quantity']], $lines);
    }

    private function checkReceiver(array $details): void
    {
        if ($details['receiver_mobile'] !== null && ! preg_match('/^\+?[0-9]{7,15}$/D', $details['receiver_mobile'])) {
            throw ValidationException::withMessages(['receiver_mobile' => __('buyer-order-create.invalid_mobile')]);
        }
        if ($details['reference'] !== null && Order::referenceTaken($details['reference'])) {
            throw ValidationException::withMessages(['reference' => __('buyer-order-create.reference_taken')]);
        }
    }

    private function validated(Request $request, array $rules, string $error): array
    {
        $validator = validator($request->all(), $rules);
        if ($validator->fails()) {
            throw ValidationException::withMessages([$error => __('buyer-order-create.'.$error)]);
        }

        return $validator->validated();
    }

    private function json(array $data)
    {
        return response()->json($data)->header('Cache-Control', 'private, no-store');
    }
}
