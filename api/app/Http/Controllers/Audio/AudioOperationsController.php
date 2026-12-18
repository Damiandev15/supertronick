<?php

namespace App\Http\Controllers\Audio;

use App\Http\Controllers\Controller;
use App\Models\Audio\ProductWarranty;
use App\Models\Audio\ServiceOrder;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AudioOperationsController extends Controller
{
    // --- Alertas de Stock Bajo ---
    public function lowStockAlerts()
    {
        $items = DB::table('products')
            ->whereNull('products.deleted_at')
            ->leftJoin('product_warehouses', function ($join) {
                $join->on('products.id', '=', 'product_warehouses.product_id')
                     ->whereNull('product_warehouses.deleted_at');
            })
            ->select(
                'products.id',
                'products.title',
                'products.sku',
                'products.price_general',
                'products.state_stock',
                DB::raw('COALESCE(SUM(product_warehouses.stock), 0) as total_stock')
            )
            ->groupBy('products.id', 'products.title', 'products.sku', 'products.price_general', 'products.state_stock')
            ->havingRaw('COALESCE(SUM(product_warehouses.stock), 0) <= 5 OR products.state_stock IN (2, 3)')
            ->orderBy('total_stock')
            ->limit(15)
            ->get();

        return response()->json([
            'alerts' => $items,
        ]);
    }

    // --- Garantías y Seriales ---
    public function listWarranties(Request $request)
    {
        $query = ProductWarranty::query();
        if ($request->filled('search')) {
            $s = strtolower(trim($request->get('search')));
            $query->where(function ($q) use ($s) {
                $q->whereRaw('LOWER(serial_number) LIKE ?', ["%{$s}%"])
                  ->orWhereRaw('LOWER(client_name) LIKE ?', ["%{$s}%"])
                  ->orWhereRaw('LOWER(product_name) LIKE ?', ["%{$s}%"]);
            });
        }

        return response()->json([
            'warranties' => $query->orderByDesc('id')->get(),
        ]);
    }

    public function storeWarranty(Request $request)
    {
        $validated = $request->validate([
            'product_name' => 'required|string|max:255',
            'serial_number' => 'required|string|max:120',
            'client_name' => 'required|string|max:255',
            'client_phone' => 'nullable|string|max:40',
            'sale_ref' => 'nullable|string|max:80',
            'purchase_date' => 'required|date',
            'warranty_months' => 'required|integer|min:1|max:120',
            'status' => 'nullable|in:activa,reclamo,vencida,finalizada',
            'notes' => 'nullable|string',
        ]);

        $expires = Carbon::parse($validated['purchase_date'])->addMonths((int) $validated['warranty_months'])->toDateString();

        $warranty = ProductWarranty::create([
            ...$validated,
            'expires_at' => $expires,
            'status' => $validated['status'] ?? 'activa',
        ]);

        return response()->json([
            'message' => 'Garantía registrada correctamente.',
            'warranty' => $warranty,
        ], 201);
    }

    public function updateWarranty(Request $request, int|string $id)
    {
        $warranty = ProductWarranty::findOrFail($id);
        $validated = $request->validate([
            'product_name' => 'required|string|max:255',
            'serial_number' => 'required|string|max:120',
            'client_name' => 'required|string|max:255',
            'client_phone' => 'nullable|string|max:40',
            'sale_ref' => 'nullable|string|max:80',
            'purchase_date' => 'required|date',
            'warranty_months' => 'required|integer|min:1|max:120',
            'status' => 'required|in:activa,reclamo,vencida,finalizada',
            'notes' => 'nullable|string',
        ]);

        $expires = Carbon::parse($validated['purchase_date'])->addMonths((int) $validated['warranty_months'])->toDateString();
        $warranty->update([...$validated, 'expires_at' => $expires]);

        return response()->json([
            'message' => 'Garantía actualizada.',
            'warranty' => $warranty->fresh(),
        ]);
    }

    public function destroyWarranty(int|string $id)
    {
        ProductWarranty::findOrFail($id)->delete();

        return response()->json(['message' => 'Garantía eliminada.']);
    }

    // --- Órdenes de Instalación / Servicio Técnico ---
    public function listServiceOrders(Request $request)
    {
        $query = ServiceOrder::query();
        if ($request->filled('search')) {
            $s = strtolower(trim($request->get('search')));
            $query->where(function ($q) use ($s) {
                $q->whereRaw('LOWER(client_name) LIKE ?', ["%{$s}%"])
                  ->orWhereRaw('LOWER(equipment) LIKE ?', ["%{$s}%"])
                  ->orWhereRaw('LOWER(COALESCE(technician, \'\')) LIKE ?', ["%{$s}%"]);
            });
        }
        if ($request->filled('status')) {
            $query->where('status', $request->get('status'));
        }

        return response()->json([
            'orders' => $query->orderByDesc('id')->get(),
        ]);
    }

    public function storeServiceOrder(Request $request)
    {
        $validated = $request->validate([
            'client_name' => 'required|string|max:255',
            'client_phone' => 'nullable|string|max:40',
            'equipment' => 'required|string|max:255',
            'issue_or_work' => 'required|string',
            'technician' => 'nullable|string|max:120',
            'status' => 'nullable|in:recibido,en_proceso,listo,entregado',
            'labor_cost' => 'nullable|numeric|min:0',
            'parts_cost' => 'nullable|numeric|min:0',
            'currency' => 'nullable|in:USD,VES',
            'notes' => 'nullable|string',
        ]);

        $order = ServiceOrder::create([
            ...$validated,
            'status' => $validated['status'] ?? 'recibido',
            'labor_cost' => (float) ($validated['labor_cost'] ?? 0),
            'parts_cost' => (float) ($validated['parts_cost'] ?? 0),
            'currency' => $validated['currency'] ?? 'USD',
            'delivered_at' => ($validated['status'] ?? '') === 'entregado' ? now() : null,
        ]);

        return response()->json([
            'message' => 'Orden creada correctamente.',
            'order' => $order,
        ], 201);
    }

    public function updateServiceOrder(Request $request, int|string $id)
    {
        $order = ServiceOrder::findOrFail($id);
        $validated = $request->validate([
            'client_name' => 'required|string|max:255',
            'client_phone' => 'nullable|string|max:40',
            'equipment' => 'required|string|max:255',
            'issue_or_work' => 'required|string',
            'technician' => 'nullable|string|max:120',
            'status' => 'required|in:recibido,en_proceso,listo,entregado',
            'labor_cost' => 'nullable|numeric|min:0',
            'parts_cost' => 'nullable|numeric|min:0',
            'currency' => 'nullable|in:USD,VES',
            'notes' => 'nullable|string',
        ]);

        $deliveredAt = $order->delivered_at;
        if ($validated['status'] === 'entregado' && !$deliveredAt) {
            $deliveredAt = now();
        }

        $order->update([
            ...$validated,
            'labor_cost' => (float) ($validated['labor_cost'] ?? 0),
            'parts_cost' => (float) ($validated['parts_cost'] ?? 0),
            'currency' => $validated['currency'] ?? 'USD',
            'delivered_at' => $deliveredAt,
        ]);

        return response()->json([
            'message' => 'Orden actualizada.',
            'order' => $order->fresh(),
        ]);
    }

    public function destroyServiceOrder(int|string $id)
    {
        ServiceOrder::findOrFail($id)->delete();

        return response()->json(['message' => 'Orden eliminada.']);
    }
}
