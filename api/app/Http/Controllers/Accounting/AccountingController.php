<?php

namespace App\Http\Controllers\Accounting;

use App\Exports\Accounting\AccountingExport;
use App\Http\Controllers\Controller;
use App\Models\Sale\Sale;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class AccountingController extends Controller
{
    private function authorizeSuperAdmin(): void
    {
        $user = auth('api')->user();
        if (!$user || $user->role?->name !== 'Super-Admin') {
            abort(403, 'Solo el Super-Admin tiene acceso al módulo de Contabilidad.');
        }
    }

    private function parseRefDate(?string $dateInput): Carbon
    {
        if (!$dateInput) {
            return Carbon::now('America/Caracas');
        }
        if (str_contains($dateInput, '/')) {
            return Carbon::createFromFormat('d/m/Y', $dateInput, 'America/Caracas');
        }

        return Carbon::parse($dateInput, 'America/Caracas');
    }
    private function getSettings(): object
    {
        $settings = DB::table('accounting_settings')->first();
        if (!$settings) {
            $id = DB::table('accounting_settings')->insertGetId([
                'margin_bolivares' => 30.00,
                'margin_divisas' => 30.00,
                'iva_cashea' => 16.00,
                'margin_cashea' => 30.00,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $settings = DB::table('accounting_settings')->find($id);
        }

        return $settings;
    }

    private function calculateProfit(float $total, int $typeClient, object $settings): float
    {
        if ($typeClient === 3) {
            $sinIva = $total * (1 - ((float) $settings->iva_cashea / 100));
            $costo = $sinIva * (1 - ((float) $settings->margin_cashea / 100));

            return round($total - $costo, 2);
        }

        $margin = $typeClient === 2
            ? (float) $settings->margin_divisas
            : (float) $settings->margin_bolivares;

        $costo = $total * (1 - ($margin / 100));

        return round($total - $costo, 2);
    }

    public function summary(Request $request)
    {
        $this->authorizeSuperAdmin();
        $data = $this->buildSummary($request);

        return response()->json($data);
    }

    public function pdf(Request $request)
    {
        $this->authorizeSuperAdmin();
        $data = $this->buildSummary($request);
        $periodLabels = [
            'daily' => 'Reporte Diario',
            'weekly' => 'Reporte Semanal',
            'monthly' => 'Reporte Mensual',
            'yearly' => 'Reporte Anual',
        ];
        $pdf = Pdf::loadView('accounting.pdf_accounting', [
            'periodLabel' => $periodLabels[$data['period']] ?? 'Reporte',
            'startDate' => $data['start_date'],
            'endDate' => $data['end_date'],
            'generatedAt' => Carbon::now('America/Caracas')->format('d/m/Y h:i A'),
            'summary' => $data['summary'],
            'rows' => $data['sales'],
        ]);

        return $pdf->stream('contabilidad_supertronick.pdf');
    }

    public function excel(Request $request)
    {
        $this->authorizeSuperAdmin();
        $data = $this->buildSummary($request);
        $periodLabels = [
            'daily' => 'Diario',
            'weekly' => 'Semanal',
            'monthly' => 'Mensual',
            'yearly' => 'Anual',
        ];
        $export = new AccountingExport(
            $periodLabels[$data['period']] ?? 'Reporte',
            $data['start_date'],
            $data['end_date'],
            $data['summary'],
            $data['sales'],
        );

        return Excel::download($export, "supertronick_contabilidad_{$data['period']}.xlsx");
    }

    private function buildSummary(Request $request): array
    {
        $period = $request->input('period', 'daily'); // daily | weekly | monthly | yearly
        $refDate = $this->parseRefDate($request->input('date'));

        [$start, $end] = match ($period) {
            'weekly' => [$refDate->copy()->startOfWeek(), $refDate->copy()->endOfWeek()],
            'monthly' => [$refDate->copy()->startOfMonth(), $refDate->copy()->endOfMonth()],
            'yearly' => [$refDate->copy()->startOfYear(), $refDate->copy()->endOfYear()],
            default => [$refDate->copy()->startOfDay(), $refDate->copy()->endOfDay()],
        };

        $settings = $this->getSettings();

        $sales = Sale::with('client')
            ->where('state_sale', 1)
            ->whereBetween('created_at', [$start, $end])
            ->orderBy('created_at', 'desc')
            ->get();

        $buckets = [
            1 => ['label' => 'Cliente Bolívares', 'gross' => 0.0, 'profit' => 0.0, 'count' => 0],
            2 => ['label' => 'Cliente Divisas', 'gross' => 0.0, 'profit' => 0.0, 'count' => 0],
            3 => ['label' => 'Cliente Cashea', 'gross' => 0.0, 'profit' => 0.0, 'count' => 0],
        ];

        $rows = [];
        $totalGross = 0.0;
        $totalProfit = 0.0;

        foreach ($sales as $sale) {
            $typeClient = (int) ($sale->type_client ?: 1);
            if (!isset($buckets[$typeClient])) {
                $typeClient = 1;
            }

            $gross = (float) $sale->total;
            $profit = $this->calculateProfit($gross, $typeClient, $settings);

            $buckets[$typeClient]['gross'] += $gross;
            $buckets[$typeClient]['profit'] += $profit;
            $buckets[$typeClient]['count']++;

            $totalGross += $gross;
            $totalProfit += $profit;

            $rows[] = [
                'id' => $sale->id,
                'date' => $sale->created_at?->format('d/m/Y h:i A'),
                'client_name' => $sale->client?->full_name ?? 'Cliente',
                'type_client' => $typeClient,
                'type_client_label' => $buckets[$typeClient]['label'],
                'gross' => round($gross, 2),
                'profit' => round($profit, 2),
            ];
        }

        foreach ($buckets as &$bucket) {
            $bucket['gross'] = round($bucket['gross'], 2);
            $bucket['profit'] = round($bucket['profit'], 2);
        }

        return [
            'period' => $period,
            'start_date' => $start->format('d/m/Y'),
            'end_date' => $end->format('d/m/Y'),
            'settings' => [
                'margin_bolivares' => (float) $settings->margin_bolivares,
                'margin_divisas' => (float) $settings->margin_divisas,
                'iva_cashea' => (float) $settings->iva_cashea,
                'margin_cashea' => (float) $settings->margin_cashea,
            ],
            'summary' => [
                'bolivares' => $buckets[1],
                'divisas' => $buckets[2],
                'cashea' => $buckets[3],
                'total_gross' => round($totalGross, 2),
                'total_profit' => round($totalProfit, 2),
                'total_count' => $sales->count(),
            ],
            'sales' => $rows,
        ];
    }

    public function updateSettings(Request $request)
    {
        $this->authorizeSuperAdmin();
        $validated = $request->validate([
            'margin_bolivares' => 'required|numeric|min:0|max:100',
            'margin_divisas' => 'required|numeric|min:0|max:100',
            'iva_cashea' => 'required|numeric|min:0|max:100',
            'margin_cashea' => 'required|numeric|min:0|max:100',
        ]);

        $settings = $this->getSettings();
        DB::table('accounting_settings')
            ->where('id', $settings->id)
            ->update([
                ...$validated,
                'updated_at' => now(),
            ]);

        return response()->json([
            'message' => 'Porcentajes actualizados correctamente.',
            'settings' => $validated,
        ]);
    }
}
