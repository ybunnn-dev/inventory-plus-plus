<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesStoreContext;
use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Personnel;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ProductViewController extends Controller
{
    use ResolvesStoreContext;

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
                    'image' => $this->resolveProductImageUrl($product),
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
                'image' => $this->resolveProductImageUrl($product),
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
}
