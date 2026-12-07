<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Complète les commandes : client, statut, total et adresse de livraison figée,
     * ainsi que le prix unitaire de chaque ligne au moment de la commande.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'user_id')) {
                $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('orders', 'status')) {
                $table->string('status', 30)->default('pending')->after('date')->index();
            }
            if (! Schema::hasColumn('orders', 'total')) {
                $table->decimal('total', 10, 2)->default(0)->after('status');
            }
            if (! Schema::hasColumn('orders', 'shipping_name')) {
                $table->string('shipping_name')->nullable()->after('total');
                $table->string('shipping_phone', 30)->nullable()->after('shipping_name');
                $table->string('shipping_street')->nullable()->after('shipping_phone');
                $table->string('shipping_city', 100)->nullable()->after('shipping_street');
                $table->string('shipping_postal_code', 20)->nullable()->after('shipping_city');
            }
            if (! Schema::hasColumn('orders', 'notes')) {
                $table->text('notes')->nullable()->after('shipping_postal_code');
            }
        });

        Schema::table('order_product', function (Blueprint $table) {
            if (! Schema::hasColumn('order_product', 'unit_price')) {
                $table->decimal('unit_price', 10, 2)->default(0)->after('quantity');
            }
        });
    }

    public function down(): void
    {
        Schema::table('order_product', function (Blueprint $table) {
            if (Schema::hasColumn('order_product', 'unit_price')) {
                $table->dropColumn('unit_price');
            }
        });

        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'user_id')) {
                $table->dropConstrainedForeignId('user_id');
            }
            $table->dropIndex(['status']);
            foreach (['status', 'total', 'shipping_name', 'shipping_phone', 'shipping_street', 'shipping_city', 'shipping_postal_code', 'notes'] as $column) {
                if (Schema::hasColumn('orders', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
