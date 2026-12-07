<?php

namespace App\Http\Controllers;

use App\Transaction;
use App\Utils\DiscountApprovalUtil;
use Illuminate\Http\Request;

/**
 * Counter discount approvals: the approvers' page and the cashier's "waiting for
 * approval" list on the POS. Rules and storage: App\Utils\DiscountApprovalUtil.
 */
class DiscountApprovalController extends Controller
{
    protected $approvalUtil;

    public function __construct(DiscountApprovalUtil $approvalUtil)
    {
        $this->approvalUtil = $approvalUtil;
    }

    /** Sales of this business in the shops the user may see */
    private function query()
    {
        $business_id = request()->session()->get('user.business_id');
        $query = Transaction::where('business_id', $business_id)
            ->where('type', 'sell')
            ->where('status', 'draft');

        $permitted = auth()->user()->permitted_locations();
        if ($permitted != 'all') {
            $query->whereIn('location_id', $permitted);
        }

        return $query;
    }

    /**
     * Approvers' page. With ?partial=1 only the list (the page refreshes it every 15s).
     * Filters (query string): location_id, cashier, sort (oldest | biggest), history (1 | 7 days),
     * outcome (approved | declined | expired).
     */
    public function index()
    {
        if (! $this->approvalUtil->canApprove()) {
            abort(403, 'Unauthorized action.');
        }
        $business_id = request()->session()->get('user.business_id');
        $filters = [
            'location_id' => request()->input('location_id'),
            'cashier' => request()->input('cashier'),
            'sort' => request()->input('sort') == 'biggest' ? 'biggest' : 'oldest',
            'history' => request()->input('history') == '7' ? 7 : 1,
            'outcome' => in_array(request()->input('outcome'), ['approved', 'declined', 'expired']) ? request()->input('outcome') : null,
        ];
        $filtered = function ($query) use ($filters) {
            if (! empty($filters['location_id'])) {
                $query->where('location_id', $filters['location_id']);
            }
            if (! empty($filters['cashier'])) {
                $query->where('created_by', $filters['cashier']);
            }

            return $query;
        };

        $pending = $filtered($this->query())
            ->where('sub_status', DiscountApprovalUtil::PENDING)
            ->with(['location', 'contact', 'sales_person'])
            ->orderBy('id')
            ->get();
        foreach ($pending as $key => $transaction) {
            if ($this->approvalUtil->expireIfStale($transaction)) {
                $pending->forget($key);
            }
        }

        $answered = $filtered($this->query())
            ->whereIn('sub_status', $filters['outcome'] ? ['discount_'.$filters['outcome']] : [DiscountApprovalUtil::APPROVED, DiscountApprovalUtil::DECLINED, DiscountApprovalUtil::EXPIRED])
            ->where('updated_at', '>=', $filters['history'] == 7 ? now()->subDays(7) : now()->subDay())
            ->with(['location', 'contact', 'sales_person'])
            ->orderByDesc('updated_at')
            ->limit($filters['history'] == 7 ? 60 : 30)
            ->get();

        $waiting = [];
        foreach ($pending as $transaction) {
            $waiting[] = $this->card($transaction);
        }
        if ($filters['sort'] == 'biggest') {
            usort($waiting, function ($a, $b) {
                return ((float) ($b['request']['amount'] ?? 0)) <=> ((float) ($a['request']['amount'] ?? 0));
            });
        }
        $cards = $waiting;
        foreach ($answered as $transaction) {
            $cards[] = $this->card($transaction);
        }

        if (request()->input('partial')) {
            return view('discount_approval.partials.list')->with([
                'cards' => $cards,
                'pending_count' => $pending->count(),
                'filters' => $filters,
            ]);
        }

        return view('discount_approval.index')->with([
            'cards' => $cards,
            'pending_count' => $pending->count(),
            'filters' => $filters,
            'locations' => \App\BusinessLocation::forDropdown($business_id),
            'cashiers' => \App\User::forDropdown($business_id, false, false, false, true),
        ]);
    }

    private function card(Transaction $transaction)
    {
        $request_entry = $this->approvalUtil->entry($transaction, 'kk_discount_requested');
        $request = $this->approvalUtil->details($request_entry);
        $decision_entry = null;
        if ($transaction->sub_status == DiscountApprovalUtil::APPROVED) {
            $decision_entry = $this->approvalUtil->entry($transaction, 'kk_discount_approved');
        } elseif ($transaction->sub_status == DiscountApprovalUtil::DECLINED) {
            $decision_entry = $this->approvalUtil->entry($transaction, 'kk_discount_declined');
        }
        $decision = $this->approvalUtil->details($decision_entry);
        $person = function ($user) {
            return $user ? trim($user->first_name.' '.$user->last_name) : '';
        };

        return [
            'transaction' => $transaction,
            'state' => $transaction->sub_status,
            'request' => $request,
            'requested_at' => optional($request_entry)->created_at,
            'cashier' => $person($transaction->sales_person),
            'own' => $transaction->created_by == auth()->id(),
            'decision' => $decision,
            'decided_by' => $person(optional($decision_entry)->causer),
            'decided_at' => optional($decision_entry)->created_at,
        ];
    }

    /** Approve (optionally for less) or decline */
    public function decide(Request $request, $id)
    {
        if (! $this->approvalUtil->canApprove()) {
            abort(403, 'Unauthorized action.');
        }

        $transaction = $this->query()->findOrFail($id);
        $approve = $request->input('decision') == 'approve';
        $amount = $request->filled('amount') ? $this->approvalUtil_num($request->input('amount')) : null;
        $note = trim((string) $request->input('note')) ?: null;

        [$ok, $msg] = $this->approvalUtil->decide($transaction, auth()->user(), $approve, $amount, $note);

        return ['success' => $ok ? 1 : 0, 'msg' => $msg];
    }

    private function approvalUtil_num($value)
    {
        return app(\App\Utils\Util::class)->num_uf($value);
    }

    /**
     * The cashier's requests from the last day, for the POS "waiting for approval" list.
     */
    public function mine()
    {
        $transactions = $this->query()
            ->where('created_by', auth()->id())
            ->whereIn('sub_status', [DiscountApprovalUtil::PENDING, DiscountApprovalUtil::APPROVED, DiscountApprovalUtil::DECLINED, DiscountApprovalUtil::EXPIRED])
            ->where('updated_at', '>=', now()->subDay())
            ->with(['contact'])
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        $util = app(\App\Utils\Util::class);
        $items = [];
        foreach ($transactions as $transaction) {
            $this->approvalUtil->expireIfStale($transaction);
            $card = $this->card($transaction);
            $state = str_replace('discount_', '', $transaction->sub_status);
            $less = $state == 'approved' && (float) ($card['decision']['amount'] ?? 0) + 0.001 < (float) ($card['request']['amount'] ?? 0);
            // An approval older than its hour shows as run out (the sale keeps its approved state)
            $ran_out = $state == 'approved' && ! empty($card['decision']['expires_at']) && now()->gt($card['decision']['expires_at']);
            if ($ran_out) {
                $state = 'expired';
                $less = false;
            }
            $items[] = [
                'id' => $transaction->id,
                'state' => $state,
                'state_label' => $ran_out ? __('lang_v1.kk_appr_state_ran_out') : ($less ? __('lang_v1.kk_appr_state_less') : __('lang_v1.kk_appr_state_'.$state)),
                'ran_out' => $ran_out,
                'customer' => optional($transaction->contact)->name,
                'total' => $util->num_f($transaction->final_total, true),
                'asked' => $util->num_f($card['request']['amount'] ?? 0, true),
                'approved' => $state == 'approved' ? $util->num_f($card['decision']['amount'] ?? 0, true) : null,
                'approved_less' => $less,
                'by' => $card['decided_by'],
                'note' => $card['decision']['note'] ?? null,
                'at' => optional($card['requested_at'])->diffForHumans(),
                // An approved sale opens straight on the payment screen (kk_approval, ?kk_pay=1); approved for less: the discount is lowered first
                'open_url' => action([SellPosController::class, 'edit'], [$transaction->id]).($state == 'approved' && ! $less ? '?kk_pay=1' : ''),
            ];
        }

        return ['items' => $items];
    }

    /**
     * New discount alerts for this user (unread, last 30 minutes), for pop-up alerts on any
     * page (layouts.partials.kk_alerts). Reading them here does not mark them read.
     */
    public function alerts()
    {
        $user = auth()->user();
        $items = [];
        foreach ($user->unreadNotifications()
            ->where('type', \App\Notifications\DiscountApprovalNotification::class)
            ->where('created_at', '>=', now()->subMinutes(30))
            ->orderBy('created_at')
            ->limit(10)
            ->get() as $notification) {
            [$title, $body, $link, $state] = $this->approvalUtil->alertText((array) $notification->data);
            $items[] = [
                'id' => $notification->id,
                'title' => $title,
                'body' => $body,
                'link' => $link,
                'state' => $state,
            ];
        }

        return ['items' => $items, 'unread' => $user->unreadNotifications()->count()];
    }

    /**
     * For the POS before taking payment: does this cart's discount need approval?
     * Also, on an approved draft, how much was approved.
     */
    public function check(Request $request)
    {
        if ($this->approvalUtil->canApprove()) {
            return ['needs_approval' => 0];
        }
        $business_id = $request->session()->get('user.business_id');
        $input = $request->except('_token');
        $extra = $this->approvalUtil->extraForInput($input, $business_id);

        $transaction = null;
        if ($request->filled('kk_transaction_id')) {
            $transaction = $this->query()->find($request->input('kk_transaction_id'));
            if (! empty($transaction)) {
                $extra = $this->approvalUtil->extraForInput(array_merge($input, ['location_id' => $transaction->location_id]), $business_id);
            }
        }

        $error = $this->approvalUtil->checkPayment($extra, $transaction);

        return [
            'needs_approval' => $error ? 1 : 0,
            'msg' => $error,
            'amount' => app(\App\Utils\Util::class)->num_f($extra['amount'], true),
            'can_request' => empty($transaction) || $transaction->sub_status != DiscountApprovalUtil::PENDING ? 1 : 0,
        ];
    }
}
