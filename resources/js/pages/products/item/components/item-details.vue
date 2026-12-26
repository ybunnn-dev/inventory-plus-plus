<script setup>
import { ref, computed, watch } from 'vue';

const props = defineProps({
    category: {
        type: String,
        default: '',
    },
    categoryOptions: {
        type: Array,
        default: () => [],
    },
    price: {
        type: [Number, String],
        default: '',
    },
    stock: {
        type: [Number, String],
        default: 0,
    },
    taxType: {
        type: String,
        default: 'vatable',
    },
    vatRate: {
        type: Number,
        default: 0.12,
    },
    isEdit: {
        type: Boolean,
        default: false,
    },
    errors: {
        type: Object,
        default: () => ({}),
    },
});

const emit = defineEmits([
    'update:category',
    'update:price',
    'update:stock',
    'update:taxType',
]);

const isCustomCategory = ref(false);

watch(
    () => props.isEdit,
    () => {
        isCustomCategory.value = false;
    }
);

const numericStock = computed(() => Math.max(0, parseInt(props.stock, 10) || 0));
const vatPercent = computed(() => Math.round(props.vatRate * 100));

const stockMeta = computed(() => {
    if (numericStock.value <= 0) {
        return { label: 'Out of Stock', classes: 'bg-red-50 text-red-700 border-red-200' };
    }
    if (numericStock.value <= 5) {
        return { label: 'Low Stock', classes: 'bg-amber-50 text-amber-700 border-amber-200' };
    }
    return { label: 'In Stock', classes: 'bg-emerald-50 text-emerald-700 border-emerald-200' };
});

const taxOptions = computed(() => [
    {
        value: 'vatable',
        label: 'VATable',
        desc: props.vatRate > 0 ? `Includes ${vatPercent.value}% VAT` : 'Standard taxable item',
    },
    {
        value: 'vat_exempt',
        label: 'VAT-Exempt',
        desc: 'Exempt from VAT',
    },
    {
        value: 'zero_rated',
        label: 'Zero-Rated',
        desc: '0% VAT rate',
    },
]);

const toggleCustomCategory = () => {
    isCustomCategory.value = !isCustomCategory.value;
    emit('update:category', '');
};
</script>

<template>
    <div class="rounded-xl border border-gray-200 bg-white p-5 lg:p-6 shadow-sm flex flex-col gap-5">
        <div class="border-b border-gray-100 pb-3">
            <h2 class="text-base font-bold text-gray-900">Item Details</h2>
            <p class="text-xs text-gray-500 mt-0.5">
                Configure category, selling price, stock quantity, and VAT classification.
            </p>
        </div>

        <!-- Category + Price + Stock -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="flex flex-col gap-1.5">
                <div class="flex items-center justify-between gap-2">
                    <label for="product-category" class="text-sm font-semibold text-gray-800">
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
                    id="product-category"
                    :value="category"
                    class="w-full rounded-lg border bg-white px-3.5 py-2.5 text-sm text-gray-800 focus:outline-none focus:ring-2"
                    :class="
                        errors.category
                            ? 'border-red-400 focus:border-red-500 focus:ring-red-100'
                            : 'border-gray-300 focus:border-blue-500 focus:ring-blue-100'
                    "
                    @change="emit('update:category', $event.target.value)"
                >
                    <option value="">Select category</option>
                    <option v-for="cat in categoryOptions" :key="cat" :value="cat">
                        {{ cat }}
                    </option>
                </select>

                <input
                    v-else
                    id="product-category"
                    :value="category"
                    type="text"
                    placeholder="Enter new category"
                    class="w-full rounded-lg border px-3.5 py-2.5 text-sm text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2"
                    :class="
                        errors.category
                            ? 'border-red-400 focus:border-red-500 focus:ring-red-100'
                            : 'border-gray-300 focus:border-blue-500 focus:ring-blue-100'
                    "
                    @input="emit('update:category', $event.target.value)"
                />
                <p v-if="errors.category" class="text-xs text-red-500">{{ errors.category }}</p>
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="product-price" class="text-sm font-semibold text-gray-800">
                    Selling Price <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                    <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-sm text-gray-400">₱</span>
                    <input
                        id="product-price"
                        :value="price"
                        type="number"
                        inputmode="decimal"
                        step="0.01"
                        min="0"
                        placeholder="0.00"
                        class="w-full rounded-lg border pl-8 pr-3.5 py-2.5 text-sm text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2"
                        :class="
                            errors.price
                                ? 'border-red-400 focus:border-red-500 focus:ring-red-100'
                                : 'border-gray-300 focus:border-blue-500 focus:ring-blue-100'
                        "
                        @input="emit('update:price', $event.target.value)"
                    />
                </div>
                <p v-if="errors.price" class="text-xs text-red-500">{{ errors.price }}</p>
            </div>

            <div class="flex flex-col gap-1.5">
                <div class="flex items-center justify-between gap-2">
                    <label for="product-stock" class="text-sm font-semibold text-gray-800">
                        {{ isEdit ? 'Current Stock' : 'Initial Stock' }} <span class="text-red-500">*</span>
                    </label>
                    <span
                        class="inline-flex items-center rounded-full border px-2 py-0.5 text-[11px] font-medium"
                        :class="stockMeta.classes"
                    >
                        {{ stockMeta.label }}
                    </span>
                </div>
                <input
                    id="product-stock"
                    :value="stock"
                    type="number"
                    inputmode="numeric"
                    step="1"
                    min="0"
                    placeholder="0"
                    class="w-full rounded-lg border px-3.5 py-2.5 text-sm text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2"
                    :class="
                        errors.stock
                            ? 'border-red-400 focus:border-red-500 focus:ring-red-100'
                            : 'border-gray-300 focus:border-blue-500 focus:ring-blue-100'
                    "
                    @input="emit('update:stock', $event.target.value)"
                />
                <p v-if="errors.stock" class="text-xs text-red-500">{{ errors.stock }}</p>
            </div>
        </div>

        <!-- Tax Classification -->
        <div class="flex flex-col gap-2">
            <span class="text-sm font-semibold text-gray-800">Tax Classification</span>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                <label
                    v-for="opt in taxOptions"
                    :key="opt.value"
                    class="flex items-start gap-2.5 rounded-lg border p-3 cursor-pointer transition"
                    :class="
                        taxType === opt.value
                            ? 'border-blue-500 bg-blue-50/50 ring-1 ring-blue-200'
                            : 'border-gray-200 hover:border-gray-300 hover:bg-gray-50'
                    "
                >
                    <input
                        type="radio"
                        name="tax_type"
                        :value="opt.value"
                        :checked="taxType === opt.value"
                        class="mt-0.5 border-gray-300 text-blue-600 focus:ring-blue-500"
                        @change="emit('update:taxType', opt.value)"
                    />
                    <span class="flex flex-col">
                        <span class="text-sm font-semibold text-gray-800">{{ opt.label }}</span>
                        <span class="text-xs text-gray-500">{{ opt.desc }}</span>
                    </span>
                </label>
            </div>
        </div>
    </div>
</template>
