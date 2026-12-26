<script setup>
import { Head, Link } from '@inertiajs/vue3';
import MainLayout from '../../../layouts/main-layout.vue';
import ItemNameSkuIcon from './components/item-name-sku-icon.vue';
import ItemDetails from './components/item-details.vue';
import InventoryTable from './components/inventory-table.vue';
import BatchModal from './modals/batch-modal.vue';
import DeleteBatchModal from './modals/delete-batch-modal.vue';
import { formatPeso, useProductItem } from './item.js';

defineOptions({
    layout: MainLayout,
});

const props = defineProps({
    product: { type: Object, default: null },
    productId: { type: [Number, String], default: null },
    categories: { type: Array, default: null },
    inventoryLogs: { type: Array, default: null },
    vatRate: { type: Number, default: 0.12 },
    saveUrl: { type: String, default: null },
    deleteUrl: { type: String, default: null },
    batchStoreUrl: { type: String, default: null },
    batchBaseUrl: { type: String, default: null },
});

const {
    resolvedProduct,
    isEdit,
    categoryOptions,
    form,
    previewImage,
    imageError,
    brokenPreview,
    deleting,
    showDeleteModal,
    statusMessage,
    localLogs,
    batchModalOpen,
    batchModalMode,
    editingLog,
    deletingLog,
    batchSubmitting,
    hasCostInput,
    numericCost,
    numericPrice,
    numericStock,
    vatPercent,
    vatPreview,
    unitProfit,
    marginPercent,
    inventoryValue,
    updateField,
    onFileSelected,
    removeImage,
    generateSku,
    openAddBatchModal,
    openEditLogModal,
    closeBatchModal,
    handleSaveBatch,
    handleConfirmDeleteBatch,
    submit,
    confirmDelete,
} = useProductItem(props);
</script>

<template>
    <Head :title="isEdit ? 'Edit Product' : 'Add Product'" />

    <div class="p-6 lg:p-10 text-gray-700 flex flex-col gap-5">
        <!-- Header -->
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="flex flex-col gap-1">
                <Link
                    href="/products/list"
                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-blue-600 hover:text-blue-700 w-fit"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    Back to Products List
                </Link>

                <h1 class="font-bold text-3xl lg:text-4xl text-gray-900">
                    {{ isEdit ? 'Edit Product' : 'Add Product' }}
                </h1>
                <p class="text-sm text-gray-500">
                    {{
                        isEdit
                            ? `Manage details, cost, pricing, stock, and movement logs for ${resolvedProduct.sku}.`
                            : 'Register a new item for your sari-sari store inventory and POS.'
                    }}
                </p>
            </div>

            <button
                v-if="isEdit"
                type="button"
                class="inline-flex items-center gap-1.5 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2 text-sm font-semibold text-red-600 hover:bg-red-100 transition cursor-pointer"
                @click="showDeleteModal = true"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 7h12M9 7V5a1 1 0 011-1h4a1 1 0 011 1v2m-7 0v12a1 1 0 001 1h6a1 1 0 001-1V7" />
                </svg>
                Delete
            </button>
        </div>

        <!-- Status banner -->
        <div
            v-if="statusMessage"
            class="px-4 py-2.5 rounded-lg text-sm font-medium border"
            :class="
                statusMessage.type === 'success'
                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                    : 'bg-red-50 text-red-700 border-red-200'
            "
        >
            {{ statusMessage.text }}
        </div>

        <!-- Main Form + Live Preview -->
        <form
            class="grid grid-cols-1 xl:grid-cols-3 gap-5 items-start"
            novalidate
            @submit.prevent="submit"
        >
            <div class="xl:col-span-2 flex flex-col gap-5">
                <ItemNameSkuIcon
                    :name="form.name"
                    :sku="form.sku"
                    :preview-image="previewImage"
                    :image-error="imageError"
                    :errors="form.errors"
                    @update:name="updateField('name', $event)"
                    @update:sku="updateField('sku', $event)"
                    @file-selected="onFileSelected"
                    @remove-image="removeImage"
                    @generate-sku="generateSku"
                />

                <ItemDetails
                    :category="form.category"
                    :category-options="categoryOptions"
                    :cost="form.cost"
                    :price="form.price"
                    :stock="form.stock"
                    :tax-type="form.tax_type"
                    :vat-rate="vatRate"
                    :is-edit="isEdit"
                    :errors="form.errors"
                    @update:category="updateField('category', $event)"
                    @update:cost="updateField('cost', $event)"
                    @update:price="updateField('price', $event)"
                    @update:stock="updateField('stock', $event)"
                    @update:tax-type="updateField('tax_type', $event)"
                />

                <div class="rounded-xl border border-gray-200 bg-white px-5 py-4 shadow-sm flex flex-wrap items-center justify-end gap-2.5">
                    <Link
                        href="/products/list"
                        class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50 transition"
                    >
                        Cancel
                    </Link>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-700 transition cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        {{ form.processing ? 'Saving...' : isEdit ? 'Update Product' : 'Save Product' }}
                    </button>
                </div>
            </div>

            <!-- Right Column: POS Card Preview + Tax & Profit Preview -->
            <div class="xl:col-span-1 flex flex-col gap-4 xl:sticky xl:top-4">
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm flex flex-col gap-3">
                    <h2 class="text-sm font-bold uppercase tracking-wide text-gray-400">POS Card Preview</h2>

                    <div class="flex flex-col rounded-xl border border-gray-200 bg-white p-3">
                        <div class="w-full aspect-[4/3] rounded-lg bg-gray-100 overflow-hidden flex items-center justify-center mb-2.5">
                            <img
                                v-if="previewImage && !brokenPreview"
                                :src="previewImage"
                                :alt="form.name || 'Product preview'"
                                class="w-full h-full object-contain p-2"
                                @error="brokenPreview = true"
                            />
                            <svg
                                v-else
                                class="w-10 h-10 text-gray-300"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.5"
                                viewBox="0 0 24 24"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10" />
                            </svg>
                        </div>

                        <h3 class="text-sm font-semibold text-gray-800 text-center leading-snug line-clamp-2 min-h-[2.5rem] mb-2">
                            {{ form.name.trim() || 'Product Name' }}
                        </h3>

                        <div class="mt-auto pt-2 border-t border-gray-100 flex items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5 min-w-0 text-xs text-gray-500">
                                <svg class="w-3.5 h-3.5 text-blue-600 shrink-0" fill="currentColor" viewBox="0 0 16 16">
                                    <rect x="1" y="1" width="6" height="6" rx="1" />
                                    <rect x="9" y="1" width="6" height="6" rx="1" />
                                    <rect x="1" y="9" width="6" height="6" rx="1" />
                                    <rect x="9" y="9" width="6" height="6" rx="1" />
                                </svg>
                                <span class="truncate">{{ form.category.trim() || 'Category' }}</span>
                            </div>

                            <span class="text-sm font-bold text-gray-900 shrink-0">
                                ₱ {{ formatPeso(numericPrice) }}
                            </span>
                        </div>

                        <div class="mt-1 flex items-center justify-between text-[11px]">
                            <span class="text-gray-400 font-mono truncate">{{ form.sku.trim() || 'SKU-000' }}</span>
                            <span
                                :class="
                                    numericStock <= 0
                                        ? 'text-red-500 font-semibold'
                                        : numericStock <= 5
                                          ? 'text-amber-600 font-medium'
                                          : 'text-gray-400'
                                "
                            >
                                {{ numericStock <= 0 ? 'Out of stock' : `${numericStock} in stock` }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm flex flex-col gap-2 text-sm text-gray-600">
                    <h2 class="text-sm font-bold uppercase tracking-wide text-gray-400 mb-1">Per-Unit Tax &amp; Profit</h2>

                    <div class="flex justify-between">
                        <span>VATable Sales</span>
                        <span class="tabular-nums">₱ {{ formatPeso(vatPreview.vatableSales) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>VAT ({{ vatPercent }}%)</span>
                        <span class="tabular-nums">₱ {{ formatPeso(vatPreview.vatAmount) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Zero Rated Sales</span>
                        <span class="tabular-nums">₱ {{ formatPeso(vatPreview.zeroRatedSales) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>VAT-Exempt Sales</span>
                        <span class="tabular-nums">₱ {{ formatPeso(vatPreview.vatExemptSales) }}</span>
                    </div>

                    <div class="border-t border-gray-200 my-1"></div>

                    <div class="flex justify-between font-semibold text-gray-800">
                        <span>Selling Price (Gross)</span>
                        <span class="tabular-nums">₱ {{ formatPeso(vatPreview.gross) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Net Selling Price</span>
                        <span class="tabular-nums">₱ {{ formatPeso(vatPreview.netOfVat) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Unit Cost</span>
                        <span class="tabular-nums">
                            {{ hasCostInput ? `₱ ${formatPeso(numericCost)}` : '—' }}
                        </span>
                    </div>
                    <div class="flex justify-between font-bold">
                        <span class="text-gray-900">Gross Profit / Unit</span>
                        <span
                            v-if="hasCostInput"
                            class="tabular-nums"
                            :class="unitProfit < 0 ? 'text-red-600' : 'text-emerald-600'"
                        >
                            {{ unitProfit >= 0 ? '+' : '' }}₱ {{ formatPeso(unitProfit) }} ({{ marginPercent }}%)
                        </span>
                        <span v-else class="text-gray-300">—</span>
                    </div>

                    <div class="border-t border-gray-200 my-1"></div>

                    <div class="flex justify-between text-xs text-gray-500">
                        <span>Stock Value ({{ numericStock }} × cost)</span>
                        <span class="font-semibold text-gray-800 tabular-nums">
                            {{ hasCostInput ? `₱ ${formatPeso(inventoryValue)}` : '—' }}
                        </span>
                    </div>
                </div>
            </div>
        </form>

        <!-- Full-width Inventory & Cost History Table -->
        <InventoryTable
            :logs="localLogs"
            :is-edit="isEdit"
            :current-stock="numericStock"
            :current-cost="numericCost"
            :sku="form.sku"
            @add-batch="openAddBatchModal"
            @edit-log="openEditLogModal"
            @delete-log="deletingLog = $event"
        />

        <!-- Add / Edit Batch Modal -->
        <BatchModal
            :show="batchModalOpen"
            :mode="batchModalMode"
            :entry="editingLog"
            :default-cost="numericCost"
            :sku="form.sku"
            :product-name="form.name"
            :submitting="batchSubmitting"
            @close="closeBatchModal"
            @save="handleSaveBatch"
        />

        <!-- Delete Inventory Entry Modal -->
        <DeleteBatchModal
            :show="Boolean(deletingLog)"
            :entry="deletingLog"
            :submitting="batchSubmitting"
            @close="deletingLog = null"
            @confirm="handleConfirmDeleteBatch"
        />

        <!-- Delete product confirmation modal -->
        <div
            v-if="showDeleteModal && resolvedProduct"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
            @click.self="showDeleteModal = false"
        >
            <div class="w-full max-w-sm rounded-xl bg-white p-5 shadow-xl border border-gray-200 flex flex-col gap-3">
                <h2 class="text-lg font-bold text-gray-900">Delete product?</h2>
                <p class="text-sm text-gray-600">
                    Are you sure you want to remove
                    <span class="font-semibold text-gray-900">{{ resolvedProduct.name }}</span>
                    ({{ resolvedProduct.sku }})? This action cannot be undone.
                </p>
                <div class="flex items-center justify-end gap-2 pt-2">
                    <button
                        type="button"
                        :disabled="deleting"
                        class="rounded-lg border border-gray-300 px-3.5 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 cursor-pointer disabled:opacity-50"
                        @click="showDeleteModal = false"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        :disabled="deleting"
                        class="rounded-lg bg-red-600 px-3.5 py-2 text-sm font-semibold text-white hover:bg-red-700 cursor-pointer disabled:opacity-50"
                        @click="confirmDelete"
                    >
                        {{ deleting ? 'Deleting...' : 'Delete' }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
