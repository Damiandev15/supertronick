<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tv_settings', function (Blueprint $table) {
            if (!Schema::hasColumn('tv_settings', 'brands')) {
                $table->json('brands')->nullable()->after('whatsapp_message');
            }
            if (!Schema::hasColumn('tv_settings', 'faqs')) {
                $table->json('faqs')->nullable()->after('brands');
            }
            if (!Schema::hasColumn('tv_settings', 'social_links')) {
                $table->json('social_links')->nullable()->after('faqs');
            }
        });

        DB::table('tv_settings')->whereNull('brands')->update([
            'brands' => json_encode([
                ['name' => 'JBL', 'logo_url' => ''],
                ['name' => 'Sony', 'logo_url' => ''],
                ['name' => 'Pioneer', 'logo_url' => ''],
                ['name' => 'Samsung', 'logo_url' => ''],
                ['name' => 'LG', 'logo_url' => ''],
                ['name' => 'Yamaha', 'logo_url' => ''],
            ]),
        ]);

        DB::table('tv_settings')->whereNull('faqs')->update([
            'faqs' => json_encode([
                [
                    'question' => '¿Cómo se calculan los precios en Bolívares?',
                    'answer' => 'Todos nuestros precios en Bolívares se actualizan automáticamente tomando la tasa oficial del BCV.',
                ],
                [
                    'question' => '¿Los productos cuentan con garantía?',
                    'answer' => 'Sí, todos nuestros equipos cuentan con garantía. Consulta los términos específicos de cada producto por WhatsApp.',
                ],
                [
                    'question' => '¿Realizan envíos o entregas personales?',
                    'answer' => 'Contamos con entregas en tienda y envíos nacionales. Escríbenos por WhatsApp para coordinar tu pedido.',
                ],
            ]),
        ]);

        DB::table('tv_settings')->whereNull('social_links')->update([
            'social_links' => json_encode([
                'instagram' => '',
                'facebook' => '',
                'tiktok' => '',
                'youtube' => '',
                'twitter' => '',
                'email' => '',
                'address' => '',
                'schedule' => 'Lun - Sáb: 8:30 AM - 6:00 PM',
            ]),
        ]);
    }

    public function down(): void
    {
        Schema::table('tv_settings', function (Blueprint $table) {
            $table->dropColumn(['brands', 'faqs', 'social_links']);
        });
    }
};
