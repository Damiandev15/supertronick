<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_settings', function (Blueprint $table) {
            $table->id();
            $table->decimal('margin_bolivares', 5, 2)->default(30.00);
            $table->decimal('margin_divisas', 5, 2)->default(30.00);
            $table->decimal('iva_cashea', 5, 2)->default(16.00);
            $table->decimal('margin_cashea', 5, 2)->default(30.00);
            $table->timestamps();
        });

        DB::table('accounting_settings')->insert([
            'margin_bolivares' => 30.00,
            'margin_divisas' => 30.00,
            'iva_cashea' => 16.00,
            'margin_cashea' => 30.00,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_settings');
    }
};
