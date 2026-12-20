<?php

namespace App\Http\Controllers\Config;

use App\Http\Controllers\Controller;
use App\Models\Config\CurrencySetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CurrencyController extends Controller
{
    public const DOLAR_API_URL = 'https://ve.dolarapi.com/v1/dolares/oficial';

    public function publicCurrent()
    {
        $setting = CurrencySetting::current();

        // Auto-sync at 9:00 AM and 3:00 PM (America/Caracas), or if stale/missing
        $needsSync = $setting->auto_bcv && (
            !$setting->last_synced_at
            || $setting->bcv_rate <= 1
            || $setting->last_synced_at->diffInMinutes(now()) >= 30
            || $this->crossedScheduledSlot($setting->last_synced_at)
        );

        if ($needsSync) {
            $this->fetchAndStoreBcv($setting);
        }

        return response()->json($this->formatResponse($setting->fresh()));
    }

    private function crossedScheduledSlot($lastSyncedAt): bool
    {
        $nowVe = now('America/Caracas');
        $lastVe = $lastSyncedAt->copy()->setTimezone('America/Caracas');

        foreach (['09:00', '15:00'] as $time) {
            $slot = $nowVe->copy()->setTimeFromTimeString($time);
            if ($nowVe->greaterThanOrEqualTo($slot) && $lastVe->lessThan($slot)) {
                return true;
            }
        }

        return false;
    }

    public function show()
    {
        $setting = CurrencySetting::current();
        return response()->json($this->formatResponse($setting));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'base_currency' => 'required|in:USD,VES',
            'auto_bcv' => 'required|boolean',
            'manual_rate' => 'nullable|numeric|min:0.0001',
        ]);

        $setting = CurrencySetting::current();
        $setting->base_currency = $validated['base_currency'];
        $setting->secondary_currency = $validated['base_currency'] === 'USD' ? 'VES' : 'USD';
        $setting->auto_bcv = $validated['auto_bcv'];
        $setting->manual_rate = $validated['manual_rate'] ?? $setting->manual_rate;
        $setting->updated_by = auth('api')->id();
        $setting->save();

        if ($setting->auto_bcv && (!$setting->last_synced_at || $setting->bcv_rate <= 1)) {
            $this->fetchAndStoreBcv($setting);
        }

        return response()->json([
            'message' => 'Configuración de moneda actualizada correctamente.',
            'currency' => $this->formatResponse($setting->fresh()),
        ]);
    }

    public function syncBcv()
    {
        $setting = CurrencySetting::current();
        $result = $this->fetchAndStoreBcv($setting);

        if (!$result['ok']) {
            return response()->json([
                'message' => 'No se pudo conectar con DolarApi en este momento. Se mantiene la última tasa guardada.',
                'error' => $result['error'] ?? null,
                'currency' => $this->formatResponse($setting->fresh()),
            ], 200);
        }

        return response()->json([
            'message' => 'Tasa BCV actualizada desde DolarApi.',
            'currency' => $this->formatResponse($setting->fresh()),
        ]);
    }

    public function fetchAndStoreBcv(CurrencySetting $setting): array
    {
        try {
            $response = Http::timeout(8)
                ->withHeaders(['Accept' => 'application/json', 'User-Agent' => 'Supertronick/1.0'])
                ->get(self::DOLAR_API_URL);

            if ($response->successful()) {
                $data = $response->json();
                $rate = (float) ($data['promedio'] ?? $data['venta'] ?? 0);
                if ($rate > 0) {
                    $setting->bcv_rate = $rate;
                    $setting->last_synced_at = now();
                    $setting->save();

                    return [
                        'ok' => true,
                        'rate' => $rate,
                        'updated_at_source' => $data['fechaActualizacion'] ?? null,
                    ];
                }
            }

            // Fallback: listar todos los dólares y filtrar fuente = "oficial"
            $fallback = Http::timeout(8)->get('https://ve.dolarapi.com/v1/dolares');
            if ($fallback->successful()) {
                $oficial = collect($fallback->json())->firstWhere('fuente', 'oficial');
                $rate = (float) ($oficial['promedio'] ?? $oficial['venta'] ?? 0);
                if ($rate > 0) {
                    $setting->bcv_rate = $rate;
                    $setting->last_synced_at = now();
                    $setting->save();

                    return [
                        'ok' => true,
                        'rate' => $rate,
                        'updated_at_source' => $oficial['fechaActualizacion'] ?? null,
                    ];
                }
            }

            return ['ok' => false, 'error' => 'Respuesta inválida de DolarApi'];
        } catch (\Throwable $e) {
            Log::warning('DolarApi BCV sync failed: ' . $e->getMessage());

            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    private function formatResponse(CurrencySetting $setting): array
    {
        return [
            'id' => $setting->id,
            'base_currency' => $setting->base_currency,
            'secondary_currency' => $setting->secondary_currency,
            'bcv_rate' => (float) $setting->bcv_rate,
            'manual_rate' => $setting->manual_rate !== null ? (float) $setting->manual_rate : null,
            'effective_rate' => $setting->effectiveRate(),
            'auto_bcv' => (bool) $setting->auto_bcv,
            'last_synced_at' => $setting->last_synced_at?->toIso8601String(),
            'source' => $setting->auto_bcv ? 'BCV (DolarApi)' : 'Manual',
            'currencies' => [
                ['code' => 'USD', 'label' => 'Dólar (USD)', 'symbol' => '$'],
                ['code' => 'VES', 'label' => 'Bolívares (Bs.)', 'symbol' => 'Bs.'],
            ],
        ];
    }
}
