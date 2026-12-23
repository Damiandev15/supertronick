<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Supertronick - Orden de Compra #{{ $purchase->id }}</title>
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
            font-size: 16px;
            font-weight: bold;
            color: #111827;
        }
        .meta {
            font-size: 10px;
            color: #6b7280;
            margin-top: 2px;
        }
        .info-box {
            width: 100%;
            background: #f8fafc;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            padding: 10px 12px;
            margin-bottom: 16px;
        }
        .info-box td {
            font-size: 10.5px;
            padding: 2px 6px;
        }
        .info-label {
            color: #6b7280;
            font-weight: bold;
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
            padding: 8px 6px;
            border-top: 1px solid #e5e7eb;
            border-bottom: 2px solid #e5e7eb;
            text-align: left;
        }
        table.items th.center, table.items td.center { text-align: center; }
        table.items th.right, table.items td.right { text-align: right; }
        table.items td {
            padding: 8px 6px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 10.5px;
        }
        .totals-wrap {
            width: 100%;
            margin-top: 8px;
        }
        table.totals {
            width: 260px;
            float: right;
            border-collapse: collapse;
        }
        table.totals td {
            padding: 4px 6px;
            font-size: 10.5px;
        }
        table.totals tr.grand td {
            border-top: 2px solid #111827;
            padding-top: 7px;
            font-size: 13px;
            font-weight: bold;
        }
        .note {
            margin-top: 28px;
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
                <div class="tag">ELITE SOUND • ORDEN DE COMPRA</div>
                <div class="meta">supertronick.com</div>
            </td>
            <td style="text-align: right; vertical-align: top;">
                <div class="doc-num">N° {{ str_pad($purchase->id, 6, '0', STR_PAD_LEFT) }}</div>
                <div class="meta">Fecha: {{ $purchase->created_at?->format('d/m/Y h:i A') }}</div>
            </td>
        </tr>
    </table>

    <table class="info-box">
        <tr>
            <td><span class="info-label">Proveedor:</span> {{ $purchase->provider?->full_name ?? '—' }}</td>
            <td><span class="info-label">Comprobante:</span> {{ $purchase->type_comprobant ?? '—' }} {{ $purchase->n_comprobant ?? '' }}</td>
            <td><span class="info-label">Almacén:</span> {{ $purchase->warehouse?->name ?? '—' }}</td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>Producto</th>
                <th class="center">Cant.</th>
                <th class="right">P. Unit (USD)</th>
                <th class="right">Total (USD)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($purchase->purchase_details as $detail)
                <tr>
                    <td>{{ $detail->product?->title ?? 'Producto eliminado' }}</td>
                    <td class="center">{{ $detail->quantity }}</td>
                    <td class="right">$ {{ number_format($detail->price_unit, 2) }}</td>
                    <td class="right"><strong>$ {{ number_format($detail->total, 2) }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals-wrap">
        <table class="totals">
            <tr>
                <td>Importe</td>
                <td style="text-align: right;">$ {{ number_format($purchase->importe, 2) }}</td>
            </tr>
            @if ($purchase->igv > 0)
                <tr>
                    <td>Impuesto</td>
                    <td style="text-align: right;">$ {{ number_format($purchase->igv, 2) }}</td>
                </tr>
            @endif
            <tr class="grand">
                <td>TOTAL USD</td>
                <td style="text-align: right;">$ {{ number_format($purchase->total, 2) }}</td>
            </tr>
        </table>
        <div style="clear: both;"></div>
    </div>

    <div class="note">
        Documento interno de compra — <strong>Supertronick</strong> (supertronick.com)
    </div>
</body>
</html>
