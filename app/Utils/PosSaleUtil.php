<?php

namespace App\Utils;

use App\BusinessLocation;
use App\Contact;
use App\Variation;

/**
 * Turns a cart from the Kingdom Key POS screen into the form input that the
 * classic POS screen posts to SellPosController::store.
 *
 * Prices, tax and stock flags are read from the database here, never taken
 * from the browser. The browser only says which variations, how many, who the
 * customer is and how they paid.
 */
class PosSaleUtil
{
    /** Labels that identify a custom payment method as mobile money. */
    const MOBILE_MONEY_PATTERN = '/mobile|airtel|mpamba|tnm|momo|money/i';

    protected $transactionUtil;
    protected $contactUtil;

    public function __construct(TransactionUtil $transactionUtil, ContactUtil $contactUtil)
    {
        $this->transactionUtil = $transactionUtil;
        $this->contactUtil = $contactUtil;
    }

    /**
     * Build the SellPosController::store input.
     *
     * Returns ['input' => array, 'final_total' => float] or throws
     * PosSaleException with a message the cashier can act on.
     *
     * @param  array  $sale  Validated request data from the POS screen.
     */
    public function buildInput($businessId, BusinessLocation $location, array $sale)
    {
        $contact = $this->resolveContact($businessId, $sale['customer_id'] ?? null);
        $products = $this->productLines($businessId, $location->id, $sale['items']);
        $finalTotal = round(array_sum(array_map(function ($line) {
            return $line['quantity'] * $line['unit_price_inc_tax'];
        }, $products)), 4);

        // The screen shows prices rounded to 2 decimals (see PosUtil::products),
        // so compare against the same rounding.
        $shownTotal = round(array_sum(array_map(function ($line) {
            return $line['quantity'] * round($line['unit_price_inc_tax'], 2);
        }, $products)), 2);

        if (isset($sale['expected_total']) && abs($shownTotal - (float) $sale['expected_total']) > 0.01) {
            throw new PosSaleException('Prices have changed since this screen was loaded. Reload the page and check the cart before taking payment.');
        }

        $method = $sale['method'];
        $isCredit = $method === 'credit';
        $changeReturn = 0;
        $payments = [];

        if ($isCredit) {
            if ((int) $contact->is_default === 1) {
                throw new PosSaleException('Choose a customer account for a credit sale. The walk-in customer cannot buy on credit.');
            }
        } else {
            $payment = $this->paymentLine($businessId, $location, $sale, $finalTotal);
            if ($method === 'cash') {
                $changeReturn = max(0, round($payment['_amount'] - $finalTotal, 4));
            }
            unset($payment['_amount']);
            $payments[] = $payment;
        }

        $input = [
            'location_id' => $location->id,
            'contact_id' => $contact->id,
            'status' => 'final',
            'discount_type' => 'fixed',
            'discount_amount' => $this->fmt(0),
            'tax_rate_id' => null,
            'final_total' => $this->fmt($finalTotal),
            'products' => $products,
            'payment' => $payments,
            'change_return' => $this->fmt($changeReturn),
            'is_credit_sale' => $isCredit ? 1 : 0,
            'sale_note' => null,
            'staff_note' => 'Recorded from the Kingdom Key POS screen.',
        ];

        // Number fields go through num_uf(), which expects the business format.
        foreach ($input['products'] as &$line) {
            foreach (['quantity', 'unit_price', 'unit_price_inc_tax', 'item_tax', 'line_discount_amount'] as $key) {
                $line[$key] = $this->fmt($line[$key]);
            }
        }
        unset($line);

        return ['input' => $input, 'final_total' => $finalTotal];
    }

    /**
     * The walk-in customer is used when the screen sends no real contact,
     * for example when the business had no customers at page load.
     */
    protected function resolveContact($businessId, $customerId)
    {
        $contact = null;

        if (is_numeric($customerId)) {
            $contact = Contact::where('business_id', $businessId)
                ->whereIn('type', ['customer', 'both'])
                ->find($customerId);
        }

        if (empty($contact)) {
            $walkIn = $this->contactUtil->getWalkInCustomer($businessId, false);
            $contact = $walkIn ? Contact::find($walkIn->id) : null;
        }

        if (empty($contact)) {
            throw new PosSaleException('No customer was found for this sale, and the business has no walk-in customer. Add one in Contacts, then try again.');
        }

        return $contact;
    }

    protected function productLines($businessId, $locationId, array $items)
    {
        $qtyById = [];
        foreach ($items as $item) {
            $id = (int) $item['id'];
            $qtyById[$id] = ($qtyById[$id] ?? 0) + (float) $item['qty'];
        }

        $variations = Variation::join('products as p', 'variations.product_id', '=', 'p.id')
            ->join('product_locations as pl', 'pl.product_id', '=', 'p.id')
            ->where('p.business_id', $businessId)
            ->where('pl.location_id', $locationId)
            ->where('p.is_inactive', 0)
            ->where('p.not_for_selling', 0)
            ->whereIn('variations.id', array_keys($qtyById))
            ->select(
                'variations.id',
                'variations.product_id',
                'variations.default_sell_price',
                'variations.sell_price_inc_tax',
                'p.name',
                'p.type',
                'p.tax',
                'p.enable_stock',
                'p.unit_id'
            )
            ->get()
            ->keyBy('id');

        $lines = [];
        foreach ($qtyById as $id => $qty) {
            $variation = $variations->get($id);

            if (empty($variation)) {
                throw new PosSaleException('One of the products in the cart is no longer sold at this location. Reload the page and try again.');
            }
            if ($qty <= 0) {
                throw new PosSaleException('Quantities must be greater than zero.');
            }
            if ($variation->type === 'combo') {
                throw new PosSaleException($variation->name . ' is a combo product. Sell combo products from the classic POS screen for now.');
            }

            $incTax = (float) $variation->sell_price_inc_tax;
            $excTax = (float) $variation->default_sell_price;
            if ($incTax <= 0) {
                throw new PosSaleException($variation->name . ' has no selling price in UltimatePOS. Set one under Products, then try again.');
            }

            $lines[] = [
                'product_id' => $variation->product_id,
                'variation_id' => $variation->id,
                'product_type' => $variation->type,
                'enable_stock' => (int) $variation->enable_stock,
                'quantity' => $qty,
                'unit_price' => $excTax,
                'unit_price_inc_tax' => $incTax,
                'item_tax' => max(0, $incTax - $excTax),
                'tax_id' => $variation->tax ?: null,
                'line_discount_type' => 'fixed',
                'line_discount_amount' => 0,
                'product_unit_id' => $variation->unit_id,
                'base_unit_multiplier' => 1,
            ];
        }

        return $lines;
    }

    /**
     * One payment line in the shape the classic POS payment rows post.
     * `_amount` is the unformatted amount, removed before the line is sent.
     */
    protected function paymentLine($businessId, BusinessLocation $location, array $sale, $finalTotal)
    {
        $types = $this->transactionUtil->payment_types($location, false, $businessId);
        if (empty($types)) {
            // A location with no payment accounts set up hides every method.
            $types = $this->transactionUtil->payment_types(null, false, $businessId);
        }

        $reference = trim((string) ($sale['reference'] ?? ''));
        $line = [
            'amount' => 0,
            'method' => 'cash',
            'note' => '',
            'card_transaction_number' => '',
            'card_number' => '',
            'card_type' => '',
            'card_holder_name' => '',
            'card_month' => '',
            'card_year' => '',
            'card_security' => '',
            'cheque_number' => '',
            'bank_account_number' => '',
            'is_return' => 0,
        ];

        switch ($sale['method']) {
            case 'cash':
                $received = (float) ($sale['cash_received'] ?? 0);
                if ($received + 0.01 < $finalTotal) {
                    throw new PosSaleException('The cash received is less than the total.');
                }
                $line['method'] = 'cash';
                // Never record less than the total, or a sub-cent rounding gap
                // would leave the invoice marked "partial".
                $line['_amount'] = max($received, $finalTotal);
                break;

            case 'card':
                $line['method'] = 'card';
                $line['card_transaction_number'] = $reference;
                $line['note'] = $reference !== '' ? 'Terminal ref ' . $reference : '';
                $line['_amount'] = $finalTotal;
                break;

            case 'mobile':
                $line['method'] = $this->mobileMoneyMethod($types);
                $note = array_filter([
                    $sale['provider'] ?? null,
                    $reference !== '' ? 'ref ' . $reference : null,
                    ! empty($sale['phone']) ? $sale['phone'] : null,
                ]);
                $line['note'] = implode(' · ', $note);
                $line['_amount'] = $finalTotal;
                break;

            default:
                throw new PosSaleException('Unknown payment method.');
        }

        if (! array_key_exists($line['method'], $types)) {
            throw new PosSaleException('The payment method "' . $line['method'] . '" is turned off for ' . $location->name . '. Turn it on under Business Locations → Payment settings.');
        }

        // custom_pay_N methods read a matching transaction_no_N field.
        if (preg_match('/^custom_pay_(\d)$/', $line['method'], $m)) {
            $line['transaction_no_' . $m[1]] = $reference;
        }

        $line['account_id'] = $this->defaultAccount($location, $line['method']);
        $line['amount'] = $this->fmt($line['_amount']);

        return $line;
    }

    /**
     * Mobile money is recorded under the first custom payment method whose
     * label looks like mobile money, otherwise under "Other".
     */
    protected function mobileMoneyMethod(array $types)
    {
        foreach ($types as $key => $label) {
            if (strpos($key, 'custom_pay_') === 0 && preg_match(self::MOBILE_MONEY_PATTERN, $label)) {
                return $key;
            }
        }

        return 'other';
    }

    protected function defaultAccount(BusinessLocation $location, $method)
    {
        $settings = ! empty($location->default_payment_accounts)
            ? json_decode($location->default_payment_accounts, true)
            : [];

        return ! empty($settings[$method]['account']) ? $settings[$method]['account'] : null;
    }

    /**
     * Format a number the way num_uf() will parse it back: the business
     * decimal separator and no thousands separator.
     */
    protected function fmt($value)
    {
        $currency = session('currency');
        $decimal = ! empty($currency['decimal_separator']) ? $currency['decimal_separator'] : '.';

        return number_format((float) $value, 4, $decimal, '');
    }
}
