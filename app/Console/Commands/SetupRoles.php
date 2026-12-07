<?php

namespace App\Console\Commands;

use App\Business;
use App\SellingPriceGroup;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Creates the standard roles (docs/roles-and-permissions.md) for a business, the same way
 * User management › Roles › Add role saves them. No migrations, nothing else changes.
 *
 *   php artisan kk:roles                     list the businesses
 *   php artisan kk:roles 1 --dry-run         show what would change for business 1
 *   php artisan kk:roles 1                   create the roles that don't exist yet
 *   php artisan kk:roles 1 --update          also set existing roles to exactly this list
 *   php artisan kk:roles 1 --only=Cashier    one role (or several: --only=Cashier,Manager)
 *
 * Admin is never touched. Cashier without "Edit POS sell" relies on
 * SellPosController::canEditOwnDraft (reopen own drafts, resume own suspended sales).
 */
class SetupRoles extends Command
{
    protected $signature = 'kk:roles {business_id? : The business to set up}
        {--update : Also replace the permissions of roles that already exist}
        {--only= : Comma-separated role names to set up (default: all)}
        {--dry-run : Show what would change and save nothing}';

    protected $description = 'Create the standard Manager, Cashier, Storekeeper, Accountant and Auditor roles for a business';

    /** The roles; keep in step with docs/roles-and-permissions.md */
    public static function roles()
    {
        $reports_all = ['purchase_n_sell_report.view', 'tax_report.view', 'contacts_report.view', 'expense_report.view',
            'profit_loss_report.view', 'stock_report.view', 'trending_product_report.view', 'register_report.view',
            'sales_representative.view', 'view_product_stock_value', ];

        return [
            'Manager' => [
                'price_groups' => true,
                'permissions' => array_merge([
                    'view_export_buttons', 'send_payment_received_notification', 'send_payment_reminder_notification',
                    'user.view',
                    'supplier.view', 'supplier.create', 'supplier.update',
                    'customer.view', 'customer_irrespective_of_sell', 'customer.create', 'customer.update',
                    'product.view', 'product.create', 'product.update', 'product.opening_stock', 'view_purchase_price',
                    'purchase.view', 'purchase.create', 'purchase.update', 'purchase.payments', 'purchase.update_status',
                    'stock_adjustment.view', 'stock_adjustment.create', 'stock_adjustment.update',
                    'stock_transfer.view', 'stock_transfer.create', 'stock_transfer.update',
                    'purchase_requisition.view_all', 'purchase_requisition.create',
                    'purchase_order.view_all', 'purchase_order.create', 'purchase_order.update',
                    'sell.view', 'sell.create', 'sell.update', 'edit_product_price_from_pos_screen',
                    'edit_product_discount_from_pos_screen', 'discount.approve', 'edit_pos_payment', 'print_invoice',
                    'direct_sell.view', 'direct_sell.access', 'direct_sell.update', 'sell.payments', 'edit_sell_payment',
                    'edit_product_price_from_sale_screen', 'edit_product_discount_from_sale_screen', 'discount.access',
                    'access_sell_return',
                    'so.view_all', 'so.create', 'so.update',
                    'draft.view_all', 'draft.update', 'draft.delete',
                    'quotation.view_all', 'quotation.update', 'quotation.delete',
                    'access_shipping',
                    'view_cash_register', 'close_cash_register',
                    'brand.view', 'brand.create', 'brand.update', 'unit.view', 'unit.create', 'unit.update',
                    'category.view', 'category.create', 'category.update', 'tax_rate.view',
                    'barcode_settings.access', 'access_printers',
                    'all_expense.access', 'expense.add', 'expense.edit',
                    'dashboard.data', 'account.access', 'access_default_selling_price',
                ], array_values(array_diff($reports_all, ['profit_loss_report.view']))),
            ],
            'Cashier' => [
                'price_groups' => false,
                'permissions' => [
                    'customer.view', 'customer_irrespective_of_sell', 'customer.create',
                    'product.view',
                    'sell.view', 'sell.create', 'edit_product_discount_from_pos_screen', 'print_invoice',
                    'disable_draft', 'disable_credit_sale',
                    'view_own_sell_only',
                    'draft.view_own', 'draft.update',
                    'quotation.view_own', 'quotation.update',
                    'view_cash_register', 'close_cash_register',
                    'access_default_selling_price',
                ],
            ],
            'Storekeeper' => [
                'price_groups' => false,
                'permissions' => [
                    'supplier.view',
                    'product.view', 'product.create', 'product.update', 'product.opening_stock', 'view_purchase_price',
                    'purchase.view', 'purchase.create', 'purchase.update', 'purchase.update_status',
                    'stock_adjustment.view', 'stock_adjustment.create', 'stock_adjustment.update',
                    'stock_transfer.view', 'stock_transfer.create', 'stock_transfer.update',
                    'purchase_requisition.view_all', 'purchase_requisition.create',
                    'purchase_order.view_all', 'purchase_order.create',
                    'brand.view', 'brand.create', 'brand.update', 'unit.view', 'unit.create', 'unit.update',
                    'category.view', 'category.create', 'category.update',
                    'stock_report.view', 'trending_product_report.view',
                    'barcode_settings.access', 'access_default_selling_price',
                ],
            ],
            'Accountant' => [
                'price_groups' => false,
                'permissions' => array_merge([
                    'view_export_buttons', 'send_payment_received_notification', 'send_payment_reminder_notification',
                    'supplier.view', 'customer.view', 'customer_irrespective_of_sell',
                    'product.view', 'view_purchase_price',
                    'purchase.view', 'purchase.payments', 'edit_purchase_payment', 'delete_purchase_payment',
                    'stock_adjustment.view', 'stock_transfer.view',
                    'sell.view', 'direct_sell.view', 'sell.payments', 'edit_sell_payment', 'delete_sell_payment',
                    'access_sell_return', 'view_cash_register', 'tax_rate.view',
                    'all_expense.access', 'expense.add', 'expense.edit', 'expense.delete',
                    'dashboard.data', 'account.access', 'edit_account_transaction', 'delete_account_transaction',
                    'access_default_selling_price',
                ], $reports_all),
            ],
            'Auditor' => [
                'price_groups' => false,
                'permissions' => array_merge([
                    'view_export_buttons', 'user.view', 'supplier.view', 'customer.view', 'customer_irrespective_of_sell',
                    'product.view', 'view_purchase_price', 'purchase.view', 'stock_adjustment.view', 'stock_transfer.view',
                    'purchase_requisition.view_all', 'purchase_order.view_all',
                    'sell.view', 'direct_sell.view', 'so.view_all', 'draft.view_all', 'quotation.view_all',
                    'access_shipping', 'view_cash_register', 'all_expense.access', 'dashboard.data',
                    'access_default_selling_price',
                ], $reports_all),
            ],
        ];
    }

    public function handle()
    {
        $business_id = $this->argument('business_id');
        if (empty($business_id)) {
            $this->info('Businesses on this system (run again with the id):');
            $this->table(['id', 'name'], Business::orderBy('id')->get(['id', 'name'])->toArray());

            return 0;
        }
        $business = Business::find($business_id);
        if (empty($business)) {
            $this->error("No business with id {$business_id}.");

            return 1;
        }

        $roles = self::roles();
        if ($this->option('only')) {
            $only = array_map('trim', explode(',', $this->option('only')));
            $unknown = array_diff($only, array_keys($roles));
            if ($unknown) {
                $this->error('Unknown role(s): '.implode(', ', $unknown).'. Known: '.implode(', ', array_keys($roles)));

                return 1;
            }
            $roles = array_intersect_key($roles, array_flip($only));
        }

        $dry = (bool) $this->option('dry-run');
        $update = (bool) $this->option('update');
        $price_groups = SellingPriceGroup::where('business_id', $business->id)->pluck('id')
            ->map(fn ($id) => 'selling_price_group.'.$id)->all();

        $this->info(($dry ? '[dry run] ' : '')."Business {$business->id}: {$business->name}");

        $rows = [];
        DB::beginTransaction();
        try {
            foreach ($roles as $name => $def) {
                $permissions = array_values(array_unique(array_merge(
                    $def['permissions'],
                    $def['price_groups'] ? $price_groups : []
                )));
                $role = Role::where('business_id', $business->id)->where('name', $name.'#'.$business->id)->first();

                if (empty($role)) {
                    $rows[] = [$name, 'create', count($permissions), '', ''];
                    if (! $dry) {
                        $this->createPermissions($permissions);
                        $role = Role::create(['name' => $name.'#'.$business->id, 'business_id' => $business->id, 'is_service_staff' => 0]);
                        $role->syncPermissions($permissions);
                    }

                    continue;
                }

                $current = $role->permissions()->pluck('name')->all();
                $add = array_diff($permissions, $current);
                $remove = array_diff($current, $permissions);
                $users = DB::table('model_has_roles')->where('role_id', $role->id)->count();
                if (! $add && ! $remove) {
                    $rows[] = [$name, 'already right', count($permissions), '', ''];

                    continue;
                }
                $rows[] = [$name, $update ? 'update ('.$users.' user'.($users == 1 ? '' : 's').')' : 'exists, differs (use --update)', count($permissions),
                    $add ? '+ '.implode(', ', $add) : '', $remove ? '- '.implode(', ', $remove) : '', ];
                if ($update && ! $dry) {
                    $this->createPermissions($permissions);
                    $role->syncPermissions($permissions);
                }
            }
            $dry ? DB::rollBack() : DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            $this->error($e->getMessage());

            return 1;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->table(['Role', 'Action', 'Permissions', 'Adds', 'Removes'], $rows);
        if ($dry) {
            $this->comment('Nothing was saved. Run again without --dry-run to apply.');
        }

        return 0;
    }

    private function createPermissions(array $permissions)
    {
        $existing = Permission::whereIn('name', $permissions)->pluck('name')->all();
        foreach (array_diff($permissions, $existing) as $name) {
            Permission::create(['name' => $name, 'guard_name' => 'web']);
        }
    }
}
