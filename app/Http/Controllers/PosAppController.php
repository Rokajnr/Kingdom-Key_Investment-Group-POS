<?php

namespace App\Http\Controllers;

use App\Events\SellCreatedOrModified;
use App\User;
use App\Utils\CashRegisterUtil;
use App\Utils\PosSaleException;
use App\Utils\PosSaleUtil;
use App\Utils\PosUtil;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;

class PosAppController extends Controller
{
    protected $posUtil;

    public function __construct(PosUtil $posUtil)
    {
        $this->posUtil = $posUtil;
    }

    /**
     * New Kingdom Key POS screen. Renders the audited prototype shell and
     * injects real UltimatePOS data for products, customers, orders and the
     * dashboard.
     */
    public function index(Request $request)
    {
        if (! config('constants.pos_redesign_enabled', true)) {
            abort(404);
        }

        $user = $request->user();

        if (! $user || (! $user->can('superadmin') && ! $user->can('sell.create'))) {
            abort(403, 'Unauthorized action.');
        }

        $businessId = $request->session()->get('user.business_id');
        $posData = $this->posUtil->build($businessId, $user->id, $user->name);

        if (empty($posData['PRODUCTS']) && empty($posData['STORE']['branch'])) {
            abort(404, 'No POS location is configured for this business.');
        }

        $themeColorMap = config('theme_colors.colors');
        $themeColor = session('business.theme_color') ?: config('theme_colors.default', 'green');

        if (! isset($themeColorMap[$themeColor])) {
            $themeColor = config('theme_colors.default', 'green');
        }

        return view('pos.app', [
            'posData' => $posData,
            'themeColor' => $themeColor,
            'themeColors' => $themeColorMap[$themeColor],
        ]);
    }

    /**
     * Record a sale from the POS screen.
     *
     * The cart is converted into the classic POS form input and handed to
     * SellPosController::store, so invoice numbering, stock, cash register,
     * credit limits, accounting and notifications all run exactly as they do
     * for a sale from the classic POS screen.
     */
    public function storeSale(Request $request, PosSaleUtil $saleUtil, CashRegisterUtil $cashRegisterUtil)
    {
        if (! config('constants.pos_redesign_enabled', true)) {
            abort(404);
        }

        $user = $request->user();
        if (! $user->can('superadmin') && ! $user->can('sell.create')) {
            return $this->saleError('You do not have permission to record sales.', 403);
        }

        $sale = $request->validate([
            'customer_id' => 'nullable',
            'method' => 'required|in:cash,card,mobile,credit',
            'items' => 'required|array|min:1|max:200',
            'items.*.id' => 'required|integer',
            'items.*.qty' => 'required|numeric|min:0.0001',
            'cash_received' => 'nullable|numeric|min:0',
            'reference' => 'nullable|string|max:100',
            'provider' => 'nullable|string|max:50',
            'phone' => 'nullable|string|max:30',
            'expected_total' => 'nullable|numeric',
        ]);

        // The classic POS sends the cashier to open a register first.
        if ($cashRegisterUtil->countOpenedRegister() == 0) {
            return $this->saleError('Open a cash register before recording sales.', 409, [
                'open_register_url' => action([CashRegisterController::class, 'create']),
            ]);
        }

        $businessId = $request->session()->get('user.business_id');
        $location = $this->posUtil->getLocation($businessId, $user->id);

        if (empty($location) || ! User::can_access_this_location($location->id, $businessId)) {
            return $this->saleError('You do not have access to this store location.', 403);
        }

        try {
            $built = $saleUtil->buildInput($businessId, $location, $sale);
        } catch (PosSaleException $e) {
            return $this->saleError($e->getMessage(), 422);
        }

        // SellPosController::store does not return the new sale, so pick it
        // up from the event it fires after committing.
        $created = null;
        Event::listen(SellCreatedOrModified::class, function ($event) use (&$created) {
            $created = $event->transaction;
        });

        $request->replace($built['input']);
        $result = app(SellPosController::class)->store($request);

        if (! is_array($result)) {
            // A redirect means a check inside store() failed (for example the
            // subscription quota), which is a page the screen cannot show.
            return $this->saleError('UltimatePOS could not record this sale. Try it from the classic POS screen to see why.', 422);
        }

        if (empty($result['success']) || empty($created)) {
            return $this->saleError(strip_tags($result['msg'] ?? 'UltimatePOS could not record this sale.'), 422);
        }

        $created->refresh();

        return response()->json([
            'success' => true,
            'msg' => strip_tags($result['msg'] ?? 'Sale recorded.'),
            'sale' => [
                'id' => $created->id,
                'invoice_no' => $created->invoice_no,
                'date' => \Carbon\Carbon::parse($created->transaction_date)->toIso8601String(),
                'total' => (float) $created->final_total,
                'payment_status' => $created->payment_status,
                'contact_id' => $created->contact_id,
            ],
        ]);
    }

    protected function saleError($message, $status, array $extra = [])
    {
        return response()->json(array_merge(['success' => false, 'msg' => $message], $extra), $status);
    }
}
