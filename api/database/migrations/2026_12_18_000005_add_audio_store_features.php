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
            if (!Schema::hasColumn('catalog_products', 'product_id')) {
                $table->unsignedBigInteger('product_id')->nullable()->after('id');
            }
            if (!Schema::hasColumn('catalog_products', 'brand')) {
                $table->string('brand', 80)->nullable()->after('category');
            }
            if (!Schema::hasColumn('catalog_products', 'model')) {
                $table->string('model', 100)->nullable()->after('brand');
            }
            if (!Schema::hasColumn('catalog_products', 'specs')) {
                $table->json('specs')->nullable()->after('description');
            }
        });

        Schema::table('tv_settings', function (Blueprint $table) {
            if (!Schema::hasColumn('tv_settings', 'combos')) {
                $table->json('combos')->nullable()->after('maps_embed_url');
            }
            if (!Schema::hasColumn('tv_settings', 'gallery')) {
                $table->json('gallery')->nullable()->after('combos');
            }
        });

        if (!Schema::hasTable('product_warranties')) {
            Schema::create('product_warranties', function (Blueprint $table) {
                $table->id();
                $table->string('product_name');
                $table->string('serial_number', 120)->index();
                $table->string('client_name');
                $table->string('client_phone', 40)->nullable();
                $table->string('sale_ref', 80)->nullable();
                $table->date('purchase_date');
                $table->integer('warranty_months')->default(6);
                $table->date('expires_at');
                $table->string('status', 30)->default('activa'); // activa | reclamo | vencida | finalizada
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('service_orders')) {
            Schema::create('service_orders', function (Blueprint $table) {
                $table->id();
                $table->string('client_name');
                $table->string('client_phone', 40)->nullable();
                $table->string('equipment');
                $table->text('issue_or_work');
                $table->string('technician', 120)->nullable();
                $table->string('status', 30)->default('recibido'); // recibido | en_proceso | listo | entregado
                $table->decimal('labor_cost', 14, 2)->default(0);
                $table->decimal('parts_cost', 14, 2)->default(0);
                $table->string('currency', 10)->default('USD');
                $table->text('notes')->nullable();
                $table->timestamp('delivered_at')->nullable();
                $table->timestamps();
            });
        }

        DB::table('tv_settings')->whereNull('combos')->update([
            'combos' => json_encode([
                [
                    'name' => 'Kit Básico Car Audio',
                    'description' => 'Ideal para mejorar el sonido de tu vehículo con excelente pegada y claridad.',
                    'items' => '1 Planta 4 canales + 1 Par de medios 6.5" + Kit de cableado calibre 8',
                    'price' => 180,
                    'old_price' => 220,
                    'currency' => 'USD',
                    'image_url' => '',
                ],
                [
                    'name' => 'Combo Potencia Elite',
                    'description' => 'Máxima potencia y graves profundos listos para instalar.',
                    'items' => '1 Planta monoblock + 1 Bajo 12" doble bobina + Cajón porteado + Cableado calibre 4',
                    'price' => 340,
                    'old_price' => 410,
                    'currency' => 'USD',
                    'image_url' => '',
                ],
            ]),
        ]);

        DB::table('tv_settings')->whereNull('gallery')->update([
            'gallery' => json_encode([]),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('service_orders');
        Schema::dropIfExists('product_warranties');
        Schema::table('tv_settings', function (Blueprint $table) {
            $table->dropColumn(['combos', 'gallery']);
        });
        Schema::table('catalog_products', function (Blueprint $table) {
            $table->dropColumn(['product_id', 'brand', 'model', 'specs']);
        });
    }
};
