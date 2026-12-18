<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Models\Catalog\CatalogProduct;
use App\Models\Catalog\TvSetting;
use App\Models\Config\CurrencySetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CatalogProductController extends Controller
{
    public function publicLanding()
    {
        $products = CatalogProduct::where('state', 1)
            ->where('show_on_landing', true)
            ->orderBy('tv_order')
            ->orderByDesc('id')
            ->get();

        $this->hydrateLinkedProducts($products);

        $currency = CurrencySetting::current();
        $settings = TvSetting::current();

        return response()->json([
            'products' => $products,
            'whatsapp' => [
                'number' => $settings->whatsapp_number,
                'message' => $settings->whatsapp_message ?: 'Hola, estoy interesado en sus productos de Supertronick.',
            ],
            'brands' => $settings->brands ?: [],
            'faqs' => $settings->faqs ?: [],
            'social_links' => $settings->social_links ?: [],
            'banners' => $settings->banners ?: [],
            'benefits' => $settings->benefits ?: [],
            'payment_methods' => $settings->payment_methods ?: [],
            'about' => $settings->about ?: null,
            'testimonials' => $settings->testimonials ?: [],
            'maps_embed_url' => $settings->maps_embed_url,
            'combos' => $settings->combos ?: [],
            'gallery' => $settings->gallery ?: [],
            'currency' => [
                'base_currency' => $currency->base_currency,
                'effective_rate' => $currency->effectiveRate(),
                'bcv_rate' => (float) $currency->bcv_rate,
                'auto_bcv' => (bool) $currency->auto_bcv,
                'last_synced_at' => $currency->last_synced_at?->toIso8601String(),
            ],
        ]);
    }

    public function publicTelevisor()
    {
        $products = CatalogProduct::where('state', 1)
            ->where('show_on_tv', true)
            ->orderBy('tv_order')
            ->orderBy('id')
            ->get();

        $this->hydrateLinkedProducts($products);

        $settings = TvSetting::current();
        $currency = CurrencySetting::current();

        return response()->json([
            'products' => $products,
            'settings' => $settings,
            'currency' => [
                'base_currency' => $currency->base_currency,
                'effective_rate' => $currency->effectiveRate(),
                'bcv_rate' => (float) $currency->bcv_rate,
                'auto_bcv' => (bool) $currency->auto_bcv,
                'last_synced_at' => $currency->last_synced_at?->toIso8601String(),
            ],
        ]);
    }

    private function hydrateLinkedProducts($products): void
    {
        $linkedIds = $products->pluck('product_id')->filter()->unique()->values();
        if ($linkedIds->isEmpty()) {
            return;
        }

        $invPrices = DB::table('products')
            ->whereIn('id', $linkedIds)
            ->whereNull('deleted_at')
            ->pluck('price_general', 'id');

        $invStocks = DB::table('product_warehouses')
            ->whereIn('product_id', $linkedIds)
            ->whereNull('deleted_at')
            ->groupBy('product_id')
            ->select('product_id', DB::raw('COALESCE(SUM(stock), 0) as total_stock'))
            ->pluck('total_stock', 'product_id');

        foreach ($products as $cat) {
            if (!$cat->product_id) {
                continue;
            }
            if ($invStocks->has($cat->product_id)) {
                $cat->stock = (int) $invStocks->get($cat->product_id);
            }
            if ($invPrices->has($cat->product_id) && (float) $invPrices->get($cat->product_id) > 0) {
                $cat->price = (float) $invPrices->get($cat->product_id);
            }
        }
    }

    public function index(Request $request)
    {
        $query = CatalogProduct::query();

        if ($request->filled('search')) {
            $search = strtolower(trim($request->get('search')));
            $query->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(name) LIKE ?', ["%{$search}%"])
                  ->orWhereRaw('LOWER(COALESCE(description, \'\')) LIKE ?', ["%{$search}%"]);
            });
        }

        $products = $query->orderBy('tv_order')->orderByDesc('id')->get();

        return response()->json([
            'products' => $products,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'nullable|integer',
            'name' => 'required|string|max:255',
            'category' => 'nullable|string|max:80',
            'brand' => 'nullable|string|max:80',
            'model' => 'nullable|string|max:100',
            'badge' => 'nullable|string|max:30',
            'description' => 'nullable|string',
            'specs' => 'nullable',
            'stock' => 'nullable|integer|min:0',
            'price' => 'required|numeric|min:0',
            'old_price' => 'nullable|numeric|min:0',
            'currency' => 'required|in:USD,VES',
            'show_on_landing' => 'nullable',
            'show_on_tv' => 'nullable',
            'tv_order' => 'nullable|integer|min:0',
            'state' => 'nullable|integer|in:0,1',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp,avif|max:10240',
            'duplicate_image_from' => 'nullable|integer',
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('catalog', 'public');
        } elseif ($request->filled('duplicate_image_from')) {
            $source = CatalogProduct::find($request->input('duplicate_image_from'));
            if ($source && $source->image && Storage::disk('public')->exists($source->image)) {
                $ext = pathinfo($source->image, PATHINFO_EXTENSION) ?: 'png';
                $copyPath = 'catalog/' . uniqid('copy_', true) . '.' . $ext;
                Storage::disk('public')->copy($source->image, $copyPath);
                $imagePath = $copyPath;
            }
        }

        $specs = $request->input('specs');
        if (is_string($specs)) {
            $specs = json_decode($specs, true) ?: [];
        }

        $product = CatalogProduct::create([
            'product_id' => $validated['product_id'] ?? null,
            'name' => $validated['name'],
            'category' => $validated['category'] ?? null,
            'brand' => $validated['brand'] ?? null,
            'model' => $validated['model'] ?? null,
            'badge' => $validated['badge'] ?? null,
            'description' => $validated['description'] ?? '',
            'specs' => is_array($specs) ? $specs : null,
            'image' => $imagePath,
            'stock' => (int) ($validated['stock'] ?? 0),
            'price' => (float) $validated['price'],
            'old_price' => isset($validated['old_price']) && $validated['old_price'] !== '' ? (float) $validated['old_price'] : null,
            'currency' => $validated['currency'],
            'show_on_landing' => filter_var($request->input('show_on_landing', true), FILTER_VALIDATE_BOOLEAN),
            'show_on_tv' => filter_var($request->input('show_on_tv', false), FILTER_VALIDATE_BOOLEAN),
            'tv_order' => (int) ($validated['tv_order'] ?? 0),
            'state' => (int) ($validated['state'] ?? 1),
        ]);

        return response()->json([
            'message' => 'Producto creado correctamente.',
            'product' => $product,
        ], 201);
    }

    public function update(Request $request, int|string $id)
    {
        $product = CatalogProduct::findOrFail($id);

        $validated = $request->validate([
            'product_id' => 'nullable|integer',
            'name' => 'required|string|max:255',
            'category' => 'nullable|string|max:80',
            'brand' => 'nullable|string|max:80',
            'model' => 'nullable|string|max:100',
            'badge' => 'nullable|string|max:30',
            'description' => 'nullable|string',
            'specs' => 'nullable',
            'stock' => 'nullable|integer|min:0',
            'price' => 'required|numeric|min:0',
            'old_price' => 'nullable|numeric|min:0',
            'currency' => 'required|in:USD,VES',
            'show_on_landing' => 'nullable',
            'show_on_tv' => 'nullable',
            'tv_order' => 'nullable|integer|min:0',
            'state' => 'nullable|integer|in:0,1',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp,avif|max:10240',
        ]);

        if ($request->hasFile('image')) {
            if ($product->image && Storage::disk('public')->exists($product->image)) {
                Storage::disk('public')->delete($product->image);
            }
            $product->image = $request->file('image')->store('catalog', 'public');
        }

        $specs = $request->input('specs');
        if (is_string($specs)) {
            $specs = json_decode($specs, true) ?: [];
        }

        $product->product_id = $validated['product_id'] ?? null;
        $product->name = $validated['name'];
        $product->category = $validated['category'] ?? null;
        $product->brand = $validated['brand'] ?? null;
        $product->model = $validated['model'] ?? null;
        $product->badge = $validated['badge'] ?? null;
        $product->description = $validated['description'] ?? '';
        $product->specs = is_array($specs) ? $specs : null;
        $product->stock = (int) ($validated['stock'] ?? 0);
        $product->price = (float) $validated['price'];
        $product->old_price = isset($validated['old_price']) && $validated['old_price'] !== '' ? (float) $validated['old_price'] : null;
        $product->currency = $validated['currency'];
        $product->show_on_landing = filter_var($request->input('show_on_landing', $product->show_on_landing), FILTER_VALIDATE_BOOLEAN);
        $product->show_on_tv = filter_var($request->input('show_on_tv', $product->show_on_tv), FILTER_VALIDATE_BOOLEAN);
        $product->tv_order = (int) ($validated['tv_order'] ?? $product->tv_order);
        $product->state = (int) ($validated['state'] ?? $product->state);
        $product->save();

        return response()->json([
            'message' => 'Producto actualizado correctamente.',
            'product' => $product,
        ]);
    }

    public function destroy(int|string $id)
    {
        $product = CatalogProduct::findOrFail($id);
        if ($product->image && Storage::disk('public')->exists($product->image)) {
            Storage::disk('public')->delete($product->image);
        }
        $product->delete();

        return response()->json([
            'message' => 'Producto eliminado correctamente.',
        ]);
    }

    public function getTvSettings()
    {
        return response()->json([
            'settings' => TvSetting::current(),
        ]);
    }

    public function updateTvSettings(Request $request)
    {
        $validated = $request->validate([
            'interval_seconds' => 'required|integer|min:3|max:120',
            'title' => 'required|string|max:120',
            'subtitle' => 'nullable|string|max:200',
            'show_stock' => 'required|boolean',
            'show_both_currencies' => 'required|boolean',
            'whatsapp_number' => 'nullable|string|max:30',
            'whatsapp_message' => 'nullable|string|max:255',
            'brands' => 'nullable|array',
            'faqs' => 'nullable|array',
            'social_links' => 'nullable|array',
            'banners' => 'nullable|array',
            'benefits' => 'nullable|array',
            'payment_methods' => 'nullable|array',
            'about' => 'nullable|array',
            'testimonials' => 'nullable|array',
            'maps_embed_url' => 'nullable|string|max:2000',
            'combos' => 'nullable|array',
            'gallery' => 'nullable|array',
        ]);

        $settings = TvSetting::current();
        $settings->update($validated);

        return response()->json([
            'message' => 'Configuración del televisor guardada.',
            'settings' => $settings->fresh(),
        ]);
    }

    public function inventoryOptions()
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
                'products.price_general',
                DB::raw('COALESCE(SUM(product_warehouses.stock), 0) as total_stock')
            )
            ->groupBy('products.id', 'products.title', 'products.price_general')
            ->orderBy('products.title')
            ->get();

        return response()->json(['products' => $items]);
    }

    public function reorder(Request $request)
    {
        $validated = $request->validate([
            'orders' => 'required|array',
            'orders.*.id' => 'required|integer|exists:catalog_products,id',
            'orders.*.tv_order' => 'required|integer|min:0',
        ]);

        DB::transaction(function () use ($validated) {
            foreach ($validated['orders'] as $row) {
                CatalogProduct::where('id', $row['id'])->update([
                    'tv_order' => (int) $row['tv_order'],
                ]);
            }
        });

        return response()->json([
            'message' => 'Orden actualizado en tiempo real.',
        ]);
    }

    public function syncFromInventory()
    {
        $linked = CatalogProduct::whereNotNull('product_id')->get();
        $synced = 0;

        foreach ($linked as $cat) {
            $inv = DB::table('products')->where('id', $cat->product_id)->whereNull('deleted_at')->first();
            if (!$inv) {
                continue;
            }
            $stock = (int) DB::table('product_warehouses')
                ->where('product_id', $cat->product_id)
                ->whereNull('deleted_at')
                ->sum('stock');

            $cat->stock = $stock;
            if ((float) $inv->price_general > 0) {
                $cat->price = (float) $inv->price_general;
            }
            $cat->save();
            $synced++;
        }

        return response()->json([
            'message' => "Sincronizados {$synced} producto(s) con el inventario.",
            'synced' => $synced,
        ]);
    }
}
