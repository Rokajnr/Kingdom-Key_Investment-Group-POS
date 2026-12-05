<?php

namespace App\Utils;

use App\BusinessLocation;
use App\Category;
use App\Contact;
use App\TaxRate;
use App\Transaction;
use App\Variation;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Builds the read-only payload the Kingdom Key POS screen needs.
 *
 * The shape mirrors the read-only payload consumed by the POS screen in
 * public/pos-redesign/js/app.js, so that front-end runs unchanged against real
 * UltimatePOS data. Sale creation is not part of this class yet; it will
 * delegate to the existing SellPosController.
 */
class PosUtil
{
    /** Visual families the POS cards know how to draw. */
    const FAMILIES = [
        'all' => ['label' => 'All products', 'short' => 'All'],
        'cement' => ['label' => 'Cement & build', 'short' => 'Build'],
        'seed' => ['label' => 'Seed & grain', 'short' => 'Seed'],
        'crop' => ['label' => 'Crop care', 'short' => 'Crop care'],
        'hardware' => ['label' => 'Hardware', 'short' => 'Hardware'],
    ];

    protected $businessUtil;
    protected $cashRegisterUtil;

    public function __construct(
        BusinessUtil $businessUtil,
        CashRegisterUtil $cashRegisterUtil
    ) {
        $this->businessUtil = $businessUtil;
        $this->cashRegisterUtil = $cashRegisterUtil;
    }

    /**
     * Everything the page needs in one payload.
     */
    public function build($businessId, $userId, $userName)
    {
        $business = $this->businessUtil->getDetails($businessId);
        $location = $this->getLocation($businessId, $userId);
        $locationId = $location ? $location->id : null;
        $settings = $this->settings($business, $businessId);

        return [
            'BUSINESS_ID' => $businessId,
            'CATEGORIES' => $this->categories(),
            'PRODUCTS' => $this->products($businessId, $locationId, $settings['vat_rate']),
            'CUSTOMERS' => $this->customers($businessId),
            'SEED_ORDERS' => $this->orders($businessId, $locationId),
            'DASHBOARD' => $this->dashboard($businessId, $locationId),
            'VAT_RATE' => $settings['vat_rate'],
            'STORE' => $this->store($business, $location, $userId, $userName, $settings),
        ];
    }

    /**
     * Default location for the screen: an open register wins, otherwise the
     * first active location of the business.
     */
    public function getLocation($businessId, $userId)
    {
        $register = $this->cashRegisterUtil->getCurrentCashRegister($userId);
        if (! empty($register->location_id)) {
            $location = BusinessLocation::where('business_id', $businessId)
                ->find($register->location_id);

            if (! empty($location)) {
                return $location;
            }
        }

        return BusinessLocation::where('business_id', $businessId)
            ->where('is_active', 1)
            ->orderBy('id')
            ->first();
    }

    protected function settings($business, $businessId)
    {
        $rate = 0;
        $label = ! empty($business->tax_label_1) ? $business->tax_label_1 : 'VAT';

        if (! empty($business->default_sales_tax)) {
            $tax = TaxRate::find($business->default_sales_tax);
            if (! empty($tax)) {
                $rate = $this->taxRateValue($tax);
                $label = $tax->name ?: $label;
            }
        }

        if ($rate <= 0) {
            $firstTax = TaxRate::where('business_id', $businessId)
                ->orderBy('id')
                ->first();
            if (! empty($firstTax)) {
                $rate = $this->taxRateValue($firstTax);
                $label = $firstTax->name ?: $label;
            }
        }

        return [
            'vat_rate' => $rate > 0 ? $rate / 100 : 0,
            'tax_label' => $label,
            'tax_number' => $business->tax_number_1 ?? '',
            'currency' => $business->currency_code ?? 'MWK',
            'currency_symbol' => $business->currency_symbol ?? ($business->currency_code ?? 'MWK'),
            'sell_price_tax' => $business->sell_price_tax ?? 'includes',
        ];
    }

    /**
     * A tax rate can be a single rate or a group of rates.
     */
    protected function taxRateValue($tax)
    {
        if (! empty($tax->is_tax_group)) {
            return (float) $tax->sub_taxes->sum('amount');
        }

        return (float) $tax->amount;
    }

    protected function store($business, $location, $userId, $userName, $settings)
    {
        $register = $this->cashRegisterUtil->getCurrentCashRegister($userId);
        $layout = null;
        $logo = null;

        if (! empty($location)) {
            $layout = $this->businessUtil->invoiceLayout($business->id, $location->invoice_layout_id);

            if ($layout && ! empty($layout->show_logo) && ! empty($layout->logo)
                && file_exists(public_path('uploads/invoice_logos/' . $layout->logo))) {
                $logo = asset('uploads/invoice_logos/' . rawurlencode($layout->logo));
            }
        }

        $address = '';
        if (! empty($location)) {
            $address = implode(', ', array_filter([
                $location->landmark,
                $location->city,
                $location->state,
                $location->country,
            ]));
        }

        $footer = $layout && ! empty($layout->footer_text)
            ? html_entity_decode(strip_tags($layout->footer_text), ENT_QUOTES, 'UTF-8')
            : (__('lang_v1.thank_you_for_shopping') !== 'lang_v1.thank_you_for_shopping'
                ? __('lang_v1.thank_you_for_shopping')
                : 'Thank you for shopping with us.');

        return [
            'name' => $business->name ?? 'UltimatePOS',
            'branch' => $location ? $location->name : 'Main store',
            'register' => ! empty($register->name) ? $register->name : 'Register 01',
            'address' => $address ?: ($location ? $location->name : ''),
            'phone' => $location ? ($location->mobile ?: '') : '',
            'email' => $location ? ($location->email ?: '') : '',
            'website' => $business->website ?? '',
            'cashier' => $userName,
            'currency' => $settings['currency'],
            'currency_symbol' => $settings['currency_symbol'],
            'tax_label' => $layout && ! empty($layout->tax_label) ? $layout->tax_label : $settings['tax_label'],
            'tax_number' => $settings['tax_number'],
            'vat_rate' => $settings['vat_rate'],
            'invoice_heading' => $layout && ! empty($layout->invoice_heading) ? $layout->invoice_heading : 'Tax Invoice',
            'logo_url' => $logo,
            'receipt_footer' => $footer,
        ];
    }

    protected function categories()
    {
        $out = [];
        foreach (self::FAMILIES as $id => $meta) {
            $out[] = ['id' => $id, 'label' => $meta['label'], 'short' => $meta['short']];
        }

        return $out;
    }

    /**
     * Products are returned per variation, exactly like the existing POS
     * suggestion list. Only variations sold at the current location appear.
     */
    protected function products($businessId, $locationId, $vatRate)
    {
        if (empty($locationId)) {
            return [];
        }

        $categoryNames = Category::where('business_id', $businessId)
            ->pluck('name', 'id');

        $rows = Variation::join('products as p', 'variations.product_id', '=', 'p.id')
            ->join('product_locations as pl', 'pl.product_id', '=', 'p.id')
            ->join('units as u', 'p.unit_id', '=', 'u.id')
            ->leftJoin('variation_location_details as vld', function ($join) use ($locationId) {
                $join->on('variations.id', '=', 'vld.variation_id')
                    ->where('vld.location_id', '=', $locationId);
            })
            ->where('p.business_id', $businessId)
            ->where('p.type', '!=', 'modifier')
            ->where('p.is_inactive', 0)
            ->where('p.not_for_selling', 0)
            ->where('pl.location_id', $locationId)
            ->select(
                'variations.id',
                'variations.product_id',
                'variations.name as variation_name',
                'variations.sub_sku',
                'variations.sell_price_inc_tax',
                'variations.default_sell_price',
                'p.name',
                'p.sku',
                'p.category_id',
                'p.sub_category_id',
                'p.product_description',
                'p.alert_quantity',
                'p.enable_stock',
                'p.image',
                'vld.qty_available as stock',
                'u.short_name as unit'
            )
            ->orderBy('p.name')
            ->orderBy('variations.id')
            ->limit(500)
            ->get();

        return $rows->map(function ($row) use ($categoryNames, $vatRate) {
            $categoryName = $categoryNames[$row->category_id]
                ?? $categoryNames[$row->sub_category_id]
                ?? '';

            $family = $this->familyFor($categoryName, $row->name);

            $price = (float) $row->sell_price_inc_tax;
            if ($price <= 0) {
                $price = (float) $row->default_sell_price;
                if ($vatRate > 0) {
                    $price = $price * (1 + $vatRate);
                }
            }

            $note = trim((string) $row->product_description);
            if ($note === '' && ! empty($row->variation_name) && strtoupper($row->variation_name) !== 'DUMMY' && $row->variation_name !== $row->name) {
                $note = $row->variation_name;
            }
            if ($note === '') {
                $note = $categoryName;
            }

            return [
                'id' => $row->id,
                'productId' => $row->product_id,
                'name' => $row->name,
                'sku' => $row->sub_sku ?: $row->sku,
                'cat' => $family,
                'unit' => $row->unit ?: 'pcs',
                'price' => round($price, 2),
                'stock' => (float) $row->stock,
                'lowAt' => (float) ($row->alert_quantity ?? 0),
                'note' => Str::limit($note, 42),
                'image' => ! empty($row->image) ? asset('/uploads/img/' . rawurlencode($row->image)) : null,
                'enableStock' => (bool) $row->enable_stock,
            ];
        })->values()->all();
    }

    protected function customers($businessId)
    {
        $contacts = Contact::where('business_id', $businessId)
            ->whereIn('type', ['customer', 'both'])
            ->active()
            ->orderBy('name')
            ->limit(200)
            ->get();

        if ($contacts->isEmpty()) {
            return [];
        }

        $ids = $contacts->pluck('id')->all();

        $invoiced = Transaction::whereIn('contact_id', $ids)
            ->where('type', 'sell')
            ->where('status', 'final')
            ->select('contact_id', DB::raw('SUM(final_total) as total'))
            ->groupBy('contact_id')
            ->pluck('total', 'contact_id');

        $paid = DB::table('transaction_payments as tp')
            ->join('transactions as t', 't.id', '=', 'tp.transaction_id')
            ->whereIn('t.contact_id', $ids)
            ->where('t.type', 'sell')
            ->where('t.status', 'final')
            ->select('t.contact_id', DB::raw('SUM(CASE WHEN tp.is_return = 1 THEN -tp.amount ELSE tp.amount END) as total'))
            ->groupBy('t.contact_id')
            ->pluck('total', 'contact_id');

        return $contacts->map(function ($contact) use ($invoiced, $paid) {
            $due = (float) ($invoiced[$contact->id] ?? 0) - (float) ($paid[$contact->id] ?? 0);
            $isWalkIn = (int) $contact->is_default === 1;
            $limit = $contact->credit_limit !== null ? (float) $contact->credit_limit : 0;

            return [
                'id' => $contact->id,
                'name' => $contact->name,
                'initials' => $this->initials($contact->name),
                'phone' => $contact->mobile ?: 'No phone number',
                'location' => $contact->address_line_1
                    ?: $contact->city
                    ?: ($isWalkIn ? 'Point of sale' : ''),
                'type' => $isWalkIn ? 'walk-in' : ($limit > 0 ? 'account' : 'customer'),
                'limit' => $limit,
                'outstanding' => max(0, round($due, 2)),
            ];
        })->values()->all();
    }

    protected function orders($businessId, $locationId, $limit = 20)
    {
        if (empty($locationId)) {
            return [];
        }

        $orders = Transaction::where('business_id', $businessId)
            ->where('location_id', $locationId)
            ->where('type', 'sell')
            ->where('status', 'final')
            ->with([
                'contact',
                'sell_lines.product.unit',
                'sell_lines.product.category',
                'sell_lines.variations',
                'payment_lines',
            ])
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        return $orders->map(function ($order) {
            $payment = $order->payment_lines->first();
            $isCredit = $order->payment_status !== 'paid';

            return [
                'id' => $order->invoice_no ?: ('SALE-' . $order->id),
                'customerId' => $order->contact_id,
                'customerName' => $order->contact->name ?? 'Walk-in customer',
                'date' => $order->transaction_date ? \Carbon\Carbon::parse($order->transaction_date)->toIso8601String() : null,
                'method' => $isCredit ? 'credit' : $this->normaliseMethod($payment->method ?? 'cash'),
                'status' => $isCredit ? 'Credit' : 'Paid',
                'reference' => $payment->note ?? null,
                'total' => (float) $order->final_total,
                'items' => $order->sell_lines->map(function ($line) {
                    $product = $line->product;
                    $category = $product && $product->category ? $product->category->name : '';

                    return [
                        'productId' => $line->variation_id,
                        'name' => $product ? $product->name : ('Item #' . $line->product_id),
                        'qty' => (float) $line->quantity,
                        'price' => (float) $line->unit_price_inc_tax,
                        'unit' => $product && $product->unit ? $product->unit->short_name : 'pcs',
                        'cat' => $this->familyFor($category, $product ? $product->name : ''),
                    ];
                })->values()->all(),
            ];
        })->values()->all();
    }

    protected function dashboard($businessId, $locationId)
    {
        $empty = [
            'collected' => 0,
            'orders' => 0,
            'average' => 0,
            'collected_delta' => null,
            'orders_delta' => null,
            'average_delta' => null,
            'chart' => ['labels' => [], 'values' => []],
            'topProducts' => [],
        ];

        if (empty($locationId)) {
            return $empty;
        }

        $base = Transaction::where('business_id', $businessId)
            ->where('location_id', $locationId)
            ->where('type', 'sell')
            ->where('status', 'final');

        $weekStart = now()->startOfWeek();
        $prevStart = now()->subWeek()->startOfWeek();
        $prevEnd = now()->subWeek()->endOfWeek();

        $collected = (clone $base)->where('transaction_date', '>=', $weekStart)->sum('final_total');
        $orders = (clone $base)->where('transaction_date', '>=', $weekStart)->count();

        $prevCollected = (clone $base)
            ->whereBetween('transaction_date', [$prevStart, $prevEnd])
            ->sum('final_total');
        $prevOrders = (clone $base)
            ->whereBetween('transaction_date', [$prevStart, $prevEnd])
            ->count();

        $labels = [];
        $values = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $labels[] = $day->format('D');
            $values[] = (float) (clone $base)
                ->whereDate('transaction_date', $day->toDateString())
                ->sum('final_total');
        }

        $top = DB::table('transaction_sell_lines as tsl')
            ->join('transactions as t', 't.id', '=', 'tsl.transaction_id')
            ->where('t.business_id', $businessId)
            ->where('t.location_id', $locationId)
            ->where('t.type', 'sell')
            ->where('t.status', 'final')
            ->where('t.transaction_date', '>=', $weekStart)
            ->select(
                'tsl.variation_id',
                DB::raw('SUM(tsl.quantity) as units'),
                DB::raw('SUM(tsl.quantity * tsl.unit_price_inc_tax) as revenue')
            )
            ->groupBy('tsl.variation_id')
            ->orderByDesc('revenue')
            ->limit(4)
            ->get()
            ->map(function ($row) {
                return [
                    'id' => $row->variation_id,
                    'units' => (float) $row->units,
                    'revenue' => (float) $row->revenue,
                ];
            })
            ->values()
            ->all();

        return [
            'collected' => (float) $collected,
            'orders' => (int) $orders,
            'average' => $orders > 0 ? round($collected / $orders, 2) : 0,
            'collected_delta' => $this->delta($collected, $prevCollected),
            'orders_delta' => $this->delta($orders, $prevOrders),
            'average_delta' => $this->delta(
                $orders > 0 ? $collected / $orders : 0,
                $prevOrders > 0 ? $prevCollected / $prevOrders : 0
            ),
            'chart' => ['labels' => $labels, 'values' => $values],
            'topProducts' => $top,
        ];
    }

    /**
     * Map a real category name onto one of the four visual families the POS
     * card styles support. This keeps arbitrary category names working while
     * the artwork stays consistent.
     */
    protected function familyFor($categoryName, $productName = '')
    {
        $text = strtolower(trim($categoryName . ' ' . $productName));

        if (preg_match('/seed|maize|soya|soy|grain|bean|rice|groundnut|sorghum|millet/', $text)) {
            return 'seed';
        }

        if (preg_match('/fert|npk|urea|crop|agro|pest|herbic|insectic|fungic|spray|chemical|pesticide/', $text)) {
            return 'crop';
        }

        if (preg_match('/cement|concrete|build|brick|block|sand|stone|iron|roof|steel|lumber|timber/', $text)) {
            return 'cement';
        }

        return 'hardware';
    }

    protected function normaliseMethod($method)
    {
        $method = strtolower((string) $method);

        if (strpos($method, 'cash') !== false) {
            return 'cash';
        }
        if (strpos($method, 'card') !== false || strpos($method, 'cheque') !== false || strpos($method, 'bank') !== false) {
            return 'card';
        }
        if (strpos($method, 'mobile') !== false || strpos($method, 'mpesa') !== false || strpos($method, 'airtel') !== false) {
            return 'mobile';
        }

        return 'cash';
    }

    protected function delta($current, $previous)
    {
        if ((float) $previous <= 0) {
            return null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }

    protected function initials($name)
    {
        $parts = preg_split('/\s+/', trim((string) $name));
        $letters = '';

        foreach ($parts as $part) {
            if ($part === '') {
                continue;
            }
            $letters .= strtoupper(substr($part, 0, 1));
            if (strlen($letters) === 2) {
                break;
            }
        }

        return $letters ?: '?';
    }
}
