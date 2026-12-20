<?php

use App\Http\Controllers\Config\CurrencyController;
use App\Models\Config\CurrencySetting;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Artisan::command('currency:sync-bcv', function () {
    $setting = CurrencySetting::current();
    $controller = app(CurrencyController::class);
    $result = $controller->fetchAndStoreBcv($setting);

    if ($result['ok']) {
        $this->info('Tasa BCV actualizada correctamente: Bs. ' . $result['rate']);
    } else {
        $this->warn('No se pudo actualizar la tasa BCV: ' . ($result['error'] ?? 'Error desconocido'));
    }
})->purpose('Sincronizar la tasa oficial BCV desde DolarApi');

// Auto-actualización diaria a las 9:00 AM y 3:00 PM (hora Venezuela)
Schedule::command('currency:sync-bcv')->dailyAt('09:00')->timezone('America/Caracas');
Schedule::command('currency:sync-bcv')->dailyAt('15:00')->timezone('America/Caracas');
