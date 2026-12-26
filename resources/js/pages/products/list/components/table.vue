<script setup>
import { ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';

defineProps({
    items: {
        type: Array,
        default: () => [],
    },
    sort: {
        type: String,
        default: 'name',
    },
    direction: {
        type: String,
        default: 'asc',
    },
    loading: {
        type: Boolean,
        default: false,
    },
    hasActiveFilters: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['sort', 'delete', 'reset-filters']);

const brokenImages = ref({});

const formatPeso = (value) =>
    Number(value || 0).toLocaleString('en-PH', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });

const getStockMeta = (item) => {
    const qty = Number(item.stock) || 0;
    const reorderLevel = Number(item.reorder_level ?? 5);
    if (qty <= 0) {
        return { label: 'Out of Stock', classes: 'bg-red-50 text-red-700 border-red-200' };
    }
    if (qty <= reorderLevel) {
        return { label: 'Low Stock', classes: 'bg-amber-50 text-amber-700 border-amber-200' };
    }
    return { label: 'In Stock', classes: 'bg-emerald-50 text-emerald-700 border-emerald-200' };
};

const getTaxMeta = (item) => {
    if (item.is_zero_rated) {
        return { label: 'Zero-Rated', classes: 'bg-slate-100 text-slate-600' };
    }
    if (item.is_vat_exempt) {
        return { label: 'VAT-Exempt', classes: 'bg-indigo-50 text-indigo-700' };
    }
    return { label: 'VATable', classes: 'bg-blue-50 text-blue-700' };
};
</script>

<template>
    <div class="relative overflow-x-auto">
        <!-- Subtle loading overlay -->
        <div
            v-if="loading"
            class="absolute inset-0 z-10 bg-white/60 flex items-center justify-center"
        >
            <div class="flex items-center gap-2 rounded-lg bg-white px-3.5 py-2 shadow-sm border border-gray-200 text-xs font-medium text-blue-600">
                <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
                </svg>
                Updating...
            </div>
        </div>

        <table class="w-full min-w-[720px] text-left text-sm">
            <thead class="bg-gray-50 border-b border-gray-200 text-xs font-semibold uppercase tracking-wide text-gray-500">
                <tr>
                    <th class="px-4 py-3">
                        <button
                            type="button"
                            class="inline-flex items-center gap-1 hover:text-gray-800 uppercase cursor-pointer"
                            @click="emit('sort', 'name')"
                        >
                            Product
                            <svg class="w-3.5 h-3.5" viewBox="0 0 16 16" fill="currentColor">
                                <path
                                    d="M8 3l3.5 4h-7L8 3z"
                                    :class="sort === 'name' && direction === 'asc' ? 'text-blue-600' : 'text-gray-300'"
                                />
                                <path
                                    d="M8 13l-3.5-4h7L8 13z"
                                    :class="sort === 'name' && direction === 'desc' ? 'text-blue-600' : 'text-gray-300'"
                                />
                            </svg>
                        </button>
                    </th>

                    <th class="px-4 py-3">
                        <button
                            type="button"
                            class="inline-flex items-center gap-1 hover:text-gray-800 uppercase cursor-pointer"
                            @click="emit('sort', 'category')"
                        >
                            Category
                            <svg class="w-3.5 h-3.5" viewBox="0 0 16 16" fill="currentColor">
                                <path
                                    d="M8 3l3.5 4h-7L8 3z"
                                    :class="sort === 'category' && direction === 'asc' ? 'text-blue-600' : 'text-gray-300'"
                                />
                                <path
                                    d="M8 13l-3.5-4h7L8 13z"
                                    :class="sort === 'category' && direction === 'desc' ? 'text-blue-600' : 'text-gray-300'"
                                />
                            </svg>
                        </button>
                    </th>

                    <th class="px-4 py-3 text-right">
                        <button
                            type="button"
                            class="inline-flex items-center gap-1 hover:text-gray-800 uppercase cursor-pointer"
                            @click="emit('sort', 'price')"
                        >
                            Price
                            <svg class="w-3.5 h-3.5" viewBox="0 0 16 16" fill="currentColor">
                                <path
                                    d="M8 3l3.5 4h-7L8 3z"
                                    :class="sort === 'price' && direction === 'asc' ? 'text-blue-600' : 'text-gray-300'"
                                />
                                <path
                                    d="M8 13l-3.5-4h7L8 13z"
                                    :class="sort === 'price' && direction === 'desc' ? 'text-blue-600' : 'text-gray-300'"
                                />
                            </svg>
                        </button>
                    </th>

                    <th class="px-4 py-3">
                        <button
                            type="button"
                            class="inline-flex items-center gap-1 hover:text-gray-800 uppercase cursor-pointer"
                            @click="emit('sort', 'stock')"
                        >
                            Stock
                            <svg class="w-3.5 h-3.5" viewBox="0 0 16 16" fill="currentColor">
                                <path
                                    d="M8 3l3.5 4h-7L8 3z"
                                    :class="sort === 'stock' && direction === 'asc' ? 'text-blue-600' : 'text-gray-300'"
                                />
                                <path
                                    d="M8 13l-3.5-4h7L8 13z"
                                    :class="sort === 'stock' && direction === 'desc' ? 'text-blue-600' : 'text-gray-300'"
                                />
                            </svg>
                        </button>
                    </th>

                    <th class="px-4 py-3">Tax</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-gray-100">
                <!-- Empty state -->
                <tr v-if="!loading && items.length === 0">
                    <td colspan="6" class="px-4 py-14 text-center">
                        <svg class="w-10 h-10 mx-auto mb-2 text-gray-300" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10" />
                        </svg>
                        <p class="text-sm font-semibold text-gray-700">
                            {{ hasActiveFilters ? 'No matching products' : 'No products yet' }}
                        </p>
                        <p class="text-xs text-gray-400 mt-1">
                            {{
                                hasActiveFilters
                                    ? 'Try adjusting your search or filter selections.'
                                    : 'Add your first sari-sari store item to get started.'
                            }}
                        </p>
                        <button
                            v-if="hasActiveFilters"
                            type="button"
                            class="mt-3 rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 cursor-pointer"
                            @click="emit('reset-filters')"
                        >
                            Clear filters
                        </button>
                    </td>
                </tr>

                <!-- Product rows -->
                <tr
                    v-for="item in items"
                    :key="item.id"
                    class="hover:bg-gray-50/80 transition cursor-pointer"
                    @click="router.visit(`/products/${item.id}`)"
                >
                    <!-- Thumbnail + Name + SKU -->
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-lg bg-gray-100 border border-gray-200 overflow-hidden shrink-0 flex items-center justify-center">
                                <img
                                    v-if="item.image && !brokenImages[item.id]"
                                    :src="item.image"
                                    :alt="item.name"
                                    loading="lazy"
                                    class="w-full h-full object-contain p-1"
                                    @error="brokenImages[item.id] = true"
                                />
                                <svg
                                    v-else
                                    class="w-5 h-5 text-gray-300"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.5"
                                    viewBox="0 0 24 24"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <Link
                                    :href="`/products/${item.id}`"
                                    class="block font-semibold text-gray-900 hover:text-blue-600 truncate"
                                    @click.stop
                                >
                                    {{ item.name }}
                                </Link>
                                <p class="text-xs text-gray-400 font-mono">{{ item.sku }}</p>
                            </div>
                        </div>
                    </td>

                    <!-- Category -->
                    <td class="px-4 py-3">
                        <span class="inline-flex items-center gap-1.5 text-gray-600">
                            <svg class="w-3 h-3 text-blue-600 shrink-0" fill="currentColor" viewBox="0 0 16 16">
                                <rect x="1" y="1" width="6" height="6" rx="1" />
                                <rect x="9" y="1" width="6" height="6" rx="1" />
                                <rect x="1" y="9" width="6" height="6" rx="1" />
                                <rect x="9" y="9" width="6" height="6" rx="1" />
                            </svg>
                            {{ item.category || 'General' }}
                        </span>
                    </td>

                    <!-- Price -->
                    <td class="px-4 py-3 text-right font-semibold text-gray-900 whitespace-nowrap">
                        ₱ {{ formatPeso(item.price) }}
                    </td>

                    <!-- Stock -->
                    <td class="px-4 py-3 whitespace-nowrap">
                        <div class="flex items-center gap-2">
                            <span
                                class="inline-flex items-center rounded-full border px-2 py-0.5 text-[11px] font-medium"
                                :class="getStockMeta(item).classes"
                            >
                                {{ getStockMeta(item).label }}
                            </span>

                        </div>
                    </td>

                    <!-- Tax -->
                    <td class="px-4 py-3 whitespace-nowrap">
                        <span
                            class="inline-flex items-center rounded-md px-2 py-0.5 text-[11px] font-medium"
                            :class="getTaxMeta(item).classes"
                        >
                            {{ getTaxMeta(item).label }}
                        </span>
                    </td>

                    <!-- Actions -->
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        <div class="inline-flex items-center gap-1.5">
                            <Link
                                :href="`/products/${item.id}`"
                                title="Edit product"
                                class="inline-flex items-center justify-center rounded-lg border border-gray-200 p-1.5 text-gray-500 hover:border-blue-300 hover:bg-blue-50 hover:text-blue-600 transition"
                                @click.stop
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l2.651 2.651M7.5 19.5l-4 1 1-4L15.862 5.487a1.875 1.875 0 112.651 2.651L7.5 19.5z" />
                                </svg>
                            </Link>

                            <button
                                type="button"
                                title="Delete product"
                                class="inline-flex items-center justify-center rounded-lg border border-gray-200 p-1.5 text-gray-500 hover:border-red-300 hover:bg-red-50 hover:text-red-600 transition cursor-pointer"
                                @click.stop="emit('delete', item)"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 7h12M9 7V5a1 1 0 011-1h4a1 1 0 011 1v2m-7 0v12a1 1 0 001 1h6a1 1 0 001-1V7" />
                                </svg>
                            </button>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
