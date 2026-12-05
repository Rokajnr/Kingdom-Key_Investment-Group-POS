<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Utils\PosUtil;
use Illuminate\Http\Request;

/**
 * Read-only JSON surface for the redesigned POS.
 *
 * The first screen load is server-rendered (resources/views/pos/app.blade.php)
 * so these endpoints exist for later dynamic refreshes and integrations.
 * Sale posting is intentionally not exposed until it can reuse the existing
 * SellPosController flow safely.
 */
class PosApiController extends Controller
{
    protected $posUtil;

    public function __construct(PosUtil $posUtil)
    {
        $this->posUtil = $posUtil;
    }

    public function config(Request $request)
    {
        $data = $this->payload($request);

        return response()->json([
            'store' => $data['STORE'],
            'theme' => session('business.theme_color') ?: config('theme_colors.default', 'green'),
            'vat_rate' => $data['VAT_RATE'],
        ]);
    }

    public function theme()
    {
        return response()->json([
            'theme' => session('business.theme_color') ?: config('theme_colors.default', 'green'),
        ]);
    }

    public function products(Request $request)
    {
        $data = $this->payload($request);
        $products = collect($data['PRODUCTS']);

        if ($request->filled('category') && $request->category !== 'all') {
            $products = $products->where('cat', $request->category);
        }

        if ($request->filled('search')) {
            $term = mb_strtolower($request->search);
            $products = $products->filter(function ($product) use ($term) {
                return mb_strpos(mb_strtolower($product['name'] . ' ' . $product['sku'] . ' ' . $product['note']), $term) !== false;
            });
        }

        if ($request->filled('stock')) {
            $products = $products->filter(function ($product) use ($request) {
                if ($request->stock === 'low') {
                    return $product['stock'] > 0 && $product['stock'] <= $product['lowAt'];
                }
                if ($request->stock === 'out') {
                    return $product['stock'] <= 0;
                }

                return true;
            });
        }

        return response()->json([
            'data' => $products->values(),
            'total' => $products->count(),
        ]);
    }

    public function categories(Request $request)
    {
        return response()->json($this->payload($request)['CATEGORIES']);
    }

    public function customers(Request $request)
    {
        $data = $this->payload($request);
        $customers = collect($data['CUSTOMERS']);

        if ($request->filled('search')) {
            $term = mb_strtolower($request->search);
            $customers = $customers->filter(function ($customer) use ($term) {
                return mb_strpos(mb_strtolower($customer['name'] . ' ' . $customer['phone']), $term) !== false;
            });
        }

        return response()->json($customers->values());
    }

    public function recentOrders(Request $request)
    {
        return response()->json($this->payload($request)['SEED_ORDERS']);
    }

    public function dashboard(Request $request)
    {
        return response()->json($this->payload($request)['DASHBOARD']);
    }

    protected function payload(Request $request)
    {
        $user = $request->user();

        // Same gate as the /pos/app screen these routes feed.
        if (! config('constants.pos_redesign_enabled', true)) {
            abort(404);
        }
        if (! $user->can('superadmin') && ! $user->can('sell.create')) {
            abort(403, 'Unauthorized action.');
        }
        $businessId = $request->session()->get('user.business_id');

        return $this->posUtil->build($businessId, $user->id, $user->name);
    }
}
