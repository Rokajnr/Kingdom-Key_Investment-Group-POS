<?php

namespace App\Utils;

use App\Notifications\DiscountApprovalNotification;
use App\Transaction;
use App\User;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;

/**
 * Counter discount approvals (docs: discount-approvals-plan.md).
 *
 * Someone who cannot approve discounts (permission discount.approve; admins pass every
 * check) may still enter a discount, but the sale is then saved as a draft waiting for
 * approval (transactions.sub_status = discount_pending). Any approver for that shop
 * approves it (optionally for less), or declines. The cashier then takes payment.
 *
 * No database changes: the state is transactions.sub_status, the details of each request
 * and decision are activity log entries (properties.kk_discount), alerts are Laravel
 * database notifications.
 *
 * "Extra discount" is everything a sale takes off the normal price beyond what is allowed
 * without approval: line discounts and lowered prices beyond the active offer for that
 * product, and a cart discount beyond the business's default sale discount.
 */
class DiscountApprovalUtil
{
    public const PERMISSION = 'discount.approve';

    public const PENDING = 'discount_pending';

    public const APPROVED = 'discount_approved';

    public const DECLINED = 'discount_declined';

    public const EXPIRED = 'discount_expired';

    /** Minutes a request waits for an answer, and an approval stays usable */
    public const REQUEST_MINUTES = 30;

    public const APPROVAL_MINUTES = 60;

    /** Rounding the POS may introduce (in the business currency) */
    public const TOLERANCE = 0.5;

    protected $productUtil;

    protected $contactUtil;

    private static $permissionChecked = false;

    public function __construct(ProductUtil $productUtil, ContactUtil $contactUtil)
    {
        $this->productUtil = $productUtil;
        $this->contactUtil = $contactUtil;
    }

    /** The permission is one row in permissions, created the first time it is needed */
    public static function ensurePermission()
    {
        if (self::$permissionChecked) {
            return;
        }
        Permission::firstOrCreate(['name' => self::PERMISSION, 'guard_name' => 'web']);
        self::$permissionChecked = true;
    }

    public function canApprove($user = null)
    {
        self::ensurePermission();
        $user = $user ?: auth()->user();

        return ! empty($user) && $user->can(self::PERMISSION);
    }

    /** Users who can approve for a shop (admins included) */
    public function approvers($business_id, $location_id, $except_user_id = null)
    {
        self::ensurePermission();

        return User::where('business_id', $business_id)
            ->where('allow_login', 1)
            ->where('status', 'active')
            ->when($except_user_id, function ($q) use ($except_user_id) {
                $q->where('id', '!=', $except_user_id);
            })
            ->get()
            ->filter(function ($user) use ($business_id, $location_id) {
                if (! $user->can(self::PERMISSION)) {
                    return false;
                }
                $permitted = $user->permitted_locations($business_id);

                return $permitted == 'all' || in_array($location_id, (array) $permitted);
            })
            ->values();
    }

    /**
     * Sale lines as posted by the POS / Add sale form, in the selected unit.
     */
    public function linesFromInput(array $input)
    {
        $lines = [];
        foreach ((array) ($input['products'] ?? []) as $row) {
            if (empty($row['variation_id'])) {
                continue;
            }
            $lines[] = [
                'variation_id' => (int) $row['variation_id'],
                'quantity' => $this->productUtil->num_uf($row['quantity'] ?? 0),
                'unit_price' => $this->productUtil->num_uf($row['unit_price'] ?? 0),
                'line_discount_type' => $row['line_discount_type'] ?? 'fixed',
                'line_discount_amount' => $this->productUtil->num_uf($row['line_discount_amount'] ?? 0),
                'multiplier' => ! empty($row['base_unit_multiplier']) ? (float) $row['base_unit_multiplier'] : 1,
            ];
        }

        return $lines;
    }

    /** Sale lines of a saved sale (stored in the base unit) */
    public function linesFromTransaction(Transaction $transaction)
    {
        $lines = [];
        foreach ($transaction->sell_lines as $line) {
            if (! empty($line->parent_sell_line_id)) {
                continue; // combo / modifier children
            }
            $lines[] = [
                'variation_id' => (int) $line->variation_id,
                'quantity' => (float) $line->quantity,
                'unit_price' => (float) $line->unit_price_before_discount,
                'line_discount_type' => $line->line_discount_type ?: 'fixed',
                'line_discount_amount' => (float) $line->line_discount_amount,
                'multiplier' => 1,
            ];
        }

        return $lines;
    }

    /**
     * How much of the sale's discount needs approval.
     *
     * @return array amount (extra discount, before tax), total (all discount), fingerprint, lines
     */
    public function extraDiscount(array $lines, $cart_type, $cart_amount, $business_id, $location_id, $customer_id = null, $price_group = null)
    {
        $cg = ! empty($customer_id) ? $this->contactUtil->getCustomerGroup($business_id, $customer_id) : null;
        $cg_percent = (empty($cg) || empty($cg->amount) || $cg->price_calculation_type != 'percentage') ? 0 : (float) $cg->amount;
        $is_cg = ! empty($cg->id);
        $price_group = ! empty($price_group) ? $price_group : null;

        $extra = 0;
        $total = 0;
        $subtotal = 0;
        $details = [];
        foreach ($lines as $line) {
            $qty = (float) $line['quantity'];
            $mult = $line['multiplier'] > 0 ? (float) $line['multiplier'] : 1;
            $unit_price = (float) $line['unit_price'];

            try {
                $product = $this->productUtil->getDetailsFromVariation($line['variation_id'], $business_id, $location_id, false);
            } catch (\Exception $e) {
                $product = null;
            }

            $normal = $unit_price;
            $allowed = 0;
            $name = '';
            if (! empty($product)) {
                $name = $product->product_name;
                $base = (float) $product->default_sell_price;
                if (! empty($price_group)) {
                    $group = $this->productUtil->getVariationGroupPrice($line['variation_id'], $price_group, $product->tax_id);
                    if (! empty($group['price_exc_tax'])) {
                        $base = (float) $group['price_exc_tax'];
                        $product->default_sell_price = $base;
                        $product->sell_price_inc_tax = (float) $group['price_inc_tax'];
                    }
                }
                $base = $base + ($cg_percent * $base / 100);
                $product->default_sell_price = $base;
                $product->sell_price_inc_tax = (float) $product->sell_price_inc_tax + ($cg_percent * (float) $product->sell_price_inc_tax / 100);
                $normal = $base * $mult;

                $offer = $this->productUtil->getProductDiscount($product, $business_id, $location_id, $is_cg, $price_group, $line['variation_id']);
                if (! empty($offer)) {
                    $allowed = $offer->discount_type == 'percentage'
                        ? $normal * (float) $offer->discount_amount / 100
                        : (float) $offer->discount_amount * $mult;
                }
            }

            $line_disc = $line['line_discount_type'] == 'percentage'
                ? $unit_price * (float) $line['line_discount_amount'] / 100
                : (float) $line['line_discount_amount'];
            $lowered = max(0, $normal - $unit_price);
            $off_each = $lowered + $line_disc;
            $extra_each = max(0, $off_each - $allowed);

            $extra += $extra_each * $qty;
            $total += $off_each * $qty;
            $subtotal += max(0, $unit_price - $line_disc) * $qty;
            $details[] = [
                'variation_id' => $line['variation_id'],
                'name' => $name,
                'quantity' => $qty * $mult,
                'normal' => round($normal / $mult, 4),
                'paid' => round(($unit_price - $line_disc) / $mult, 4),
                'allowed' => round($allowed / $mult, 4),
            ];
        }

        $cart_money = 0;
        if ((float) $cart_amount > 0) {
            $cart_money = $cart_type == 'percentage' ? $subtotal * (float) $cart_amount / 100 : (float) $cart_amount;
        }
        $default_percent = (float) (session('business.default_sales_discount') ?? 0);
        $cart_allowed = $subtotal * $default_percent / 100;
        $extra += max(0, $cart_money - $cart_allowed);
        $total += $cart_money;

        return [
            'amount' => round($extra, 2),
            'total' => round($total, 2),
            'fingerprint' => $this->fingerprint($lines, $location_id),
            'lines' => $details,
        ];
    }

    /** Extra discount of a posted sale form */
    public function extraForInput(array $input, $business_id)
    {
        // Same price group as SellPosController::store: the shop's default when none is chosen
        $price_group = $input['price_group'] ?? null;
        if (empty($price_group) && ! empty($input['default_price_group'])) {
            $price_group = $input['default_price_group'];
        }
        $input['price_group'] = $price_group;

        return $this->extraDiscount(
            $this->linesFromInput($input),
            $input['discount_type'] ?? 'fixed',
            $this->productUtil->num_uf($input['discount_amount'] ?? 0),
            $business_id,
            $input['location_id'] ?? null,
            $input['contact_id'] ?? null,
            $input['price_group'] ?? null
        );
    }

    /** Extra discount of a saved sale */
    public function extraForTransaction(Transaction $transaction)
    {
        return $this->extraDiscount(
            $this->linesFromTransaction($transaction),
            $transaction->discount_type,
            $transaction->discount_amount,
            $transaction->business_id,
            $transaction->location_id,
            $transaction->contact_id,
            $transaction->selling_price_group_id
        );
    }

    /** Which items, how many: changes to these after approval need a new approval */
    public function fingerprint(array $lines, $location_id)
    {
        $items = [];
        foreach ($lines as $line) {
            $key = (int) $line['variation_id'];
            $items[$key] = ($items[$key] ?? 0) + round((float) $line['quantity'] * ((float) $line['multiplier'] ?: 1), 4);
        }
        ksort($items);

        return sha1($location_id.'|'.json_encode($items));
    }

    public function needsApproval(array $extra)
    {
        return $extra['amount'] > self::TOLERANCE;
    }

    /* ---------- Requests and decisions ------------------------------------------ */

    public function markRequested(Transaction $transaction, array $extra, $reason, $user)
    {
        $transaction->sub_status = self::PENDING;
        $transaction->save();

        activity()
            ->performedOn($transaction)
            ->causedBy($user)
            ->withProperties(['kk_discount' => [
                'state' => 'requested',
                'amount' => $extra['amount'],
                'total' => $extra['total'],
                'fingerprint' => $extra['fingerprint'],
                'lines' => $extra['lines'],
                'reason' => $reason,
                'expires_at' => now()->addMinutes(self::REQUEST_MINUTES)->toDateTimeString(),
            ]])
            ->log('kk_discount_requested');

        $normal_total = 0;
        foreach ($extra['lines'] as $line) {
            $normal_total += (float) $line['normal'] * (float) $line['quantity'];
        }
        $details = $this->alertDetails($transaction) + ['normal_total' => round($normal_total, 2), 'reason' => $reason];
        foreach ($this->approvers($transaction->business_id, $transaction->location_id, $user->id) as $approver) {
            $approver->notify(new DiscountApprovalNotification($transaction, 'requested', $extra['amount'], $user, $details));
        }
    }

    /**
     * Wording of an alert (database notification data), the same in the bell list and in
     * pop-up alerts: [title, body, link, state].
     */
    public function alertText(array $data)
    {
        // Alerts sent before shop and customer were stored: read them from the sale
        if ((! array_key_exists('shop', $data) || ! array_key_exists('customer', $data)) && ! empty($data['transaction_id'])) {
            $transaction = Transaction::with(['contact', 'location'])->find($data['transaction_id']);
            if (! empty($transaction)) {
                $data += $this->alertDetails($transaction);
            }
        }
        $state = $data['state'] ?? 'requested';
        $money = function ($value) {
            return $this->productUtil->num_f((float) $value, true);
        };
        $amount = $money($data['amount'] ?? 0);
        $by = trim((string) ($data['by'] ?? '')) ?: '—';
        $customer = trim((string) ($data['customer'] ?? '')) ?: __('lang_v1.kk_appr_alert_a_customer');
        $note = trim((string) ($data['note'] ?? ''));

        if ($state == 'requested') {
            $title = __('lang_v1.kk_appr_alert_req_title', ['amount' => $amount]);
            $parts = [__('lang_v1.kk_appr_alert_req_who', ['name' => $by, 'shop' => $data['shop'] ?? '—']), $customer];
            if (! empty($data['normal_total']) && (float) $data['normal_total'] > 0) {
                $parts[] = __('lang_v1.kk_appr_alert_req_share', [
                    'percent' => round((float) ($data['amount'] ?? 0) / (float) $data['normal_total'] * 100),
                    'total' => $money($data['normal_total']),
                ]);
            }
            $body = implode(' · ', $parts);
            if (! empty($data['reason'])) {
                $body .= "\n“".trim($data['reason']).'”';
            }
            $link = action([\App\Http\Controllers\DiscountApprovalController::class, 'index']);
        } else {
            if ($state == 'approved') {
                $less = isset($data['requested']) && (float) $data['amount'] + 0.001 < (float) $data['requested'];
                $title = $less
                    ? __('lang_v1.kk_appr_alert_less_title', ['amount' => $amount, 'asked' => $money($data['requested'])])
                    : __('lang_v1.kk_appr_alert_ok_title', ['amount' => $amount]);
                $body = __('lang_v1.kk_appr_alert_ok_body', ['customer' => $customer, 'name' => $by]);
            } else {
                $title = __('lang_v1.kk_appr_alert_no_title');
                $body = __('lang_v1.kk_appr_alert_no_body', ['customer' => $customer, 'name' => $by]);
            }
            if ($note !== '') {
                $body .= "\n“".$note.'”';
            }
            $link = ! empty($data['transaction_id'])
                ? action([\App\Http\Controllers\SellPosController::class, 'edit'], [$data['transaction_id']]).($state == 'approved' ? '?kk_pay=1' : '')
                : action([\App\Http\Controllers\SellPosController::class, 'create']);
        }

        return [$title, $body, $link, $state];
    }

    /** Customer and shop names for the alerts (DiscountApprovalNotification) */
    private function alertDetails(Transaction $transaction)
    {
        $transaction->loadMissing(['contact', 'location']);

        return [
            'customer' => optional($transaction->contact)->name,
            'shop' => optional($transaction->location)->name,
        ];
    }

    /** Latest request or decision entry for a sale */
    public function entry(Transaction $transaction, $description)
    {
        return Activity::where('subject_type', Transaction::class)
            ->where('subject_id', $transaction->id)
            ->where('description', $description)
            ->latest('id')
            ->first();
    }

    public function details($activity)
    {
        return ! empty($activity) ? (array) ($activity->properties['kk_discount'] ?? []) : [];
    }

    /** A pending request nobody answered in time becomes expired */
    public function expireIfStale(Transaction $transaction)
    {
        if ($transaction->sub_status != self::PENDING) {
            return false;
        }
        $request = $this->details($this->entry($transaction, 'kk_discount_requested'));
        if (! empty($request['expires_at']) && now()->gt($request['expires_at'])) {
            Transaction::where('id', $transaction->id)->where('sub_status', self::PENDING)->update(['sub_status' => self::EXPIRED]);
            $transaction->sub_status = self::EXPIRED;

            return true;
        }

        return false;
    }

    /**
     * Approve (optionally for less) or decline. The first answer wins.
     *
     * @return array [ok, message]
     */
    public function decide(Transaction $transaction, $user, $approve, $amount = null, $note = null)
    {
        if ($this->expireIfStale($transaction)) {
            return [false, __('lang_v1.kk_appr_err_expired')];
        }
        if ($transaction->created_by == $user->id) {
            return [false, __('lang_v1.kk_appr_err_own')];
        }
        $request = $this->details($this->entry($transaction, 'kk_discount_requested'));
        if (empty($request)) {
            return [false, __('lang_v1.kk_appr_err_missing')];
        }

        $requested = (float) $request['amount'];
        if ($approve) {
            $amount = is_null($amount) || $amount === '' ? $requested : (float) $amount;
            if ($amount <= 0 || $amount > $requested + 0.001) {
                return [false, __('lang_v1.kk_appr_err_amount')];
            }
        }

        $new_state = $approve ? self::APPROVED : self::DECLINED;
        $won = DB::table('transactions')
            ->where('id', $transaction->id)
            ->where('sub_status', self::PENDING)
            ->update(['sub_status' => $new_state, 'updated_at' => now()]);
        if (! $won) {
            return [false, __('lang_v1.kk_appr_err_taken')];
        }
        $transaction->sub_status = $new_state;

        activity()
            ->performedOn($transaction)
            ->causedBy($user)
            ->withProperties(['kk_discount' => [
                'state' => $approve ? 'approved' : 'declined',
                'requested' => $requested,
                'amount' => $approve ? round($amount, 2) : 0,
                'fingerprint' => $request['fingerprint'] ?? null,
                'note' => $note,
                'expires_at' => $approve ? now()->addMinutes(self::APPROVAL_MINUTES)->toDateTimeString() : null,
            ]])
            ->log($approve ? 'kk_discount_approved' : 'kk_discount_declined');

        $cashier = User::find($transaction->created_by);
        if (! empty($cashier)) {
            $cashier->notify(new DiscountApprovalNotification($transaction, $approve ? 'approved' : 'declined', $approve ? $amount : $requested, $user,
                $this->alertDetails($transaction) + ['requested' => $requested, 'note' => $note]));
        }

        return [true, $approve ? __('lang_v1.kk_appr_done_approved') : __('lang_v1.kk_appr_done_declined')];
    }

    /**
     * May this sale be paid with this discount? Null when yes, otherwise the reason.
     * $transaction is the draft being paid (null for a new sale).
     */
    public function checkPayment(array $extra, $transaction = null)
    {
        if (! $this->needsApproval($extra)) {
            return null;
        }
        // Say why when this sale was asked about before: declined, or the request ran out of time
        if (! empty($transaction) && $transaction->sub_status == self::DECLINED) {
            return __('lang_v1.kk_appr_err_declined');
        }
        if (! empty($transaction) && $transaction->sub_status == self::EXPIRED) {
            return __('lang_v1.kk_appr_err_request_expired');
        }
        if (empty($transaction) || $transaction->sub_status != self::APPROVED) {
            return __('lang_v1.kk_appr_err_needs_approval');
        }
        $approval = $this->details($this->entry($transaction, 'kk_discount_approved'));
        if (empty($approval)) {
            return __('lang_v1.kk_appr_err_needs_approval');
        }
        if (! empty($approval['expires_at']) && now()->gt($approval['expires_at'])) {
            return __('lang_v1.kk_appr_err_approval_expired');
        }
        if (($approval['fingerprint'] ?? null) !== $extra['fingerprint']) {
            return __('lang_v1.kk_appr_err_changed');
        }
        if ($extra['amount'] > (float) $approval['amount'] + self::TOLERANCE) {
            return __('lang_v1.kk_appr_err_more_than_approved', ['amount' => $this->productUtil->num_f($approval['amount'], true)]);
        }

        return null;
    }

    /** After the approved sale is paid, note it in the log */
    public function markUsed(Transaction $transaction, $user)
    {
        activity()
            ->performedOn($transaction)
            ->causedBy($user)
            ->withProperties(['kk_discount' => ['state' => 'used']])
            ->log('kk_discount_used');
    }
}
