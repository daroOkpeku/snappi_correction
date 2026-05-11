<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Only add indexes that don't already exist
        $existingIndexes = $this->getExistingIndexes('orders');
        
        if (!in_array('idx_orders_branch_status', $existingIndexes)) {
            Schema::table('orders', function (Blueprint $table) {
                $table->index(['branch_id', 'status'], 'idx_orders_branch_status');
            });
        }

        $orderItemsIndexes = $this->getExistingIndexes('order_items');
        if (!in_array('idx_order_items_order_id', $orderItemsIndexes)) {
            Schema::table('order_items', function (Blueprint $table) {
                $table->index(['order_id'], 'idx_order_items_order_id');
            });
        }
        if (!in_array('idx_order_items_menu_item_id', $orderItemsIndexes)) {
            Schema::table('order_items', function (Blueprint $table) {
                $table->index(['menu_item_id'], 'idx_order_items_menu_item_id');
            });
        }

        $menuItemsIndexes = $this->getExistingIndexes('menu_items');
        if (!in_array('idx_menu_items_category_id', $menuItemsIndexes)) {
            Schema::table('menu_items', function (Blueprint $table) {
                $table->index(['item_category_id'], 'idx_menu_items_category_id');
            });
        }
        if (!in_array('idx_menu_items_branch_available', $menuItemsIndexes)) {
            Schema::table('menu_items', function (Blueprint $table) {
                $table->index(['branch_id', 'is_available'], 'idx_menu_items_branch_available');
            });
        }

        $kotsIndexes = $this->getExistingIndexes('kots');
        if (!in_array('idx_kots_order_id', $kotsIndexes)) {
            Schema::table('kots', function (Blueprint $table) {
                $table->index(['order_id'], 'idx_kots_order_id');
            });
        }
        if (!in_array('idx_kots_status_created_at', $kotsIndexes)) {
            Schema::table('kots', function (Blueprint $table) {
                $table->index(['status', 'created_at'], 'idx_kots_status_created_at');
            });
        }

        $customersIndexes = $this->getExistingIndexes('customers');
        if (!in_array('idx_customers_restaurant_id', $customersIndexes)) {
            Schema::table('customers', function (Blueprint $table) {
                $table->index(['restaurant_id'], 'idx_customers_restaurant_id');
            });
        }
        if (!in_array('idx_customers_email', $customersIndexes)) {
            Schema::table('customers', function (Blueprint $table) {
                $table->index(['email'], 'idx_customers_email');
            });
        }

        $paymentsIndexes = $this->getExistingIndexes('payments');
        if (!in_array('idx_payments_order_id', $paymentsIndexes)) {
            Schema::table('payments', function (Blueprint $table) {
                $table->index(['order_id'], 'idx_payments_order_id');
            });
        }
        if (!in_array('idx_payments_payment_method_created_at', $paymentsIndexes)) {
            Schema::table('payments', function (Blueprint $table) {
                $table->index(['payment_method', 'created_at'], 'idx_payments_payment_method_created_at');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('idx_orders_branch_status');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropIndex('idx_order_items_order_id');
            $table->dropIndex('idx_order_items_menu_item_id');
        });

        Schema::table('menu_items', function (Blueprint $table) {
            $table->dropIndex('idx_menu_items_category_id');
            $table->dropIndex('idx_menu_items_branch_available');
        });

        Schema::table('kots', function (Blueprint $table) {
            $table->dropIndex('idx_kots_order_id');
            $table->dropIndex('idx_kots_status_created_at');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropIndex('idx_customers_restaurant_id');
            $table->dropIndex('idx_customers_email');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex('idx_payments_order_id');
            $table->dropIndex('idx_payments_payment_method_created_at');
        });
    }

    private function getExistingIndexes($table)
    {
        $indexes = DB::select("SHOW INDEX FROM {$table}");
        return array_map(function($index) {
            return $index->Key_name;
        }, $indexes);
    }
};
