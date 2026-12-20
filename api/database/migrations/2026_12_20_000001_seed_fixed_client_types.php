<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('client_types')) {
            $types = [
                1 => ['name' => 'Cliente Bolivares', 'description' => 'Cliente que paga en Bolívares (Bs.)'],
                2 => ['name' => 'Cliente Divisas', 'description' => 'Cliente que paga en Divisas (USD)'],
                3 => ['name' => 'Cliente Cashea', 'description' => 'Cliente que paga por Cashea'],
            ];

            foreach ($types as $id => $data) {
                $exists = DB::table('client_types')->where('id', $id)->first();
                if ($exists) {
                    DB::table('client_types')->where('id', $id)->update([
                        'name' => $data['name'],
                        'description' => $data['description'],
                        'state' => 1,
                        'updated_at' => now(),
                    ]);
                } else {
                    DB::table('client_types')->insert([
                        'id' => $id,
                        'name' => $data['name'],
                        'description' => $data['description'],
                        'state' => 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }

        if (Schema::hasTable('clients')) {
            $userId = DB::table('users')->orderBy('id')->value('id') ?? 1;
            $sucursalId = DB::table('sucursales')->orderBy('id')->value('id');

            $clients = [
                ['id' => 1, 'name' => 'Cliente Bolivares', 'full_name' => 'Cliente Bolivares', 'type_client' => 1, 'n_document' => '00000001'],
                ['id' => 2, 'name' => 'Cliente Divisas', 'full_name' => 'Cliente Divisas', 'type_client' => 2, 'n_document' => '00000002'],
                ['id' => 3, 'name' => 'Cliente Cashea', 'full_name' => 'Cliente Cashea', 'type_client' => 3, 'n_document' => '00000003'],
            ];

            foreach ($clients as $c) {
                $exists = DB::table('clients')->where('id', $c['id'])->first();
                if (!$exists) {
                    DB::table('clients')->insert([
                        'id' => $c['id'],
                        'name' => $c['name'],
                        'surname' => '',
                        'full_name' => $c['full_name'],
                        'phone' => '0000000000',
                        'email' => null,
                        'type_client' => $c['type_client'],
                        'type_document' => 'Cédula de identidad',
                        'n_document' => $c['n_document'],
                        'user_id' => $userId,
                        'sucursale_id' => $sucursalId,
                        'state' => 1,
                        'gender' => 'M',
                        'ubigeo_region' => '',
                        'ubigeo_provincia' => '',
                        'ubigeo_distrito' => '',
                        'region' => '',
                        'provincia' => '',
                        'distrito' => '',
                        'address' => '',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } else {
                    DB::table('clients')->where('id', $c['id'])->update([
                        'name' => $c['name'],
                        'full_name' => $c['full_name'],
                        'type_client' => $c['type_client'],
                        'state' => 1,
                        'deleted_at' => null,
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        // Preservar los 3 clientes fijos
    }
};
