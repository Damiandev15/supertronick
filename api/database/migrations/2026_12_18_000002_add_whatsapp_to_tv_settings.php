<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tv_settings', function (Blueprint $table) {
            if (!Schema::hasColumn('tv_settings', 'whatsapp_number')) {
                $table->string('whatsapp_number', 30)->nullable()->after('show_both_currencies');
            }
            if (!Schema::hasColumn('tv_settings', 'whatsapp_message')) {
                $table->string('whatsapp_message', 255)->nullable()->default('Hola, estoy interesado en sus productos de Supertronick.')->after('whatsapp_number');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tv_settings', function (Blueprint $table) {
            $table->dropColumn(['whatsapp_number', 'whatsapp_message']);
        });
    }
};
