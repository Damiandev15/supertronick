<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Supertronick - Reporte de Contabilidad</title>
    <style>
        @page { margin: 24px 28px; }
        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            font-size: 11px;
            color: #111827;
            margin: 0;
            padding: 0;
        }
        .header {
            width: 100%;
            border-bottom: 3px solid #65D01E;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }
        .brand {
            font-size: 20px;
            font-weight: bold;
            letter-spacing: 0.5px;
            color: #111827;
        }
        .tag {
            font-size: 9px;
            font-weight: bold;
            color: #3f8f0f;
            letter-spacing: 1px;
            margin-top: 2px;
        }
        .doc-num {
            font-size: 14px;
            font-weight: bold;
            color: #111827;
        }
        .meta {
            font-size: 10px;
            color: #6b7280;
            margin-top: 2px;
        }
        table.cards {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px 0;
            margin-bottom: 16px;
        }
        table.cards td {
            background: #f8fafc;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            padding: 10px;
            width: 25%;
            vertical-align: top;
        }
        .card-label {
            font-size: 9px;
            color: #6b7280;
            text-transform: uppercase;
            font-weight: bold;
        }
        .card-val {
            font-size: 15px;
            font-weight: bold;
            margin-top: 4px;
            color: #111827;
        }
        .card-sub {
            font-size: 9px;
            color: #3f8f0f;
            margin-top: 2px;
        }
        table.items {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
        }
        table.items th {
            background: #f8fafc;
            color: #6b7280;
            font-size: 9.5px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            padding: 7px 6px;
            border-top: 1px solid #e5e7eb;
            border-bottom: 2px solid #e5e7eb;
            text-align: left;
        }
        table.items th.right, table.items td.right { text-align: right; }
        table.items td {
            padding: 6px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 10px;
        }
        .note {
            margin-top: 24px;
            padding-top: 10px;
            border-top: 1px solid #e5e7eb;
            font-size: 9.5px;
            color: #6b7280;
            text-align: center;
        }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td>
                <div class="brand">SUPERTRONICK</div>
                <div class="tag">ELITE SOUND • REPORTE DE CONTABILIDAD</div>
                <div class="meta">supertronick.com</div>
            </td>
            <td style="text-align: right; vertical-align: top;">
                <div class="doc-num">{{ $periodLabel }}</div>
                <div class="meta">Período: {{ $startDate }} — {{ $endDate }}</div>
                <div class="meta">Generado: {{ $generatedAt }}</div>
            </td>
        </tr>
    </table>

    <table class="cards">
        <tr>
            <td>
                <div class="card-label">Cliente Bolívares</div>
                <div class="card-val">$ {{ number_format($summary['bolivares']['profit'], 2) }}</div>
                <div class="card-sub">{{ $summary['bolivares']['count'] }} ventas ($ {{ number_format($summary['bolivares']['gross'], 2) }})</div>
            </td>
            <td>
                <div class="card-label">Cliente Divisas</div>
                <div class="card-val">$ {{ number_format($summary['divisas']['profit'], 2) }}</div>
                <div class="card-sub">{{ $summary['divisas']['count'] }} ventas ($ {{ number_format($summary['divisas']['gross'], 2) }})</div>
            </td>
            <td>
                <div class="card-label">Cliente Cashea</div>
                <div class="card-val">$ {{ number_format($summary['cashea']['profit'], 2) }}</div>
                <div class="card-sub">{{ $summary['cashea']['count'] }} ventas ($ {{ number_format($summary['cashea']['gross'], 2) }})</div>
            </td>
            <td style="background: #eefbe4; border-color: #65D01E;">
                <div class="card-label">Ganancia Total</div>
                <div class="card-val">$ {{ number_format($summary['total_profit'], 2) }}</div>
                <div class="card-sub">{{ $summary['total_count'] }} ventas ($ {{ number_format($summary['total_gross'], 2) }})</div>
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>#</th>
                <th>Fecha</th>
                <th>Cliente</th>
                <th>Tipo de Cliente</th>
                <th class="right">Total Vendido</th>
                <th class="right">Ganancia Neta</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td>{{ $row['id'] }}</td>
                    <td>{{ $row['date'] }}</td>
                    <td>{{ $row['client_name'] }}</td>
                    <td>{{ $row['type_client_label'] }}</td>
                    <td class="right">$ {{ number_format($row['gross'], 2) }}</td>
                    <td class="right"><strong>$ {{ number_format($row['profit'], 2) }}</strong></td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align: center; color: #6b7280; padding: 14px;">
                        No hay ventas registradas en este período.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="note">
        Reporte interno de contabilidad — <strong>Supertronick</strong> (supertronick.com)
    </div>
</body>
</html>
