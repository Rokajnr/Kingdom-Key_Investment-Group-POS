<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Counter discount approvals: "requested" goes to every approver for the shop,
 * "approved" / "declined" back to the cashier. Shown by Util::parseNotifications.
 */
class DiscountApprovalNotification extends Notification
{
    use Queueable;

    protected $transaction;

    protected $state;

    protected $amount;

    protected $by;

    /** Details for the wording: customer, shop, normal_total, reason, requested, note */
    protected $extra;

    public function __construct($transaction, $state, $amount, $by, array $extra = [])
    {
        $this->transaction = $transaction;
        $this->state = $state;
        $this->amount = $amount;
        $this->by = $by;
        $this->extra = $extra;
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'transaction_id' => $this->transaction->id,
            'state' => $this->state,
            'amount' => $this->amount,
            'by' => trim(($this->by->first_name ?? '').' '.($this->by->last_name ?? '')),
            'location_id' => $this->transaction->location_id,
        ] + $this->extra;
    }
}
