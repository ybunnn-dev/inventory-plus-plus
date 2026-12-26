<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Throwable;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Carbon\Carbon;

use App\Models\InventoryMovement;
use App\Models\Personnel;
use App\Models\ProductBatch;
use App\Models\User;
use App\Models\ProductImage;
use App\Models\Category;
use App\Models\Product;
use App\Models\TaxType;
use App\Models\VatRate;



class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        $personnel = $this->resolveCurrentPersonnel($request);

        $search = trim((string) $request->query('search', ''));
        $category = trim((string) $request->query('category', ''));
        $stockStatus = trim((string) $request->query('stock_status', ''));
        $taxType = trim((string) $request->query('tax_type', ''));

        $allowedSorts = ['name', 'category', 'price', 'stock'];
        $sort = (string) $request->query('sort', 'name');
        $sort = in_array($sort, $allowedSorts, true) ? $sort : 'name';

        $direction = strtolower((string) $request->query('direction', 'asc')) === 'desc'
            ? 'desc'
            : 'asc';

        $allowedPerPage = [10, 20, 50];
        $perPage = (int) $request->integer('per_page', 10);
        $perPage = in_array($perPage, $allowedPerPage, true) ? $perPage : 10;

        $filters = [
            'search' => $search,
            'category' => $category,
            'stock_status' => $stockStatus,
            'tax_type' => $taxType,
            'sort' => $sort,
            'direction' => $direction,
            'per_page' => $perPage,
        ];

        if (! $personnel) {
            $emptyPaginator = new LengthAwarePaginator([], 0, $perPage, 1, [
                'path' => $request->url(),
                'query' => $request->query(),
            ]);

            return Inertia::render('products/list/list', [
                'products' => $emptyPaginator,
                'categories' => null,
                'filters' => $filters,
                'vatRate' => 0.0,
                'saveUrl' => route('products.item.store'),
            ]);
        }

        $storeId = $personnel->store_id;

        $categories = Category::query()
            ->where('store_id', $storeId)
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('name')
            ->values()
            ->all();

        $query = Product::query()
            ->where('store_id', $storeId)
            ->with([
                'category:id,name',
                'taxType:id,code,name',
                // Metadata only — keeps raw BLOB bytes out of list queries
                'primaryImage:id,product_id,mime_type,checksum,updated_at',
            ]);

        if ($search !== '') {
            $term = '%' . Str::lower($search) . '%';
            $query->where(function ($sub) use ($term) {
                $sub->whereRaw('LOWER(name) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(sku) LIKE ?', [$term])
                    ->orWhereRaw("LOWER(COALESCE(barcode, '')) LIKE ?", [$term]);
            });
        }

        if ($category !== '') {
            $categoryLower = Str::lower($category);
            $query->whereHas('category', fn ($sub) => $sub->whereRaw('LOWER(name) = ?', [$categoryLower]));
        }

        if ($stockStatus === 'in_stock') {
            $query->whereColumn('current_stock', '>', 'reorder_level');
        } elseif ($stockStatus === 'low_stock') {
            $query->where('current_stock', '>', 0)
                ->whereColumn('current_stock', '<=', 'reorder_level');
        } elseif ($stockStatus === 'out_of_stock') {
            $query->where('current_stock', '<=', 0);
        }

        if (in_array($taxType, ['vatable', 'vat_exempt', 'zero_rated'], true)) {
            $query->whereHas('taxType', fn ($sub) => $sub->where('code', $taxType));
        }

        if ($sort === 'category') {
            $query->orderBy(
                Category::select('name')
                    ->whereColumn('categories.id', 'products.category_id')
                    ->limit(1),
                $direction
            );
        } else {
            $sortColumn = match ($sort) {
                'price' => 'selling_price',
                'stock' => 'current_stock',
                default => 'name',
            };
            $query->orderBy($sortColumn, $direction);
        }

        $products = $query
            ->orderBy('id', 'asc')
            ->paginate($perPage)
            ->withQueryString()
            ->through(function (Product $product) {
                $taxCode = $product->taxType?->code ?? 'vatable';

                $imageUrl = null;
                if ($product->primaryImage) {
                    $version = $product->primaryImage->checksum
                        ? substr($product->primaryImage->checksum, 0, 8)
                        : $product->primaryImage->updated_at?->timestamp;

                    $imageUrl = route('products.image', ['product' => $product->id])
                        . ($version ? "?v={$version}" : '');
                }

                return [
                    'id' => $product->id,
                    'sku' => $product->sku,
                    'name' => $product->name,
                    'category' => $product->category?->name ?? 'Uncategorized',
                    'cost' => (float) $product->current_cost,
                    'price' => (float) $product->selling_price,
                    'stock' => (int) $product->current_stock,
                    'reorder_level' => (int) $product->reorder_level,
                    'tax_type' => $taxCode,
                    'tax_type_label' => $product->taxType?->name ?? 'VATable',
                    'is_vat_exempt' => $taxCode === 'vat_exempt',
                    'is_zero_rated' => $taxCode === 'zero_rated',
                    'image' => $imageUrl,
                ];
            });

        return Inertia::render('products/list/list', [
            'products' => $products,
            'categories' => count($categories) > 0 ? $categories : null,
            'filters' => $filters,
            'vatRate' => $this->resolveActiveVatRate($personnel),
            'saveUrl' => route('products.item.store'),
        ]);
    }

    public function image(Request $request, string $product): HttpResponse
    {
        $personnel = $this->resolveCurrentPersonnel($request);

        if (! $personnel || ! Str::isUuid($product)) {
            abort(404);
        }

        $image = ProductImage::query()
            ->where('store_id', $personnel->store_id)
            ->where('product_id', $product)
            ->where('is_primary', true)
            ->first(['id', 'mime_type', 'checksum', 'image_data']);

        if (! $image) {
            abort(404);
        }

        $etag = $image->checksum ? '"' . $image->checksum . '"' : null;

        if ($etag && $request->headers->get('If-None-Match') === $etag) {
            return response('', 304, [
                'ETag' => $etag,
                'Cache-Control' => 'private, max-age=86400',
            ]);
        }

        $raw = $image->image_data;
        $bytes = is_resource($raw) ? stream_get_contents($raw) : $raw;

        if ($bytes === false || $bytes === null) {
            abort(404);
        }

        $headers = [
            'Content-Type' => $image->mime_type ?: 'application/octet-stream',
            'Content-Length' => (string) strlen($bytes),
            'Cache-Control' => 'private, max-age=86400',
        ];

        if ($etag) {
            $headers['ETag'] = $etag;
        }

        return response($bytes, 200, $headers);
    }

    public function create(Request $request): Response
    {
        $personnel = $this->resolveCurrentPersonnel($request);

        $categories = $personnel
            ? Category::query()
                ->where('store_id', $personnel->store_id)
                ->where('is_active', true)
                ->orderBy('name')
                ->pluck('name')
                ->values()
                ->all()
            : [];

        return Inertia::render('products/item/item', [
            'categories' => count($categories) > 0 ? $categories : null,
            'vatRate' => $this->resolveActiveVatRate($personnel),
            'saveUrl' => route('products.item.store'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $personnel = $this->resolveCurrentPersonnel($request);

        if (! $personnel) {
            return back()
                ->withErrors(['general' => 'Your account is not linked to an active store personnel record.'])
                ->withInput($request->except('image_file'));
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'sku' => [
                'required',
                'string',
                'max:60',
                // Intentionally includes soft-deleted rows to match the DB unique(store_id, sku) index
                Rule::unique('products', 'sku')->where('store_id', $personnel->store_id),
            ],
            'category' => ['required', 'string', 'max:100'],
            'cost' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'stock' => ['required', 'integer', 'min:0'],
            'tax_type' => ['required', 'string', Rule::in(['vatable', 'vat_exempt', 'zero_rated'])],
            'image_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $taxType = TaxType::query()
            ->where('code', $validated['tax_type'])
            ->where('is_active', true)
            ->first();

        if (! $taxType) {
            return back()
                ->withErrors(['tax_type' => 'Tax type not found. Run: php artisan db:seed --class=TaxTypeSeeder'])
                ->withInput($request->except('image_file'));
        }

        $now = now();
        $storeId = $personnel->store_id;
        $personnelId = $personnel->id;
        $name = trim($validated['name']);
        $sku = trim($validated['sku']);
        $categoryName = trim($validated['category']);
        $unitCost = round((float) $validated['cost'], 2);
        $sellingPrice = round((float) $validated['price'], 2);
        $initialStock = (int) $validated['stock'];

        try {
            DB::beginTransaction();

            // 1. Find, restore, or create category for this store
            $category = Category::withTrashed()
                ->where('store_id', $storeId)
                ->whereRaw('LOWER(name) = ?', [Str::lower($categoryName)])
                ->first();

            if ($category) {
                if ($category->trashed() || ! $category->is_active) {
                    $category->forceFill([
                        'is_active' => true,
                        'deleted_at' => null,
                        'synced_at' => null,
                    ])->save();
                }
            } else {
                $prefix = Str::of($categoryName)
                    ->replaceMatches('/[^a-zA-Z0-9]/', '')
                    ->substr(0, 3)
                    ->upper()
                    ->value() ?: 'ITM';

                $category = Category::create([
                    'store_id' => $storeId,
                    'name' => $categoryName,
                    'sku_prefix' => $prefix,
                    'is_active' => true,
                    'synced_at' => null,
                ]);
            }

            // 2. Product
            $product = Product::create([
                'store_id' => $storeId,
                'category_id' => $category->id,
                'tax_type_id' => $taxType->id,
                'sku' => $sku,
                'barcode' => null,
                'name' => $name,
                'description' => null,
                'unit' => 'pc',
                'current_cost' => $unitCost,
                'selling_price' => $sellingPrice,
                'current_stock' => $initialStock,
                'reorder_level' => 5,
                'is_active' => true,
                'synced_at' => null,
            ]);

            // 3. Initial retail pricing history row
            $product->pricings()->create([
                'store_id' => $storeId,
                'tax_type_id' => $taxType->id,
                'selling_price' => $sellingPrice,
                'is_latest' => true,
                'effective_from' => $now,
                'effective_to' => null,
                'set_by' => $personnelId,
                'reason' => 'Initial product price',
                'synced_at' => null,
            ]);

            // 4. Optional product image stored as BLOB
            if ($request->hasFile('image_file')) {
                $file = $request->file('image_file');
                $rawBytes = file_get_contents($file->getRealPath());

                if ($rawBytes === false) {
                    throw new \RuntimeException('Failed to read uploaded product image.');
                }

                $imageData = DB::getDriverName() === 'pgsql'
                    ? DB::raw("decode('" . bin2hex($rawBytes) . "', 'hex')")
                    : $rawBytes;

                $product->images()->create([
                    'store_id' => $storeId,
                    'filename' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType() ?: $file->getClientMimeType(),
                    'size_bytes' => $file->getSize(),
                    'checksum' => hash('sha256', $rawBytes),
                    'is_primary' => true,
                    'image_data' => $imageData,
                    'synced_at' => null,
                ]);
            }

            // 5. Opening batch + inventory movement (only when initial stock > 0)
            if ($initialStock > 0) {
                $totalCost = round($initialStock * $unitCost, 2);
                $referenceNo = Str::limit('INIT-' . $sku, 60, '');

                $batch = $product->batches()->create([
                    'store_id' => $storeId,
                    'reference_no' => $referenceNo,
                    'supplier_name' => null,
                    'quantity_received' => $initialStock,
                    'quantity_remaining' => $initialStock,
                    'unit_cost' => $unitCost,
                    'total_cost' => $totalCost,
                    'expiry_date' => null,
                    'received_at' => $now,
                    'recorded_by' => $personnelId,
                    'notes' => 'Initial stock on product creation',
                    'status' => 'active',
                    'synced_at' => null,
                ]);

                $product->inventoryMovements()->create([
                    'store_id' => $storeId,
                    'batch_id' => $batch->id,
                    'type' => 'stock_in',
                    'qty_change' => $initialStock,
                    'balance_after' => $initialStock,
                    'unit_cost' => $unitCost,
                    'total_cost' => $totalCost,
                    'avg_cost_after' => $unitCost,
                    'reference_type' => 'product_batch',
                    'reference_id' => $batch->id,
                    'reference' => $referenceNo,
                    'note' => 'Initial stock on product creation',
                    'recorded_by' => $personnelId,
                    'occurred_at' => $now,
                    'synced_at' => null,
                ]);
            }

            DB::commit();

            return back();
        } catch (QueryException $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            $sqlState = $e->errorInfo[0] ?? null;
            $driverCode = (int) ($e->errorInfo[1] ?? 0);
            $message = $e->getMessage();

            $isDuplicate = $sqlState === '23505'
                || $driverCode === 1062
                || ($sqlState === '23000' && $driverCode === 19 && str_contains(strtoupper($message), 'UNIQUE'));

            if ($isDuplicate) {
                if (str_contains(strtolower($message), 'sku')) {
                    return back()
                        ->withErrors(['sku' => 'That SKU already exists in this store.'])
                        ->withInput($request->except('image_file'));
                }

                return back()
                    ->withErrors(['general' => 'A conflicting record was created at the same time. Please try again.'])
                    ->withInput($request->except('image_file'));
            }

            Log::error('Database error while creating product', [
                'store_id' => $storeId,
                'personnel_id' => $personnelId,
                'sku' => $sku,
                'error' => $message,
            ]);

            return back()
                ->withErrors(['general' => 'Could not save the product due to a database error. Please try again.'])
                ->withInput($request->except('image_file'));
        } catch (Throwable $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            Log::error('Unexpected error while creating product', [
                'store_id' => $storeId,
                'personnel_id' => $personnelId,
                'sku' => $sku,
                'error' => $e->getMessage(),
            ]);

            return back()
                ->withErrors(['general' => 'Something went wrong while saving the product. Please try again.'])
                ->withInput($request->except('image_file'));
        }
    }

   public function info(Request $request, string $id): Response
    {
        $personnel = $this->resolveCurrentPersonnel($request);

        if (! $personnel) {
            abort(403, 'Your account is not linked to an active store personnel record.');
        }

        $storeId = $personnel->store_id;

        $product = Product::query()
            ->where('store_id', $storeId)
            ->with([
                'category:id,name',
                'taxType:id,code,name',
                'primaryImage:id,product_id,mime_type,checksum,updated_at',
            ])
            ->findOrFail($id);

        $categories = Category::query()
            ->where('store_id', $storeId)
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('name')
            ->values()
            ->all();

        $movements = $product->inventoryMovements()
            ->where('store_id', $storeId)
            ->orderBy('occurred_at', 'desc')
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $recorderNames = $this->resolveRecorderNames($storeId, $movements);

        $inventoryLogs = $movements->map(function (InventoryMovement $movement) use ($recorderNames) {
            $timestamp = $movement->occurred_at ?? $movement->created_at;

            return [
                'id' => $movement->id,
                'created_at' => $timestamp?->format('Y-m-d\TH:i:s'),
                'type' => $movement->type,
                'qty_change' => (int) $movement->qty_change,
                'balance_after' => $movement->balance_after !== null ? (int) $movement->balance_after : null,
                'unit_cost' => $movement->unit_cost !== null ? (float) $movement->unit_cost : null,
                'total_cost' => $movement->total_cost !== null ? (float) $movement->total_cost : null,
                'avg_cost_after' => $movement->avg_cost_after !== null ? (float) $movement->avg_cost_after : null,
                'reference' => $movement->reference,
                'note' => $movement->note,
                'recorded_by' => $movement->recorded_by
                    ? ($recorderNames[$movement->recorded_by] ?? 'Staff')
                    : 'System',
            ];
        })->values()->all();

        $taxCode = $product->taxType?->code ?? 'vatable';
        $imageUrl = null;

        if ($product->primaryImage) {
            $version = $product->primaryImage->checksum
                ? substr($product->primaryImage->checksum, 0, 8)
                : $product->primaryImage->updated_at?->timestamp;

            $imageUrl = route('products.image', ['product' => $product->id])
                . ($version ? "?v={$version}" : '');
        }

        return Inertia::render('products/item/item', [
            'product' => [
                'id' => $product->id,
                'sku' => $product->sku,
                'name' => $product->name,
                'category' => $product->category?->name ?? 'Uncategorized',
                'cost' => (float) $product->current_cost,
                'price' => (float) $product->selling_price,
                'stock' => (int) $product->current_stock,
                'reorder_level' => (int) $product->reorder_level,
                'tax_type' => $taxCode,
                'is_vat_exempt' => $taxCode === 'vat_exempt',
                'is_zero_rated' => $taxCode === 'zero_rated',
                'image' => $imageUrl,
            ],
            'productId' => $product->id,
            'categories' => count($categories) > 0 ? $categories : null,
            'inventoryLogs' => $inventoryLogs,
            'vatRate' => $this->resolveActiveVatRate($personnel),
            'saveUrl' => route('products.item.update', ['product' => $product->id]),
            'deleteUrl' => route('products.item.destroy', ['product' => $product->id]),
            'batchStoreUrl' => route('products.batches.store', ['product' => $product->id]),
            'batchBaseUrl' => '/products/batches',
        ]);
    }

    public function update(Request $request, string $product): RedirectResponse
    {
        $personnel = $this->resolveCurrentPersonnel($request);

        if (! $personnel) {
            return back()
                ->withErrors(['general' => 'Your account is not linked to an active store personnel record.'])
                ->withInput($request->except('image_file'));
        }

        $storeId = $personnel->store_id;
        $personnelId = $personnel->id;

        $record = Product::query()
            ->where('store_id', $storeId)
            ->findOrFail($product);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'sku' => [
                'required',
                'string',
                'max:60',
                Rule::unique('products', 'sku')
                    ->where('store_id', $storeId)
                    ->ignore($record->id),
            ],
            'category' => ['required', 'string', 'max:100'],
            'cost' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'stock' => ['required', 'integer', 'min:0'],
            'tax_type' => ['required', 'string', Rule::in(['vatable', 'vat_exempt', 'zero_rated'])],
            'image_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_image' => ['nullable', 'boolean'],
        ]);

        $taxType = TaxType::query()
            ->where('code', $validated['tax_type'])
            ->where('is_active', true)
            ->first();

        if (! $taxType) {
            return back()
                ->withErrors(['tax_type' => 'Tax type not found. Run: php artisan db:seed --class=TaxTypeSeeder'])
                ->withInput($request->except('image_file'));
        }

        $now = now();
        $name = trim($validated['name']);
        $sku = trim($validated['sku']);
        $categoryName = trim($validated['category']);
        $sellingPrice = round((float) $validated['price'], 2);
        $newStock = (int) $validated['stock'];

        try {
            DB::beginTransaction();

            // 1. Find, restore, or create category
            $category = $this->findOrCreateCategory($storeId, $categoryName);

            // 2. Detect pricing / tax change before updating
            $priceChanged = abs((float) $record->selling_price - $sellingPrice) >= 0.005;
            $taxChanged = $record->tax_type_id !== $taxType->id;
            $stockDelta = $newStock - (int) $record->current_stock;

            $updatePayload = [
                'category_id' => $category->id,
                'tax_type_id' => $taxType->id,
                'sku' => $sku,
                'name' => $name,
                'selling_price' => $sellingPrice,
                'current_stock' => $newStock,
                'synced_at' => null,
            ];

            if ($validated['cost'] !== null && ! $record->inventoryMovements()->where('type', 'stock_in')->exists()) {
                $updatePayload['current_cost'] = round((float) $validated['cost'], 2);
            }

            $record->forceFill($updatePayload)->save();

            // 3. Append retail pricing history row only when price or tax changed
            if ($priceChanged || $taxChanged) {
                $record->pricings()
                    ->where('is_latest', true)
                    ->update([
                        'is_latest' => false,
                        'effective_to' => $now,
                        'synced_at' => null,
                    ]);

                $record->pricings()->create([
                    'store_id' => $storeId,
                    'tax_type_id' => $taxType->id,
                    'selling_price' => $sellingPrice,
                    'is_latest' => true,
                    'effective_from' => $now,
                    'effective_to' => null,
                    'set_by' => $personnelId,
                    'reason' => $priceChanged ? 'Product price updated' : 'Tax classification updated',
                    'synced_at' => null,
                ]);
            }

            // 4. Replace or remove primary image BLOB
            if ($request->hasFile('image_file')) {
                $file = $request->file('image_file');
                $rawBytes = file_get_contents($file->getRealPath());

                if ($rawBytes === false) {
                    throw new \RuntimeException('Failed to read uploaded product image.');
                }

                $record->images()
                    ->where('is_primary', true)
                    ->update([
                        'is_primary' => false,
                        'synced_at' => null,
                    ]);

                $imageData = DB::getDriverName() === 'pgsql'
                    ? DB::raw("decode('" . bin2hex($rawBytes) . "', 'hex')")
                    : $rawBytes;

                $record->images()->create([
                    'store_id' => $storeId,
                    'filename' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType() ?: $file->getClientMimeType(),
                    'size_bytes' => $file->getSize(),
                    'checksum' => hash('sha256', $rawBytes),
                    'is_primary' => true,
                    'image_data' => $imageData,
                    'synced_at' => null,
                ]);
            } elseif ($request->boolean('remove_image')) {
                $record->images()
                    ->where('is_primary', true)
                    ->get()
                    ->each(function ($img) {
                        $img->forceFill(['is_primary' => false, 'synced_at' => null])->save();
                        $img->delete();
                    });
            }

            // 5. Keep inventory ledger in sync when stock is edited directly
            if ($stockDelta !== 0) {
                $unitCost = (float) $record->current_cost;

                $record->inventoryMovements()->create([
                    'store_id' => $storeId,
                    'batch_id' => null,
                    'type' => 'adjustment',
                    'qty_change' => $stockDelta,
                    'balance_after' => $newStock,
                    'unit_cost' => $unitCost,
                    'total_cost' => round(abs($stockDelta) * $unitCost, 2),
                    'avg_cost_after' => null,
                    'reference_type' => 'manual_edit',
                    'reference_id' => null,
                    'reference' => Str::limit('ADJ-' . $sku, 60, ''),
                    'note' => 'Stock adjusted from product edit form',
                    'recorded_by' => $personnelId,
                    'occurred_at' => $now,
                    'synced_at' => null,
                ]);

                $this->recalculateProductLedger($record, $storeId);
            }

            DB::commit();

            return back();
        } catch (QueryException $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            if ($this->isDuplicateKeyException($e)) {
                $message = strtolower($e->getMessage());

                if (str_contains($message, 'sku')) {
                    return back()
                        ->withErrors(['sku' => 'That SKU already exists in this store.'])
                        ->withInput($request->except('image_file'));
                }

                return back()
                    ->withErrors(['general' => 'A conflicting record was created at the same time. Please try again.'])
                    ->withInput($request->except('image_file'));
            }

            Log::error('Database error while updating product', [
                'product_id' => $record->id,
                'store_id' => $storeId,
                'error' => $e->getMessage(),
            ]);

            return back()
                ->withErrors(['general' => 'Could not update the product due to a database error. Please try again.'])
                ->withInput($request->except('image_file'));
        } catch (Throwable $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            Log::error('Unexpected error while updating product', [
                'product_id' => $record->id,
                'store_id' => $storeId,
                'error' => $e->getMessage(),
            ]);

            return back()
                ->withErrors(['general' => 'Something went wrong while updating the product. Please try again.'])
                ->withInput($request->except('image_file'));
        }
    }

    public function destroy(Request $request, string $product): RedirectResponse
    {
        $personnel = $this->resolveCurrentPersonnel($request);

        if (! $personnel) {
            return back()->withErrors(['general' => 'Your account is not linked to an active store personnel record.']);
        }

        $record = Product::query()
            ->where('store_id', $personnel->store_id)
            ->findOrFail($product);

        try {
            DB::beginTransaction();

            $record->forceFill(['is_active' => false, 'synced_at' => null])->save();
            $record->delete();

            DB::commit();

            return redirect()->route('products.list');
        } catch (Throwable $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            Log::error('Error while deleting product', [
                'product_id' => $record->id,
                'error' => $e->getMessage(),
            ]);

            return back()->withErrors(['general' => 'Could not delete the product. Please try again.']);
        }
    }

    public function storeBatch(Request $request, string $product): RedirectResponse
    {
        $personnel = $this->resolveCurrentPersonnel($request);

        if (! $personnel) {
            return back()->withErrors(['general' => 'Your account is not linked to an active store personnel record.']);
        }

        $storeId = $personnel->store_id;
        $personnelId = $personnel->id;

        $record = Product::query()
            ->where('store_id', $storeId)
            ->findOrFail($product);

        $validated = $request->validate([
            'type' => ['required', Rule::in(['stock_in'])],
            'qty_change' => ['required', 'integer', 'min:1'],
            'unit_cost' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'reference' => ['nullable', 'string', 'max:60'],
            'note' => ['nullable', 'string', 'max:500'],
            'created_at' => ['required', 'date'],
        ]);

        $qty = (int) $validated['qty_change'];
        $unitCost = round((float) $validated['unit_cost'], 2);
        $totalCost = round($qty * $unitCost, 2);
        $occurredAt = Carbon::parse($validated['created_at']);
        $referenceInput = trim((string) ($validated['reference'] ?? ''));
        $referenceNo = $referenceInput !== ''
            ? $referenceInput
            : Str::limit('BATCH-' . $occurredAt->format('YmdHis'), 60, '');
        $note = trim((string) ($validated['note'] ?? ''));

        try {
            DB::beginTransaction();

            $batch = $record->batches()->create([
                'store_id' => $storeId,
                'reference_no' => $referenceNo,
                'supplier_name' => null,
                'quantity_received' => $qty,
                'quantity_remaining' => $qty,
                'unit_cost' => $unitCost,
                'total_cost' => $totalCost,
                'expiry_date' => null,
                'received_at' => $occurredAt,
                'recorded_by' => $personnelId,
                'notes' => $note !== '' ? $note : 'Batch restock',
                'status' => 'active',
                'synced_at' => null,
            ]);

            $record->inventoryMovements()->create([
                'store_id' => $storeId,
                'batch_id' => $batch->id,
                'type' => 'stock_in',
                'qty_change' => $qty,
                'balance_after' => (int) $record->current_stock + $qty,
                'unit_cost' => $unitCost,
                'total_cost' => $totalCost,
                'avg_cost_after' => $unitCost,
                'reference_type' => 'product_batch',
                'reference_id' => $batch->id,
                'reference' => $referenceNo,
                'note' => $note !== '' ? $note : 'Batch restock',
                'recorded_by' => $personnelId,
                'occurred_at' => $occurredAt,
                'synced_at' => null,
            ]);

            $this->recalculateProductLedger($record, $storeId);

            DB::commit();

            return back();
        } catch (Throwable $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            Log::error('Error while adding product batch', [
                'product_id' => $record->id,
                'error' => $e->getMessage(),
            ]);

            return back()->withErrors(['general' => 'Could not save the batch. Please try again.']);
        }
    }

    public function updateBatch(Request $request, string $movement): RedirectResponse
    {
        $personnel = $this->resolveCurrentPersonnel($request);

        if (! $personnel) {
            return back()->withErrors(['general' => 'Your account is not linked to an active store personnel record.']);
        }

        $storeId = $personnel->store_id;

        $entry = InventoryMovement::query()
            ->where('store_id', $storeId)
            ->findOrFail($movement);

        $product = Product::query()
            ->where('store_id', $storeId)
            ->findOrFail($entry->product_id);

        $validated = $request->validate([
            'type' => ['required', Rule::in(['stock_in', 'sale', 'stock_out', 'adjustment'])],
            'qty_change' => ['required', 'integer', 'not_in:0'],
            'unit_cost' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'reference' => ['nullable', 'string', 'max:60'],
            'note' => ['nullable', 'string', 'max:500'],
            'created_at' => ['required', 'date'],
        ]);

        $rawQty = (int) $validated['qty_change'];
        $qtyChange = match ($validated['type']) {
            'stock_in' => abs($rawQty),
            'sale', 'stock_out' => -abs($rawQty),
            default => $rawQty,
        };

        $unitCost = round((float) $validated['unit_cost'], 2);
        $totalCost = round(abs($qtyChange) * $unitCost, 2);
        $occurredAt = Carbon::parse($validated['created_at']);
        $reference = trim((string) ($validated['reference'] ?? ''));
        $note = trim((string) ($validated['note'] ?? ''));

        try {
            DB::beginTransaction();

            if ($entry->batch_id && $entry->reference_type === 'product_batch') {
                $batch = ProductBatch::query()
                    ->where('store_id', $storeId)
                    ->find($entry->batch_id);

                if ($batch && $validated['type'] === 'stock_in') {
                    $qtyDiff = $qtyChange - (int) $entry->qty_change;

                    $batch->forceFill([
                        'reference_no' => $reference !== '' ? $reference : $batch->reference_no,
                        'quantity_received' => $qtyChange,
                        'quantity_remaining' => max(0, (int) $batch->quantity_remaining + $qtyDiff),
                        'unit_cost' => $unitCost,
                        'total_cost' => $totalCost,
                        'received_at' => $occurredAt,
                        'notes' => $note !== '' ? $note : null,
                        'synced_at' => null,
                    ])->save();
                }
            }

            $entry->forceFill([
                'type' => $validated['type'],
                'qty_change' => $qtyChange,
                'unit_cost' => $unitCost,
                'total_cost' => $totalCost,
                'reference' => $reference !== '' ? $reference : null,
                'note' => $note !== '' ? $note : null,
                'occurred_at' => $occurredAt,
                'synced_at' => null,
            ])->save();

            $this->recalculateProductLedger($product, $storeId);

            DB::commit();

            return back();
        } catch (Throwable $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            Log::error('Error while updating inventory entry', [
                'movement_id' => $entry->id,
                'error' => $e->getMessage(),
            ]);

            return back()->withErrors(['general' => 'Could not update the inventory entry. Please try again.']);
        }
    }

    public function destroyBatch(Request $request, string $movement): RedirectResponse
    {
        $personnel = $this->resolveCurrentPersonnel($request);

        if (! $personnel) {
            return back()->withErrors(['general' => 'Your account is not linked to an active store personnel record.']);
        }

        $storeId = $personnel->store_id;

        $entry = InventoryMovement::query()
            ->where('store_id', $storeId)
            ->findOrFail($movement);

        $product = Product::query()
            ->where('store_id', $storeId)
            ->findOrFail($entry->product_id);

        try {
            DB::beginTransaction();

            $batchId = $entry->reference_type === 'product_batch' ? $entry->batch_id : null;

            $entry->forceFill(['synced_at' => null])->save();
            $entry->delete();

            if ($batchId) {
                $batch = ProductBatch::query()
                    ->where('store_id', $storeId)
                    ->find($batchId);

                if ($batch) {
                    $batch->forceFill(['status' => 'void', 'synced_at' => null])->save();
                    $batch->delete();
                }
            }

            $this->recalculateProductLedger($product, $storeId);

            DB::commit();

            return back();
        } catch (Throwable $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            Log::error('Error while deleting inventory entry', [
                'movement_id' => $entry->id,
                'error' => $e->getMessage(),
            ]);

            return back()->withErrors(['general' => 'Could not delete the inventory entry. Please try again.']);
        }
    }

    private function findOrCreateCategory(string $storeId, string $categoryName): Category
    {
        $category = Category::withTrashed()
            ->where('store_id', $storeId)
            ->whereRaw('LOWER(name) = ?', [Str::lower($categoryName)])
            ->first();

        if ($category) {
            if ($category->trashed() || ! $category->is_active) {
                $category->forceFill([
                    'is_active' => true,
                    'deleted_at' => null,
                    'synced_at' => null,
                ])->save();
            }

            return $category;
        }

        $prefix = Str::of($categoryName)
            ->replaceMatches('/[^a-zA-Z0-9]/', '')
            ->substr(0, 3)
            ->upper()
            ->value() ?: 'ITM';

        return Category::create([
            'store_id' => $storeId,
            'name' => $categoryName,
            'sku_prefix' => $prefix,
            'is_active' => true,
            'synced_at' => null,
        ]);
    }

    private function recalculateProductLedger(Product $product, string $storeId): void
    {
        $movements = $product->inventoryMovements()
            ->where('store_id', $storeId)
            ->orderBy('occurred_at', 'asc')
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $runningStock = 0;
        $runningAvgCost = max(0.0, (float) $product->current_cost);

        if ($movements->isNotEmpty() && $movements->first()->type === 'stock_in') {
            $runningAvgCost = 0.0;
        }

        foreach ($movements as $entry) {
            $qty = (int) $entry->qty_change;
            $unitCost = $entry->unit_cost !== null
                ? max(0.0, (float) $entry->unit_cost)
                : $runningAvgCost;

            $avgCostAfter = null;

            if ($entry->type === 'stock_in' && $qty > 0) {
                $existingValue = max(0, $runningStock) * $runningAvgCost;
                $addedValue = $qty * $unitCost;
                $nextStock = $runningStock + $qty;

                $runningAvgCost = $nextStock > 0
                    ? round(($existingValue + $addedValue) / $nextStock, 2)
                    : $unitCost;
                $runningStock = $nextStock;
                $avgCostAfter = $runningAvgCost;
            } else {
                $runningStock = max(0, $runningStock + $qty);
            }

            $totalCost = round(abs($qty) * $unitCost, 2);

            $dirty = (int) $entry->balance_after !== $runningStock
                || abs((float) $entry->unit_cost - $unitCost) >= 0.005
                || abs((float) $entry->total_cost - $totalCost) >= 0.005
                || ($avgCostAfter === null && $entry->avg_cost_after !== null)
                || ($avgCostAfter !== null && abs((float) $entry->avg_cost_after - $avgCostAfter) >= 0.005);

            if ($dirty) {
                $entry->forceFill([
                    'balance_after' => $runningStock,
                    'unit_cost' => $unitCost,
                    'total_cost' => $totalCost,
                    'avg_cost_after' => $avgCostAfter,
                    'synced_at' => null,
                ])->save();
            }
        }

        $product->forceFill([
            'current_stock' => $runningStock,
            'current_cost' => $runningAvgCost,
            'synced_at' => null,
        ])->save();
    }

    private function resolveRecorderNames(string $storeId, $movements): array
    {
        $recorderIds = $movements->pluck('recorded_by')->filter()->unique()->values();

        if ($recorderIds->isEmpty()) {
            return [];
        }

        $personnels = Personnel::query()
            ->where('store_id', $storeId)
            ->whereIn('id', $recorderIds)
            ->get(['id', 'user_id']);

        $userNames = User::query()
            ->whereIn('id', $personnels->pluck('user_id')->filter()->unique())
            ->pluck('name', 'id');

        $map = [];
        foreach ($personnels as $rec) {
            $map[$rec->id] = $userNames[$rec->user_id] ?? 'Staff';
        }

        return $map;
    }

    private function isDuplicateKeyException(QueryException $e): bool
    {
        $sqlState = $e->errorInfo[0] ?? null;
        $driverCode = (int) ($e->errorInfo[1] ?? 0);

        return $sqlState === '23505'
            || $driverCode === 1062
            || ($sqlState === '23000' && $driverCode === 19 && str_contains(strtoupper($e->getMessage()), 'UNIQUE'));
    }


    private function resolveCurrentPersonnel(Request $request): ?Personnel
    {
        $user = $request->user();
        if (! $user) {
            return null;
        }

        return $user->personnel()
            ->where('is_active', true)
            ->whereHas('store')
            ->with('store')
            ->first();
    }

    private function resolveActiveVatRate(?Personnel $personnel): float
    {
        if (! $personnel || ! $personnel->store?->is_vat_registered) {
            return 0.0;
        }

        $today = now()->toDateString();

        $rate = VatRate::query()
            ->where(function ($query) use ($personnel) {
                $query->where('store_id', $personnel->store_id)
                    ->orWhereNull('store_id');
            })
            ->where('status', 'active')
            ->whereDate('effective_from', '<=', $today)
            ->where(function ($query) use ($today) {
                $query->whereNull('effective_to')
                    ->orWhereDate('effective_to', '>=', $today);
            })
            ->orderByRaw('CASE WHEN store_id IS NOT NULL THEN 0 ELSE 1 END')
            ->orderByDesc('effective_from')
            ->value('rate');

        return $rate !== null ? (float) $rate : 0.0;
    }
}
