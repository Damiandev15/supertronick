<?php

namespace App\Http\Controllers\Product;

use App\Models\Config\Unit;
use Illuminate\Http\Request;
use App\Models\Product\Product;
use App\Imports\ImportExcelDemo;
use App\Models\Config\Sucursale;
use App\Models\Config\Warehouse;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Gate;
use Maatwebsite\Excel\Facades\Excel;
use App\Models\Product\ProductWallet;
use App\Models\Config\ProductCategorie;
use Illuminate\Support\Facades\Storage;
use App\Models\Product\ProductWarehouse;
use App\Imports\Product\ImportExcelProducts;
use App\Exports\Product\ProductDownloadExcel;
use App\Http\Resources\Product\ProductResource;
use App\Http\Resources\Product\ProductCollection;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        Gate::authorize("viewAny",Product::class);
        $search = $request->search;
        $categorie_id = $request->product_categorie_id;
        $warehouse_id = $request->warehouse_id;
        $unit_id = $request->unit_id;
        $sucursale_id = $request->sucursale_id;
        $disponibilidad = $request->disponibilidad;
        $is_gift = $request->is_gift;

        $products = Product::filterAdvance($search,$categorie_id,$warehouse_id,$unit_id,$sucursale_id,$disponibilidad,$is_gift)
                            ->orderBy("id","asc")
                            ->paginate(15);

        return response()->json([
            "total" => $products->total(),
            "total_page" => $products->lastPage(),
            "products" => ProductCollection::make($products),
        ]);
    }

    public function config() {
        $sucursales = Sucursale::where("state",1)->get();
        $warehouses = Warehouse::where("state",1)->get();
        $units = Unit::where("state",1)->get();
        $categories = ProductCategorie::where("state",1)->get();

        return response()->json([
            "sucursales" => $sucursales->map(function($sucursale) {
                return [
                    "id" => $sucursale->id,
                    "name" => $sucursale->name
                ];
            }),
            "warehouses" => $warehouses->map(function($warehouse) {
                return [
                    "id" => $warehouse->id,
                    "name" => $warehouse->name
                ];
            }),
            "units" => $units->map(function($unit) {
                return [
                    "id" => $unit->id,
                    "name" => $unit->name,
                    "conversions" => $unit->conversions->map(function($conversion) {
                        return [
                            "id" => $conversion->unit_to->id,
                            "name" => $conversion->unit_to->name,
                        ];
                    })
                ];
            }),
            "categories" => $categories->map(function($categorie) {
                return [
                    "id" => $categorie->id,
                    "name" => $categorie->title,
                ];
            })
        ]);
    }

    public function download_excel(Request $request) {
        $search = $request->get("search");
        $categorie_id = $request->get("product_categorie_id");
        $warehouse_id = $request->get("warehouse_id");
        $unit_id = $request->get("unit_id");
        $sucursale_id = $request->get("sucursale_id");
        $disponibilidad = $request->get("disponibilidad");
        $is_gift = $request->get("is_gift");

        $products = Product::filterAdvance($search,$categorie_id,$warehouse_id,$unit_id,$sucursale_id,$disponibilidad,$is_gift)
                            ->orderBy("id","desc")
                            ->get();

        return Excel::download(new ProductDownloadExcel($products),"lista_products.xlsx");
    }

    public function import_excel(Request $request) {
        $request->validate([
            "excel" => 'required|file|mimes:xls,xlsx,csv'
        ]);
        $path = $request->file("excel");
        $data = Excel::import(new ImportExcelProducts,$path);
        return response()->json([
            "message" => 200
        ]);
    }

    public function import_excel_parse(Request $request) {
        $request->validate([
            "excel" => 'required|file|mimes:xls,xlsx,csv'
        ]);

        $sheets = Excel::toArray(new \stdClass(), $request->file("excel"));
        $rawRows = $sheets[0] ?? [];
        if (count($rawRows) < 2) {
            return response()->json([
                "error" => "El archivo Excel está vacío o no tiene filas de datos."
            ], 422);
        }

        $headers = array_map(function ($h) {
            $h = \Illuminate\Support\Str::slug(trim((string) $h), '_');
            return $h;
        }, $rawRows[0]);

        $rows = [];
        for ($i = 1; $i < count($rawRows); $i++) {
            $row = $rawRows[$i];
            if (!array_filter($row, fn($v) => $v !== null && trim((string) $v) !== '')) {
                continue;
            }
            $assoc = [];
            foreach ($headers as $idx => $key) {
                if ($key !== '') {
                    $assoc[$key] = $row[$idx] ?? null;
                }
            }
            $title = trim((string) ($assoc['nombre_producto'] ?? $assoc['nombre'] ?? $assoc['producto'] ?? $assoc['title'] ?? ''));
            $sku = trim((string) ($assoc['sku'] ?? $assoc['codigo'] ?? ''));
            if ($title === '' && $sku === '') {
                continue;
            }
            $parsePrice = static function ($val): float {
                if ($val === null || $val === '') {
                    return 0.0;
                }
                $cleaned = str_replace(['$', ',', ' '], '', (string) $val);

                return is_numeric($cleaned) ? (float) $cleaned : 0.0;
            };

            $rows[] = [
                'nombre_producto' => $title,
                'sku' => $sku,
                'categoria' => trim((string) ($assoc['categoria'] ?? $assoc['category'] ?? '')),
                'almacen' => trim((string) ($assoc['almacen'] ?? $assoc['warehouse'] ?? '')),
                'stock' => (float) ($assoc['stock'] ?? 0),
                'umbral' => (float) ($assoc['umbral'] ?? 0),
                'precio_bolivares' => $parsePrice($assoc['cliente_bolivares_usd'] ?? $assoc['precio_bolivares'] ?? $assoc['precio_general'] ?? $assoc['precio'] ?? 0),
                'precio_divisas' => $parsePrice($assoc['cliente_divisas_usd'] ?? $assoc['precio_divisas'] ?? $assoc['precio_empresa'] ?? 0),
                'precio_cashea' => $parsePrice($assoc['cliente_cashea_usd'] ?? $assoc['precio_cashea'] ?? 0),
                'descripcion' => $assoc['descripcion'] ?? null,
                'imagen' => $assoc['imagen'] ?? null,
                'estado' => trim((string) ($assoc['estado'] ?? 'ACTIVO')),
                'disponibilidad' => trim((string) ($assoc['disponibilidad'] ?? '')),
                'dias_garantia' => (int) ($assoc['dias_de_garantia'] ?? $assoc['dias_garantia'] ?? 0),
            ];
        }

        if (empty($rows)) {
            return response()->json([
                "error" => "No se encontraron filas válidas en el archivo Excel."
            ], 422);
        }

        return response()->json([
            "rows" => $rows,
            "total" => count($rows),
        ]);
    }

    public function import_excel_batch(Request $request) {
        $rows = $request->input('rows', []);
        $duplicateAction = $request->input('duplicate_action', 'skip'); // 'skip' | 'replace'

        $createdIds = [];
        $created = 0;
        $updated = 0;
        $skipped = 0;

        $defaultCategory = ProductCategorie::first();
        $defaultWarehouse = Warehouse::first();
        $defaultSucursale = Sucursale::first();

        foreach ($rows as $row) {
            $title = trim((string) ($row['nombre_producto'] ?? ''));
            $sku = trim((string) ($row['sku'] ?? ''));
            if ($title === '' || $sku === '') {
                $skipped++;
                continue;
            }

            $category = null;
            if (!empty($row['categoria'])) {
                $category = ProductCategorie::where('title', 'ilike', $row['categoria'])->first();
                if (!$category) {
                    $category = ProductCategorie::create([
                        'title' => $row['categoria'],
                        'imagen' => '',
                        'state' => 1,
                    ]);
                }
            }
            $categoryId = $category?->id ?? $defaultCategory?->id;
            if (!$categoryId) {
                $skipped++;
                continue;
            }

            $warehouse = null;
            if (!empty($row['almacen'])) {
                $warehouse = Warehouse::where('name', 'ilike', $row['almacen'])->first();
            }
            $warehouseId = $warehouse?->id ?? $defaultWarehouse?->id;

            $disponibilidad = 1;
            if (\Illuminate\Support\Str::upper($row['disponibilidad'] ?? '') === 'NO ATENDER SIN STOCK') {
                $disponibilidad = 2;
            }
            $state = \Illuminate\Support\Str::upper($row['estado'] ?? 'ACTIVO') === 'INACTIVO' ? 2 : 1;

            $priceBolivares = (float) ($row['precio_bolivares'] ?? 0);
            $priceDivisas = (float) ($row['precio_divisas'] ?? 0);
            $priceCashea = (float) ($row['precio_cashea'] ?? 0);

            $existing = Product::where('sku', $sku)->first();
            if ($existing) {
                if ($duplicateAction === 'skip') {
                    $skipped++;
                    continue;
                }

                $existing->update([
                    'title' => $title,
                    'product_categorie_id' => $categoryId,
                    'price_general' => $priceBolivares,
                    'price_company' => $priceDivisas,
                    'description' => $row['descripcion'] ?? $existing->description ?? '',
                    'imagen' => !empty($row['imagen']) ? $row['imagen'] : $existing->imagen,
                    'disponibilidad' => $disponibilidad,
                    'state' => $state,
                    'warranty_day' => (int) ($row['dias_garantia'] ?? 0),
                ]);

                if ($warehouseId) {
                    ProductWarehouse::updateOrCreate(
                        ['product_id' => $existing->id, 'warehouse_id' => $warehouseId],
                        ['stock' => (float) ($row['stock'] ?? 0), 'umbral' => (float) ($row['umbral'] ?? 0)]
                    );
                }

                $this->syncWalletPrices($existing->id, $defaultSucursale?->id, $priceBolivares, $priceDivisas, $priceCashea);
                $updated++;
                continue;
            }

            $product = Product::create([
                'title' => $title,
                'sku' => $sku,
                'imagen' => !empty($row['imagen']) ? $row['imagen'] : null,
                'product_categorie_id' => $categoryId,
                'price_general' => $priceBolivares,
                'price_company' => $priceDivisas,
                'description' => $row['descripcion'] ?? '',
                'is_discount' => 1,
                'max_discount' => 0,
                'is_gift' => 1,
                'disponibilidad' => $disponibilidad,
                'state' => $state,
                'warranty_day' => (int) ($row['dias_garantia'] ?? 0),
                'tax_selected' => 1,
                'importe_iva' => 0,
            ]);

            if ($warehouseId) {
                ProductWarehouse::create([
                    'product_id' => $product->id,
                    'warehouse_id' => $warehouseId,
                    'stock' => (float) ($row['stock'] ?? 0),
                    'umbral' => (float) ($row['umbral'] ?? 0),
                ]);
            }

            $this->syncWalletPrices($product->id, $defaultSucursale?->id, $priceBolivares, $priceDivisas, $priceCashea);
            $createdIds[] = $product->id;
            $created++;
        }

        return response()->json([
            'created_ids' => $createdIds,
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
        ]);
    }

    private function syncWalletPrices(int $productId, ?int $sucursaleId, float $priceBolivares, float $priceDivisas, float $priceCashea): void {
        $prices = [
            1 => $priceBolivares,
            2 => $priceDivisas,
            3 => $priceCashea,
        ];
        foreach ($prices as $typeClient => $price) {
            if ($price > 0) {
                ProductWallet::updateOrCreate(
                    ['product_id' => $productId, 'type_client' => $typeClient],
                    ['sucursale_id' => $sucursaleId, 'price' => $price]
                );
            }
        }
    }

    public function import_excel_rollback(Request $request) {
        $productIds = $request->input('product_ids', []);
        if (!empty($productIds)) {
            ProductWarehouse::whereIn('product_id', $productIds)->delete();
            ProductWallet::whereIn('product_id', $productIds)->delete();
            Product::whereIn('id', $productIds)->forceDelete();
        }
        return response()->json(['message' => 'Importación cancelada y productos revertidos.']);
    }

    public function destroyAll()
    {
        Gate::authorize("delete", Product::class);
        DB::transaction(function () {
            ProductWarehouse::query()->delete();
            ProductWallet::query()->delete();
            Product::query()->delete();
        });

        return response()->json([
            "message" => 200,
            "message_text" => "Todos los productos fueron eliminados correctamente.",
        ]);
    }

    public function s3_imagen(Request $request){
        $path = $request->file("imagen")->store('products', 'public');
        return response()->json([
            "path" => $path,
            "file_path" => url('storage/' . $path),
        ]);
    }
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        Gate::authorize("create",Product::class);
        $is_product_exits = Product::where("title",$request->title)->first();
        if($is_product_exits){
            return response()->json([
                "message" => 403,
                "message_text" => "EL NOMBRE DEL PRODUCTO YA EXISTE"
            ]);
        }

        $is_product_sku_exits = Product::where("sku",$request->sku)->first();
        if($is_product_sku_exits){
            return response()->json([
                "message" => 403,
                "message_text" => "EL SKU DEL PRODUCTO YA EXISTE"
            ]);
        }

        $data = $request->all();
        $data['description'] = $data['description'] ?? '';
        $data['is_gift'] = 1;
        $data['is_discount'] = 1;
        $data['max_discount'] = 0;
        $data['tax_selected'] = 1;
        $data['importe_iva'] = 0;

        $product = Product::create($data);

        $defaultUnitId = Unit::orderBy('id')->value('id') ?? 1;

        $product_warehouses = json_decode($request->product_warehouses, true) ?: [];

        foreach ($product_warehouses as $key => $product_warehouse) {
            ProductWarehouse::create([
                "product_id" => $product->id,
                "warehouse_id" => $product_warehouse["warehouse_id"],
                "unit_id" => !empty($product_warehouse["unit_id"]) ? $product_warehouse["unit_id"] : $defaultUnitId,
                "stock" => $product_warehouse["stock"],
                "umbral" => $product_warehouse["umbral"] ?? 0
            ]);
        }

        $product_wallets = json_decode($request->product_wallets, true) ?: [];

        foreach ($product_wallets as $key => $product_wallet) {
            ProductWallet::create([
                "product_id" => $product->id,
                "type_client" => $product_wallet["type_client"],
                "sucursale_id" => $product_wallet["sucursale_id"],
                "unit_id" => !empty($product_wallet["unit_id"]) ? $product_wallet["unit_id"] : $defaultUnitId,
                "price" => $product_wallet["price"]
            ]);
        }

        if($request->hasFile("image")){
            $path = $request->file("image")->store('products', 'public');
            $product->update([
                "imagen" => $path,
            ]);
        }

        return response()->json([
            "message" => 200,
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        Gate::authorize("update",Product::class);
        $product = Product::findOrFail($id);

        return response()->json([
            "product" => ProductResource::make($product),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        Gate::authorize("update",Product::class);
        $is_product_exits = Product::where("title",$request->title)->where("id","<>",$id)->first();
        if($is_product_exits){
            return response()->json([
                "message" => 403,
                "message_text" => "EL NOMBRE DEL PRODUCTO YA EXISTE"
            ]);
        }

        $is_product_sku_exits = Product::where("sku",$request->sku)->where("id","<>",$id)->first();
        if($is_product_sku_exits){
            return response()->json([
                "message" => 403,
                "message_text" => "EL SKU DEL PRODUCTO YA EXISTE"
            ]);
        }

        $product = Product::findOrFail($id);

        $data = $request->except(['image', 'imagen']);
        if (array_key_exists('description', $data) && $data['description'] === null) {
            $data['description'] = '';
        }
        $product->update($data);

        if($request->hasFile("image")){
            if($product->imagen && Storage::disk('public')->exists($product->imagen)){
                Storage::disk('public')->delete($product->imagen);
            }
            $path = $request->file("image")->store('products', 'public');
            $product->update([
                "imagen" => $path,
            ]);
        }
        return response()->json([
            "message" => 200,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        Gate::authorize("delete",Product::class);
        $product = Product::findOrFail($id);
        $product->delete();

        return response()->json([
            "message" => 200,
        ]);
    }
}
