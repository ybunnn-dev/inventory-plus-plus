<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesStoreContext;
use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\TaxType;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class ProductEntryController extends Controller
{
    use ResolvesStoreContext;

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

            $category = $this->findOrCreateCategory($storeId, $categoryName);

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

            if ($request->hasFile('image_file')) {
                $this->storePrimaryImage($product, $storeId, $request->file('image_file'));
            }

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

            if ($this->isDuplicateKeyException($e)) {
                $error = str_contains(strtolower($e->getMessage()), 'sku')
                    ? ['sku' => 'That SKU already exists in this store.']
                    : ['general' => 'A conflicting record was created at the same time. Please try again.'];

                return back()->withErrors($error)->withInput($request->except('image_file'));
            }

            Log::error('Database error while creating product', [
                'store_id' => $storeId,
                'personnel_id' => $personnelId,
                'sku' => $sku,
                'error' => $e->getMessage(),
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

            $category = $this->findOrCreateCategory($storeId, $categoryName);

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

            if (($validated['cost'] ?? null) !== null && ! $record->inventoryMovements()->where('type', 'stock_in')->exists()) {
                $updatePayload['current_cost'] = round((float) $validated['cost'], 2);
            }

            $record->forceFill($updatePayload)->save();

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

            if ($request->hasFile('image_file')) {
                $record->images()
                    ->where('is_primary', true)
                    ->update([
                        'is_primary' => false,
                        'synced_at' => null,
                    ]);

                $this->storePrimaryImage($record, $storeId, $request->file('image_file'));
            } elseif ($request->boolean('remove_image')) {
                $record->images()
                    ->where('is_primary', true)
                    ->get()
                    ->each(function ($img) {
                        $img->forceFill(['is_primary' => false, 'synced_at' => null])->save();
                        $img->delete();
                    });
            }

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
                $error = str_contains(strtolower($e->getMessage()), 'sku')
                    ? ['sku' => 'That SKU already exists in this store.']
                    : ['general' => 'A conflicting record was created at the same time. Please try again.'];

                return back()->withErrors($error)->withInput($request->except('image_file'));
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

    private function storePrimaryImage(Product $product, string $storeId, UploadedFile $file): void
    {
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

    private function isDuplicateKeyException(QueryException $e): bool
    {
        $sqlState = $e->errorInfo[0] ?? null;
        $driverCode = (int) ($e->errorInfo[1] ?? 0);

        return $sqlState === '23505'
            || $driverCode === 1062
            || ($sqlState === '23000' && $driverCode === 19 && str_contains(strtoupper($e->getMessage()), 'UNIQUE'));
    }
}
