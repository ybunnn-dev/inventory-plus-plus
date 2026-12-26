<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Personnel;
use App\Models\Product;
use App\Models\VatRate;
use Illuminate\Http\Request;

trait ResolvesStoreContext
{
    protected function resolveCurrentPersonnel(Request $request): ?Personnel
    {
        $user = $request->user();

        if (! $user) {
            return null;
        }

        return Personnel::query()
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->first();
    }

    protected function resolveActiveVatRate(?Personnel $personnel): float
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

    protected function resolveProductImageUrl(Product $product): ?string
    {
        if (! $product->primaryImage) {
            return null;
        }

        $version = $product->primaryImage->checksum
            ? substr($product->primaryImage->checksum, 0, 8)
            : $product->primaryImage->updated_at?->timestamp;

        return route('products.image', ['product' => $product->id])
            . ($version ? "?v={$version}" : '');
    }
}
