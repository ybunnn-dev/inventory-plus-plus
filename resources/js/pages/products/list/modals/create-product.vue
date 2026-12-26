<script setup>
import { useCreateProduct } from './create-product.js';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    categories: {
        type: Array,
        default: null,
    },
    vatRate: {
        type: Number,
        default: 0,
    },
    saveUrl: {
        type: String,
        default: '/products/item',
    },
});

const emit = defineEmits(['close', 'created']);

const {
    form,
    isCustomCategory,
    previewUrl,
    imageError,
    fileInput,
    categoryOptions,
    vatPercent,
    vatAmount,
    hasBothAmounts,
    unitProfit,
    marginPercent,
    stockMeta,
    taxOptions,
    formatPeso,
    closeModal,
    toggleCustomCategory,
    generateSku,
    onFileSelected,
    removeImage,
    submit,
} = useCreateProduct(props, emit);
</script>

<template>
    <div
        v-if="show"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
        @click.self="closeModal"
    >
        <div class="w-full max-w-2xl max-h-[92vh] rounded-xl bg-white shadow-xl border border-gray-200 flex flex-col overflow-hidden">
            <!-- Header -->
            <div class="px-5 py-4 border-b border-gray-200 flex items-start justify-between gap-3 shrink-0">
                <div>
                    <h2 class="text-lg font-bold text-gray-900">Add Product</h2>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Register a new item with its initial unit cost, selling price, stock, and tax type.
                    </p>
                </div>

                <button
                    type="button"
                    aria-label="Close modal"
                    :disabled="form.processing"
                    class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600 cursor-pointer disabled:opacity-50"
                    @click="closeModal"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Form -->
            <form class="flex-1 overflow-y-auto p-5 flex flex-col gap-5" novalidate @submit.prevent="submit">
                <!-- Validation banner -->
                <div
                    v-if="form.hasErrors"
                    class="rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-700"
                >
                    {{ form.errors.general || 'Please fix the highlighted fields before saving.' }}
                </div>


                <!-- Image + Name + SKU -->
                <div class="grid grid-cols-1 sm:grid-cols-[120px_1fr] gap-4 items-start">
                    <div class="flex flex-col gap-1.5">
                        <span class="text-xs font-semibold text-gray-700">Image</span>
                        <div class="relative w-[120px] h-[120px] rounded-lg border-2 border-dashed border-gray-300 bg-gray-50 overflow-hidden flex items-center justify-center">
                            <img
                                v-if="previewUrl"
                                :src="previewUrl"
                                :alt="form.name || 'Product preview'"
                                class="w-full h-full object-contain p-1.5"
                            />
                            <div v-else class="flex flex-col items-center gap-1 text-gray-400 px-2 text-center">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10" />
                                </svg>
                                <span class="text-[11px]">Optional</span>
                            </div>
                        </div>

                        <input
                            ref="fileInput"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            class="hidden"
                            @change="onFileSelected"
                        />

                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                class="text-xs font-semibold text-blue-600 hover:text-blue-700 cursor-pointer"
                                @click="fileInput?.click()"
                            >
                                {{ previewUrl ? 'Change' : 'Upload' }}
                            </button>
                            <button
                                v-if="previewUrl"
                                type="button"
                                class="text-xs font-semibold text-red-500 hover:text-red-600 cursor-pointer"
                                @click="removeImage"
                            >
                                Remove
                            </button>
                        </div>

                        <p v-if="imageError || form.errors.image_file" class="text-[11px] text-red-500 leading-tight">
                            {{ imageError || form.errors.image_file }}
                        </p>
                    </div>

                    <div class="flex flex-col gap-4 min-w-0">
                        <div class="flex flex-col gap-1.5">
                            <label for="modal-product-name" class="text-xs font-semibold text-gray-700">
                                Product Name <span class="text-red-500">*</span>
                            </label>
                            <input
                                id="modal-product-name"
                                v-model="form.name"
                                type="text"
                                placeholder="e.g., Lucky Me! Pancit Canton Original"
                                class="w-full rounded-lg border px-3 py-2 text-sm text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2"
                                :class="
                                    form.errors.name
                                        ? 'border-red-400 focus:border-red-500 focus:ring-red-100'
                                        : 'border-gray-300 focus:border-blue-500 focus:ring-blue-100'
                                "
                                @input="form.clearErrors('name')"
                            />
                            <p v-if="form.errors.name" class="text-xs text-red-500">{{ form.errors.name }}</p>
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <label for="modal-product-sku" class="text-xs font-semibold text-gray-700">
                                    SKU <span class="text-red-500">*</span>
                                </label>
                                <button
                                    type="button"
                                    class="text-xs font-semibold text-blue-600 hover:text-blue-700 cursor-pointer"
                                    @click="generateSku"
                                >
                                    Generate SKU
                                </button>
                            </div>
                            <input
                                id="modal-product-sku"
                                v-model="form.sku"
                                type="text"
                                placeholder="e.g., NDL-001"
                                class="w-full rounded-lg border px-3 py-2 text-sm font-mono text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2"
                                :class="
                                    form.errors.sku
                                        ? 'border-red-400 focus:border-red-500 focus:ring-red-100'
                                        : 'border-gray-300 focus:border-blue-500 focus:ring-blue-100'
                                "
                                @input="form.clearErrors('sku')"
                            />
                            <p v-if="form.errors.sku" class="text-xs text-red-500">{{ form.errors.sku }}</p>
                        </div>
                    </div>
                </div>

                <!-- Category, Stock, Unit Cost, Selling Price -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="flex flex-col gap-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <label for="modal-product-category" class="text-xs font-semibold text-gray-700">
                                Category <span class="text-red-500">*</span>
                            </label>
                            <button
                                type="button"
                                class="text-xs font-semibold text-blue-600 hover:text-blue-700 cursor-pointer"
                                @click="toggleCustomCategory"
                            >
                                {{ isCustomCategory ? 'Choose existing' : '+ New' }}
                            </button>
                        </div>

                        <select
                            v-if="!isCustomCategory"
                            id="modal-product-category"
                            v-model="form.category"
                            class="w-full rounded-lg border bg-white px-3 py-2 text-sm text-gray-800 focus:outline-none focus:ring-2"
                            :class="
                                form.errors.category
                                    ? 'border-red-400 focus:border-red-500 focus:ring-red-100'
                                    : 'border-gray-300 focus:border-blue-500 focus:ring-blue-100'
                            "
                            @change="form.clearErrors('category')"
                        >
                            <option value="">Select category</option>
                            <option v-for="cat in categoryOptions" :key="cat" :value="cat">
                                {{ cat }}
                            </option>
                        </select>

                        <input
                            v-else
                            id="modal-product-category"
                            v-model="form.category"
                            type="text"
                            placeholder="Enter new category"
                            class="w-full rounded-lg border px-3 py-2 text-sm text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2"
                            :class="
                                form.errors.category
                                    ? 'border-red-400 focus:border-red-500 focus:ring-red-100'
                                    : 'border-gray-300 focus:border-blue-500 focus:ring-blue-100'
                            "
                            @input="form.clearErrors('category')"
                        />
                        <p v-if="form.errors.category" class="text-xs text-red-500">{{ form.errors.category }}</p>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <label for="modal-product-stock" class="text-xs font-semibold text-gray-700">
                                Initial Stock <span class="text-red-500">*</span>
                            </label>
                            <span
                                class="inline-flex items-center rounded-full border px-2 py-0.5 text-[11px] font-medium"
                                :class="stockMeta.classes"
                            >
                                {{ stockMeta.label }}
                            </span>
                        </div>
                        <input
                            id="modal-product-stock"
                            v-model="form.stock"
                            type="number"
                            inputmode="numeric"
                            step="1"
                            min="0"
                            placeholder="0"
                            class="w-full rounded-lg border px-3 py-2 text-sm text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2"
                            :class="
                                form.errors.stock
                                    ? 'border-red-400 focus:border-red-500 focus:ring-red-100'
                                    : 'border-gray-300 focus:border-blue-500 focus:ring-blue-100'
                            "
                            @input="form.clearErrors('stock')"
                        />
                        <p v-if="form.errors.stock" class="text-xs text-red-500">{{ form.errors.stock }}</p>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="modal-product-cost" class="text-xs font-semibold text-gray-700">
                            Unit Cost <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-sm text-gray-400">₱</span>
                            <input
                                id="modal-product-cost"
                                v-model="form.cost"
                                type="number"
                                inputmode="decimal"
                                step="0.01"
                                min="0"
                                placeholder="0.00"
                                class="w-full rounded-lg border pl-7 pr-3 py-2 text-sm text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2"
                                :class="
                                    form.errors.cost
                                        ? 'border-red-400 focus:border-red-500 focus:ring-red-100'
                                        : 'border-gray-300 focus:border-blue-500 focus:ring-blue-100'
                                "
                                @input="form.clearErrors('cost')"
                            />
                        </div>
                        <p v-if="form.errors.cost" class="text-xs text-red-500">{{ form.errors.cost }}</p>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="modal-product-price" class="text-xs font-semibold text-gray-700">
                            Selling Price <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-sm text-gray-400">₱</span>
                            <input
                                id="modal-product-price"
                                v-model="form.price"
                                type="number"
                                inputmode="decimal"
                                step="0.01"
                                min="0"
                                placeholder="0.00"
                                class="w-full rounded-lg border pl-7 pr-3 py-2 text-sm text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2"
                                :class="
                                    form.errors.price
                                        ? 'border-red-400 focus:border-red-500 focus:ring-red-100'
                                        : 'border-gray-300 focus:border-blue-500 focus:ring-blue-100'
                                "
                                @input="form.clearErrors('price')"
                            />
                        </div>
                        <p v-if="form.errors.price" class="text-xs text-red-500">{{ form.errors.price }}</p>
                    </div>
                </div>

                <!-- Profit / Margin preview -->
                <div
                    v-if="hasBothAmounts"
                    class="rounded-lg border border-blue-100 bg-blue-50/60 px-3.5 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs"
                >
                    <span class="text-gray-600">
                        Est. profit{{ form.tax_type === 'vatable' && vatPercent > 0 ? ` (net of ${vatPercent}% VAT: ₱ ${formatPeso(vatAmount)})` : '' }}
                    </span>
                    <span
                        class="font-bold tabular-nums"
                        :class="unitProfit < 0 ? 'text-red-600' : 'text-emerald-700'"
                    >
                        {{ unitProfit >= 0 ? '+' : '' }}₱ {{ formatPeso(unitProfit) }} / unit ({{ marginPercent }}%)
                    </span>
                </div>

                <!-- Tax Classification -->
                <div class="flex flex-col gap-2">
                    <span class="text-xs font-semibold text-gray-700">Tax Classification</span>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <label
                            v-for="opt in taxOptions"
                            :key="opt.value"
                            class="flex items-start gap-2.5 rounded-lg border p-2.5 cursor-pointer transition"
                            :class="
                                form.tax_type === opt.value
                                    ? 'border-blue-500 bg-blue-50/50 ring-1 ring-blue-200'
                                    : 'border-gray-200 hover:border-gray-300 hover:bg-gray-50'
                            "
                        >
                            <input
                                v-model="form.tax_type"
                                type="radio"
                                name="modal_tax_type"
                                :value="opt.value"
                                class="mt-0.5 border-gray-300 text-blue-600 focus:ring-blue-500"
                                @change="form.clearErrors('tax_type')"
                            />
                            <span class="flex flex-col">
                                <span class="text-xs font-semibold text-gray-800">{{ opt.label }}</span>
                                <span class="text-[11px] text-gray-500">{{ opt.desc }}</span>
                            </span>
                        </label>
                    </div>
                    <p v-if="form.errors.tax_type" class="text-xs text-red-500">{{ form.errors.tax_type }}</p>
                </div>

                <!-- Footer -->
                <div class="flex items-center justify-end gap-2 pt-3 border-t border-gray-100">
                    <button
                        type="button"
                        :disabled="form.processing"
                        class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 cursor-pointer disabled:opacity-50"
                        @click="closeModal"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 transition cursor-pointer disabled:opacity-50"
                    >
                        {{ form.processing ? 'Saving...' : 'Save Product' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>
