<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('client_types')) {
            Schema::create('client_types', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120)->unique();
                $table->string('description', 255)->nullable();
                $table->unsignedTinyInteger('state')->default(1);
                $table->timestamps();
            });

            DB::table('client_types')->insert([
                [
                    'name' => 'Cliente Final',
                    'description' => 'Persona natural / consumidor final',
                    'state' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'name' => 'Cliente Empresa',
                    'description' => 'Empresa o persona jurídica',
                    'state' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('client_types');
    }
};
