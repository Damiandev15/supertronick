<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('currency_settings')) {
            Schema::create('currency_settings', function (Blueprint $table) {
                $table->id();
                $table->string('base_currency', 10)->default('USD'); // USD | VES
                $table->string('secondary_currency', 10)->default('VES'); // VES | USD
                $table->decimal('bcv_rate', 14, 4)->default(1);
                $table->decimal('manual_rate', 14, 4)->nullable();
                $table->boolean('auto_bcv')->default(true);
                $table->timestamp('last_synced_at')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
            });

            DB::table('currency_settings')->insert([
                'base_currency' => 'USD',
                'secondary_currency' => 'VES',
                'bcv_rate' => 1,
                'auto_bcv' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (!Schema::hasTable('catalog_products')) {
            Schema::create('catalog_products', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->text('description')->nullable();
                $table->string('image')->nullable();
                $table->integer('stock')->default(0);
                $table->decimal('price', 14, 2)->default(0);
                $table->string('currency', 10)->default('USD'); // USD | VES
                $table->boolean('show_on_landing')->default(true);
                $table->boolean('show_on_tv')->default(false);
                $table->integer('tv_order')->default(0);
                $table->smallInteger('state')->default(1);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('tv_settings')) {
            Schema::create('tv_settings', function (Blueprint $table) {
                $table->id();
                $table->integer('interval_seconds')->default(10);
                $table->string('title')->default('Supertronick');
                $table->string('subtitle')->nullable()->default('Elite Sound — Catálogo Destacado');
                $table->boolean('show_stock')->default(true);
                $table->boolean('show_both_currencies')->default(true);
                $table->timestamps();
            });

            DB::table('tv_settings')->insert([
                'interval_seconds' => 10,
                'title' => 'Supertronick',
                'subtitle' => 'Elite Sound — Catálogo Destacado',
                'show_stock' => true,
                'show_both_currencies' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tv_settings');
        Schema::dropIfExists('catalog_products');
        Schema::dropIfExists('currency_settings');
    }
};
