<script setup>
import { ref, watch } from 'vue';

const props = defineProps({
    name: {
        type: String,
        default: '',
    },
    sku: {
        type: String,
        default: '',
    },
    previewImage: {
        type: String,
        default: null,
    },
    imageError: {
        type: String,
        default: '',
    },
    errors: {
        type: Object,
        default: () => ({}),
    },
});

const emit = defineEmits([
    'update:name',
    'update:sku',
    'file-selected',
    'remove-image',
    'generate-sku',
]);

const fileInput = ref(null);
const brokenPreview = ref(false);

watch(
    () => props.previewImage,
    () => {
        brokenPreview.value = false;
    }
);

const onFileChange = (event) => {
    const file = event.target.files?.[0];
    if (!file) return;
    emit('file-selected', file);
    event.target.value = '';
};
</script>

<template>
    <div class="rounded-xl border border-gray-200 bg-white p-5 lg:p-6 shadow-sm flex flex-col gap-5">
        <div class="border-b border-gray-100 pb-3">
            <h2 class="text-base font-bold text-gray-900">Identity & Icon</h2>
            <p class="text-xs text-gray-500 mt-0.5">
                Upload a product photo, set the display name, and assign a unique SKU or barcode.
            </p>
        </div>

        <!-- Product Image / Icon -->
        <div class="flex flex-col sm:flex-row sm:items-center gap-4">
            <div class="w-28 h-24 rounded-xl bg-gray-100 border border-gray-200 overflow-hidden shrink-0 flex items-center justify-center">
                <img
                    v-if="previewImage && !brokenPreview"
                    :src="previewImage"
                    :alt="name || 'Product icon preview'"
                    class="w-full h-full object-contain p-1.5"
                    @error="brokenPreview = true"
                />
                <svg
                    v-else
                    class="w-9 h-9 text-gray-300"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.5"
                    viewBox="0 0 24 24"
                >
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10" />
                </svg>
            </div>

            <div class="flex flex-col gap-1.5">
                <span class="text-sm font-semibold text-gray-800">
                    Product Image <span class="text-gray-400 font-normal">(Optional)</span>
                </span>
                <p class="text-xs text-gray-500">
                    JPG, PNG, or WEBP up to 2 MB. Shown on POS cards and product list rows.
                </p>

                <div class="flex flex-wrap items-center gap-2 mt-1">
                    <input
                        ref="fileInput"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        class="hidden"
                        @change="onFileChange"
                    />
                    <button
                        type="button"
                        class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 transition cursor-pointer"
                        @click="fileInput?.click()"
                    >
                        {{ previewImage ? 'Change Image' : 'Upload Image' }}
                    </button>
                    <button
                        v-if="previewImage"
                        type="button"
                        class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50 transition cursor-pointer"
                        @click="emit('remove-image')"
                    >
                        Remove
                    </button>
                </div>

                <p v-if="imageError || errors.image_file" class="text-xs text-red-500">
                    {{ imageError || errors.image_file }}
                </p>
            </div>
        </div>

        <!-- Product Name + SKU -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="flex flex-col gap-1.5">
                <label for="product-name" class="text-sm font-semibold text-gray-800">
                    Product Name <span class="text-red-500">*</span>
                </label>
                <input
                    id="product-name"
                    :value="name"
                    type="text"
                    placeholder="e.g., Lucky Me! Pancit Canton Original"
                    class="w-full rounded-lg border px-3.5 py-2.5 text-sm text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2"
                    :class="
                        errors.name
                            ? 'border-red-400 focus:border-red-500 focus:ring-red-100'
                            : 'border-gray-300 focus:border-blue-500 focus:ring-blue-100'
                    "
                    @input="emit('update:name', $event.target.value)"
                />
                <p v-if="errors.name" class="text-xs text-red-500">{{ errors.name }}</p>
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="product-sku" class="text-sm font-semibold text-gray-800">
                    SKU / Barcode <span class="text-red-500">*</span>
                </label>
                <div class="flex gap-2">
                    <input
                        id="product-sku"
                        :value="sku"
                        type="text"
                        placeholder="e.g., NDL-001"
                        class="flex-1 min-w-0 rounded-lg border px-3.5 py-2.5 text-sm font-mono text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2"
                        :class="
                            errors.sku
                                ? 'border-red-400 focus:border-red-500 focus:ring-red-100'
                                : 'border-gray-300 focus:border-blue-500 focus:ring-blue-100'
                        "
                        @input="emit('update:sku', $event.target.value)"
                    />
                    <button
                        type="button"
                        class="shrink-0 rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-100 transition cursor-pointer"
                        @click="emit('generate-sku')"
                    >
                        Generate
                    </button>
                </div>
                <p v-if="errors.sku" class="text-xs text-red-500">{{ errors.sku }}</p>
            </div>
        </div>
    </div>
</template>
