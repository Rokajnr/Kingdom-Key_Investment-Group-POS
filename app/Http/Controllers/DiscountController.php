<?php

namespace App\Http\Controllers;

use App\Brands;
use App\BusinessLocation;
use App\Category;
use App\Discount;
use App\SellingPriceGroup;
use App\Utils\Util;
use App\Variation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class DiscountController extends Controller
{
    /**
     * All Utils instance.
     */
    protected $commonUtil;

    /**
     * Constructor
     *
     * @param  ProductUtils  $product
     * @return void
     */
    public function __construct(Util $commonUtil)
    {
        $this->commonUtil = $commonUtil;
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        if (! auth()->user()->can('discount.access')) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            $business_id = request()->session()->get('user.business_id');

            $discounts = Discount::where('discounts.business_id', $business_id)
                        ->leftjoin('brands as b', 'discounts.brand_id', '=', 'b.id')
                        ->leftjoin('categories as c', 'discounts.category_id', '=', 'c.id')
                        ->leftjoin('business_locations as l', 'discounts.location_id', '=', 'l.id')
                        ->select(['discounts.id', 'discounts.name', 'starts_at', 'ends_at',
                            'priority', 'b.name as brand', 'c.name as category', 'l.name as location', 'discounts.is_active', 'discounts.discount_amount', 'discount_type', ])
                        ->with(['variations', 'variations.product', 'variations.product_variation']);

            $now = \Carbon::now();
            $tax_on_lines = session('business.enable_inline_tax') == 1;
            $util = $this->commonUtil;

            return Datatables::of($discounts)
                ->addColumn(
                    'action',
                    '<div class="btn-group">
                        <button type="button" class="tw-dw-btn tw-dw-btn-xs tw-dw-btn-outline tw-w-max dropdown-toggle" data-toggle="dropdown" aria-expanded="false">@lang("messages.actions")<span class="caret"></span></button>
                        <ul class="dropdown-menu dropdown-menu-right" role="menu">
                            <li><a href="#" role="menuitem" class="btn-modal" data-href="{{action(\'App\Http\Controllers\DiscountController@edit\', [$id])}}" data-container=".discount_modal"><i class="glyphicon glyphicon-edit" aria-hidden="true"></i> @lang("messages.edit")</a></li>
                            @if($is_active != 1)
                                <li><a href="#" role="menuitem" class="activate-discount" data-href="{{action(\'App\Http\Controllers\DiscountController@activate\', [$id])}}"><i class="fa fa-redo" aria-hidden="true"></i> @lang("lang_v1.reactivate")</a></li>
                            @endif
                            <li class="divider" role="separator"></li>
                            <li><a href="#" role="menuitem" class="delete_discount_button text-danger" data-href="{{action(\'App\Http\Controllers\DiscountController@destroy\', [$id])}}"><i class="glyphicon glyphicon-trash" aria-hidden="true"></i> @lang("messages.delete")</a></li>
                        </ul>
                    </div>'
                )
                ->addColumn('row_select', function ($row) {
                    return  '<input type="checkbox" class="row-select" value="'.$row->id.'" aria-label="'.e($row->name).'">';
                })
                ->editColumn('name', function ($row) {
                    return e($row->name);
                })
                ->addColumn('status', function ($row) use ($now, $util) {
                    if ($row->is_active != 1) {
                        return '<span class="label bg-gray">'.__('lang_v1.kk_disc_status_off').'</span>';
                    }
                    if (! empty($row->starts_at) && $row->starts_at->gt($now)) {
                        return '<span class="label bg-info">'.__('lang_v1.kk_disc_status_starts', ['date' => $util->format_date($row->starts_at->toDateTimeString(), true)]).'</span>';
                    }
                    if (! empty($row->ends_at) && $row->ends_at->lt($now)) {
                        return '<span class="label bg-gray">'.__('lang_v1.kk_disc_status_ended').'</span>';
                    }

                    return '<span class="label bg-green">'.__('lang_v1.kk_disc_status_running').'</span>';
                })
                ->editColumn('starts_at', function ($row) use ($util) {
                    $from = ! empty($row->starts_at) ? $util->format_date($row->starts_at->toDateTimeString(), true) : '';
                    $to = ! empty($row->ends_at) ? $util->format_date($row->ends_at->toDateTimeString(), true) : '';

                    return '<span class="kk-disc-when">'.e($from).'<br><span class="text-muted">'.e(__('lang_v1.kk_disc_until', ['date' => $to])).'</span></span>';
                })
                ->editColumn('discount_amount', function ($row) use ($util) {
                    $amount = $row->discount_amount;
                    if ($row->discount_type == 'offer_price') {
                        return '<strong>'.$util->num_f($amount, true).'</strong><br><span class="text-muted">'.__('lang_v1.kk_disc_type_offer_price').'</span>';
                    }
                    if ($row->discount_type == 'percentage') {
                        return '<strong>'.__('lang_v1.kk_disc_percent_off', ['amount' => $util->num_f($amount)]).'</strong>';
                    }

                    return '<strong>'.__('lang_v1.kk_disc_amount_off', ['amount' => $util->num_f($amount, true)]).'</strong>';
                })
                ->addColumn('products', function ($row) use ($util, $tax_on_lines) {
                    $items = [];
                    foreach ($row->variations as $variation) {
                        $line = '<span class="kk-disc-item">'.e($variation->full_name);
                        if ($row->discount_type == 'offer_price') {
                            $normal = $tax_on_lines ? $variation->sell_price_inc_tax : $variation->default_sell_price;
                            $line .= ' <span class="text-muted">'.__('lang_v1.kk_disc_normal_price', ['price' => $util->num_f($normal, true)]).'</span>';
                            if ((float) $normal <= (float) $row->discount_amount) {
                                $line .= ' <span class="label bg-yellow">'.__('lang_v1.kk_disc_offer_not_lower').'</span>';
                            }
                        }
                        $items[] = $line.'</span>';
                    }
                    if (! empty($row->brand)) {
                        $items[] = '<span class="kk-disc-item">'.__('lang_v1.kk_disc_brand', ['name' => e($row->brand)]).'</span>';
                    }
                    if (! empty($row->category)) {
                        $items[] = '<span class="kk-disc-item">'.__('lang_v1.kk_disc_category', ['name' => e($row->category)]).'</span>';
                    }

                    return implode('', $items);
                })
                ->rawColumns(['name', 'status', 'starts_at', 'discount_amount', 'action', 'row_select', 'products'])
                ->make(true);
        }

        return view('discount.index');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        if (! auth()->user()->can('discount.access')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');

        $categories = Category::where('business_id', $business_id)
                            ->where('parent_id', 0)
                            ->pluck('name', 'id');

        $brands = Brands::forDropdown($business_id);

        $locations = BusinessLocation::forDropdown($business_id);

        $price_groups = SellingPriceGroup::forDropdown($business_id);

        return view('discount.create')
                ->with(compact('categories', 'brands', 'locations', 'price_groups'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        if (! auth()->user()->can('discount.access')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $business_id = $request->session()->get('user.business_id');
            [$input, $variation_ids, $error] = $this->discountInput($request, $business_id);
            if ($error) {
                return ['success' => false, 'msg' => $error];
            }

            // One discount per shop: several shops can be picked when adding
            $location_ids = array_filter((array) $request->input('location_ids', [$request->input('location_id')]));
            $allowed = array_keys(BusinessLocation::forDropdown($business_id)->toArray());
            $location_ids = array_values(array_intersect($location_ids, $allowed));
            if (empty($location_ids)) {
                return ['success' => false, 'msg' => __('lang_v1.kk_disc_need_location')];
            }

            DB::beginTransaction();
            foreach ($location_ids as $location_id) {
                $discount = Discount::create(array_merge($input, ['business_id' => $business_id, 'location_id' => $location_id]));
                if (! empty($variation_ids)) {
                    $discount->variations()->sync($variation_ids);
                }
            }
            DB::commit();

            $output = ['success' => true,
                'msg' => __('lang_v1.added_success'),
            ];
        } catch (\Exception $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = ['success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        return $output;
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Discount  $discount
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        if (! auth()->user()->can('discount.access')) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            $business_id = request()->session()->get('user.business_id');

            $discount = Discount::where('business_id', $business_id)
                            ->with(['variations', 'variations.product', 'variations.product_variation'])
                            ->find($id);

            $starts_at = $this->commonUtil->format_date($discount->starts_at->toDateTimeString(), true);
            $ends_at = $this->commonUtil->format_date($discount->ends_at->toDateTimeString(), true);

            $categories = Category::where('business_id', $business_id)
                            ->where('parent_id', 0)
                            ->pluck('name', 'id');

            $brands = Brands::forDropdown($business_id);

            $locations = BusinessLocation::forDropdown($business_id);

            $variations = [];

            foreach ($discount->variations as $variation) {
                $variations[$variation->id] = $variation->full_name;
            }

            $price_groups = SellingPriceGroup::forDropdown($business_id);

            return view('discount.edit')
                ->with(compact('discount', 'starts_at', 'ends_at', 'brands', 'categories', 'locations', 'variations', 'price_groups'));
        }
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Discount  $discount
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        if (! auth()->user()->can('discount.access')) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            try {
                $business_id = $request->session()->get('user.business_id');
                [$input, $variation_ids, $error] = $this->discountInput($request, $business_id);
                if ($error) {
                    return ['success' => false, 'msg' => $error];
                }

                $allowed = array_keys(BusinessLocation::forDropdown($business_id)->toArray());
                if (! in_array($request->input('location_id'), $allowed)) {
                    return ['success' => false, 'msg' => __('lang_v1.kk_disc_need_location')];
                }
                $input['location_id'] = $request->input('location_id');

                $discount = Discount::where('business_id', $business_id)
                            ->findOrFail($id);

                $discount->update($input);

                $discount->variations()->sync($variation_ids ?: []);

                $output = ['success' => true,
                    'msg' => __('lang_v1.updated_success'),
                ];
            } catch (\Exception $e) {
                \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

                $output = ['success' => false,
                    'msg' => __('messages.something_went_wrong'),
                ];
            }

            return $output;
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Discount  $discount
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        if (! auth()->user()->can('discount.access')) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            try {
                $business_id = request()->user()->business_id;

                $discount = Discount::where('business_id', $business_id)->findOrFail($id);
                $discount->delete();

                $output = ['success' => true,
                    'msg' => __('lang_v1.deleted_success'),
                ];
            } catch (\Exception $e) {
                \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

                $output = ['success' => false,
                    'msg' => __('messages.something_went_wrong'),
                ];
            }

            return $output;
        }
    }

    /**
     * Mass deactivates discounts.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function massDeactivate(Request $request)
    {
        if (! auth()->user()->can('discount.access')) {
            abort(403, 'Unauthorized action.');
        }
        try {
            if (! empty($request->input('selected_discounts'))) {
                $business_id = $request->session()->get('user.business_id');

                $selected_discounts = explode(',', $request->input('selected_discounts'));

                DB::beginTransaction();

                Discount::where('business_id', $business_id)
                            ->whereIn('id', $selected_discounts)
                            ->update(['is_active' => 0]);

                DB::commit();
            }

            $output = ['success' => 1,
                'msg' => __('lang_v1.deactivated_success'),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = ['success' => 0,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        return redirect()->back()->with(['status' => $output]);
    }

    /**
     * Activates the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function activate($id)
    {
        if (! auth()->user()->can('discount.access')) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            try {
                $business_id = request()->session()->get('user.business_id');
                Discount::where('id', $id)
                    ->where('business_id', $business_id)
                    ->update(['is_active' => 1]);

                $output = ['success' => true,
                    'msg' => __('lang_v1.updated_success'),
                ];
            } catch (\Exception $e) {
                \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

                $output = ['success' => false,
                    'msg' => __('messages.something_went_wrong'),
                ];
            }

            return $output;
        }
    }
    /**
     * Reads and checks the add/edit discount form. Returns [input, variation ids, error].
     * Types: offer_price (the price the customer pays, products only), fixed (amount off),
     * percentage (% off).
     */
    private function discountInput(Request $request, $business_id)
    {
        $type = $request->input('discount_type');
        $name = trim((string) $request->input('name'));
        if ($name === '') {
            return [null, null, __('lang_v1.kk_disc_need_name')];
        }
        if (! in_array($type, ['offer_price', 'fixed', 'percentage'])) {
            return [null, null, __('lang_v1.kk_disc_need_type')];
        }

        $amount = $this->commonUtil->num_uf($request->input('discount_amount'));
        if ($amount <= 0) {
            return [null, null, __('lang_v1.kk_disc_need_amount')];
        }
        if ($type == 'percentage' && $amount > 100) {
            return [null, null, __('lang_v1.kk_disc_percent_max')];
        }

        $variation_ids = array_values(array_filter((array) $request->input('variation_ids', [])));
        if (! empty($variation_ids)) {
            $variation_ids = Variation::join('products', 'products.id', '=', 'variations.product_id')
                ->where('products.business_id', $business_id)
                ->whereIn('variations.id', $variation_ids)
                ->pluck('variations.id')
                ->all();
        }

        $brand_id = empty($variation_ids) ? ($request->input('brand_id') ?: null) : null;
        $category_id = empty($variation_ids) ? ($request->input('category_id') ?: null) : null;
        if ($type == 'offer_price' && empty($variation_ids)) {
            return [null, null, __('lang_v1.kk_disc_offer_needs_products')];
        }
        if (empty($variation_ids) && empty($brand_id) && empty($category_id)) {
            return [null, null, __('lang_v1.kk_disc_need_target')];
        }

        $starts_at = $request->filled('starts_at') ? $this->commonUtil->uf_date($request->input('starts_at'), true) : null;
        $ends_at = $request->filled('ends_at') ? $this->commonUtil->uf_date($request->input('ends_at'), true) : null;
        if (empty($starts_at) || empty($ends_at)) {
            return [null, null, __('lang_v1.kk_disc_need_dates')];
        }
        if (strtotime($ends_at) <= strtotime($starts_at)) {
            return [null, null, __('lang_v1.kk_disc_end_after_start')];
        }

        $input = [
            'name' => $name,
            'discount_type' => $type,
            'discount_amount' => $amount,
            'brand_id' => $brand_id,
            'category_id' => $category_id,
            'priority' => $request->filled('priority') ? (int) $this->commonUtil->num_uf($request->input('priority')) : 0,
            'spg' => $request->input('spg') ?: null,
            'starts_at' => $starts_at,
            'ends_at' => $ends_at,
            'is_active' => $request->has('is_active') ? 1 : 0,
            'applicable_in_cg' => $request->has('applicable_in_cg') ? 1 : 0,
        ];

        return [$input, $variation_ids, null];
    }
}
