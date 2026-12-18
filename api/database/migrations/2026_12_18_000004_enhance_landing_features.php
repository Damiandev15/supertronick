<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('catalog_products', function (Blueprint $table) {
            if (!Schema::hasColumn('catalog_products', 'category')) {
                $table->string('category', 80)->nullable()->after('name');
            }
            if (!Schema::hasColumn('catalog_products', 'badge')) {
                $table->string('badge', 30)->nullable()->after('category'); // NUEVO | MAS_VENDIDO | OFERTA
            }
            if (!Schema::hasColumn('catalog_products', 'old_price')) {
                $table->decimal('old_price', 14, 2)->nullable()->after('price');
            }
        });

        Schema::table('tv_settings', function (Blueprint $table) {
            if (!Schema::hasColumn('tv_settings', 'banners')) {
                $table->json('banners')->nullable()->after('social_links');
            }
            if (!Schema::hasColumn('tv_settings', 'benefits')) {
                $table->json('benefits')->nullable()->after('banners');
            }
            if (!Schema::hasColumn('tv_settings', 'payment_methods')) {
                $table->json('payment_methods')->nullable()->after('benefits');
            }
            if (!Schema::hasColumn('tv_settings', 'about')) {
                $table->json('about')->nullable()->after('payment_methods');
            }
            if (!Schema::hasColumn('tv_settings', 'testimonials')) {
                $table->json('testimonials')->nullable()->after('about');
            }
            if (!Schema::hasColumn('tv_settings', 'maps_embed_url')) {
                $table->text('maps_embed_url')->nullable()->after('testimonials');
            }
        });

        DB::table('tv_settings')->whereNull('banners')->update([
            'banners' => json_encode([
                [
                    'tag' => 'OFERTAS DEL MES',
                    'title' => 'Equipa tu audio con sonido profesional',
                    'subtitle' => 'Descuentos especiales en cornetas, plantas y accesorios seleccionados.',
                    'image_url' => '',
                    'cta_text' => 'Ver Catálogo',
                    'cta_link' => '#catalogo',
                ],
                [
                    'tag' => 'TASA OFICIAL BCV',
                    'title' => 'Precios actualizados en USD y Bolívares',
                    'subtitle' => 'Compra fácil con asesoría directa por WhatsApp y envíos a todo el país.',
                    'image_url' => '',
                    'cta_text' => 'Consultar ahora',
                    'cta_link' => '#ubicacion',
                ],
            ]),
        ]);

        DB::table('tv_settings')->whereNull('benefits')->update([
            'benefits' => json_encode([
                ['icon' => 'ri-shield-check-line', 'title' => 'Garantía Certificada', 'description' => 'Equipos originales con respaldo y garantía directa.'],
                ['icon' => 'ri-truck-line', 'title' => 'Envíos Nacionales', 'description' => 'Entregas en tienda y envíos seguros a todo el país.'],
                ['icon' => 'ri-whatsapp-line', 'title' => 'Asesoría Inmediata', 'description' => 'Atención personalizada para elegir tu equipo ideal.'],
                ['icon' => 'ri-exchange-dollar-line', 'title' => 'USD y Bs. (BCV)', 'description' => 'Precios transparentes convertidos a tasa oficial BCV.'],
            ]),
        ]);

        DB::table('tv_settings')->whereNull('payment_methods')->update([
            'payment_methods' => json_encode([
                ['name' => 'Pago Móvil', 'icon' => 'ri-smartphone-line'],
                ['name' => 'Transferencia Bs.', 'icon' => 'ri-bank-line'],
                ['name' => 'Efectivo USD', 'icon' => 'ri-cash-line'],
                ['name' => 'Zelle', 'icon' => 'ri-send-plane-line'],
                ['name' => 'Binance USDT', 'icon' => 'ri-bit-coin-line'],
            ]),
        ]);

        DB::table('tv_settings')->whereNull('about')->update([
            'about' => json_encode([
                'title' => 'Sobre Supertronick — Elite Sound',
                'description' => 'Somos especialistas en audio profesional, sonido automotriz y tecnología. Trabajamos con marcas originales reconocidas mundialmente, ofreciendo asesoría honesta, precios competitivos y respaldo real en cada compra.',
                'stats' => [
                    ['value' => '10+', 'label' => 'Años de experiencia'],
                    ['value' => '2,500+', 'label' => 'Clientes satisfechos'],
                    ['value' => '100%', 'label' => 'Productos originales'],
                    ['value' => '24/7', 'label' => 'Catálogo en línea'],
                ],
            ]),
        ]);

        DB::table('tv_settings')->whereNull('testimonials')->update([
            'testimonials' => json_encode([
                [
                    'name' => 'Carlos Mendoza',
                    'rating' => 5,
                    'comment' => 'Excelente atención y productos 100% originales. Me asesoraron por WhatsApp y el envío llegó perfecto.',
                ],
                [
                    'name' => 'Andrea Silva',
                    'rating' => 5,
                    'comment' => 'Me encantó poder ver los precios actualizados en Bs. a tasa BCV y consultar disponibilidad al instante.',
                ],
                [
                    'name' => 'Luis Ramírez',
                    'rating' => 5,
                    'comment' => 'Muy buenos precios en equipos de sonido y garantía real. Recomendados totalmente.',
                ],
            ]),
        ]);
    }

    public function down(): void
    {
        Schema::table('catalog_products', function (Blueprint $table) {
            $table->dropColumn(['category', 'badge', 'old_price']);
        });
        Schema::table('tv_settings', function (Blueprint $table) {
            $table->dropColumn(['banners', 'benefits', 'payment_methods', 'about', 'testimonials', 'maps_embed_url']);
        });
    }
};
