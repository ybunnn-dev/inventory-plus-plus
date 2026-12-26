<script setup>
import { ref, reactive, computed, watch } from 'vue';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    mode: {
        type: String,
        default: 'add', // 'add' | 'edit'
    },
    entry: {
        type: Object,
        default: null,
    },
    defaultCost: {
        type: Number,
        default: 0,
    },
    sku: {
        type: String,
        default: '',
    },
    productName: {
        type: String,
        default: '',
    },
    submitting: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['close', 'save']);

const toLocalDatetimeInput = (value) => {
    const date = value ? new Date(value) : new Date();
    if (Number.isNaN(date.getTime())) return '';
    const pad = (n) => String(n).padStart(2, '0');
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
};

const form = reactive({
    type: 'stock_in',
    qty: '',
    unit_cost: '',
    reference: '',
    note: '',
    created_at: '',
});

const errors = ref({});

const isEditMode = computed(() => props.mode === 'edit' && Boolean(props.entry));
const isAdjustment = computed(() => form.type === 'adjustment');

const movementTypeOptions = [
    { value: 'stock_in', label: 'Stock In (Batch Restock)' },
    { value: 'sale', label: 'Sale' },
    { value: 'stock_out', label: 'Stock Out (Damage / Loss)' },
    { value: 'adjustment', label: 'Inventory Adjustment (+/-)' },
];

watch(
    () => props.show,
    (visible) => {
        if (!visible) return;
        errors.value = {};

        if (isEditMode.value) {
            const rawQty = Number(props.entry.qty_change) || 0;
            form.type = props.entry.type || 'stock_in';
            form.qty =
                form.type === 'adjustment'
                    ? String(rawQty)
                    : String(Math.abs(rawQty) || '');
            form.unit_cost =
                props.entry.unit_cost !== null && props.entry.unit_cost !== undefined
                    ? String(props.entry.unit_cost)
                    : String(props.defaultCost || 0);
            form.reference = props.entry.reference ?? '';
            form.note = props.entry.note ?? '';
            form.created_at = toLocalDatetimeInput(props.entry.created_at);
        } else {
            form.type = 'stock_in';
            form.qty = '';
            form.unit_cost = props.defaultCost > 0 ? String(props.defaultCost) : '';
            form.reference = '';
            form.note = '';
            form.created_at = toLocalDatetimeInput();
        }
    }
);

const signedQtyChange = computed(() => {
    const parsed = parseInt(form.qty, 10);
    if (Number.isNaN(parsed) || parsed === 0) return 0;
    if (form.type === 'stock_in') return Math.abs(parsed);
    if (form.type === 'sale' || form.type === 'stock_out') return -Math.abs(parsed);
    return parsed; // adjustment keeps explicit + or - sign
});

const numericUnitCost = computed(() => Math.max(0, Number(form.unit_cost) || 0));

const batchTotalCost = computed(
    () => Math.round(Math.abs(signedQtyChange.value) * numericUnitCost.value * 100) / 100
);

const formatPeso = (val) =>
    Number(val || 0).toLocaleString('en-PH', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });

const validate = () => {
    const nextErrors = {};
    const parsedQty = Number(form.qty);

    if (form.qty === '' || !Number.isInteger(parsedQty) || parsedQty === 0) {
        nextErrors.qty = isAdjustment.value
            ? 'Enter a non-zero whole number (e.g., 5 or -2).'
            : 'Enter a whole quantity of at least 1.';
    } else if (!isAdjustment.value && parsedQty < 1) {
        nextErrors.qty = 'Quantity must be at least 1.';
    }

    if (form.unit_cost === '' || Number.isNaN(Number(form.unit_cost)) || Number(form.unit_cost) < 0) {
        nextErrors.unit_cost = 'Enter a valid unit cost (0 or higher).';
    }

    if (!form.created_at) {
        nextErrors.created_at = 'Date and time is required.';
    }

    errors.value = nextErrors;
    return Object.keys(nextErrors).length === 0;
};

const handleSubmit = () => {
    if (props.submitting || !validate()) return;

    emit('save', {
        id: isEditMode.value ? props.entry.id : null,
        type: form.type,
        qty_change: signedQtyChange.value,
        unit_cost: numericUnitCost.value,
        reference: form.reference.trim(),
        note: form.note.trim(),
        created_at: form.created_at,
    });
};
</script>

<template>
    <div
        v-if="show"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
        @click.self="!submitting && emit('close')"
    >
        <div class="w-full max-w-lg rounded-xl bg-white shadow-xl border border-gray-200 overflow-hidden">
            <!-- Header -->
            <div class="px-5 py-4 border-b border-gray-200 flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold text-gray-900">
                        {{ isEditMode ? 'Edit Inventory Entry' : 'Add Product Batch' }}
                    </h2>
                    <p class="text-xs text-gray-500 mt-0.5">
                        <span class="font-semibold text-gray-700">{{ productName || 'Product' }}</span>
                        <span v-if="sku" class="font-mono text-gray-400 ml-1">({{ sku }})</span>
                    </p>
                </div>

                <button
                    type="button"
                    aria-label="Close modal"
                    :disabled="submitting"
                    class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600 cursor-pointer disabled:opacity-50"
                    @click="emit('close')"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Form -->
            <form class="p-5 flex flex-col gap-4" novalidate @submit.prevent="handleSubmit">
                <!-- Movement Type (shown when editing; locked to Stock In when adding a batch) -->
                <div v-if="isEditMode" class="flex flex-col gap-1.5">
                    <label for="batch-type" class="text-xs font-semibold text-gray-700">
                        Movement Type <span class="text-red-500">*</span>
                    </label>
                    <select
                        id="batch-type"
                        v-model="form.type"
                        class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                    >
                        <option v-for="opt in movementTypeOptions" :key="opt.value" :value="opt.value">
                            {{ opt.label }}
                        </option>
                    </select>
                </div>

                <!-- Quantity & Unit Cost -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="flex flex-col gap-1.5">
                        <label for="batch-qty" class="text-xs font-semibold text-gray-700">
                            {{
                                isAdjustment
                                    ? 'Quantity Adjustment (+/-)'
                                    : form.type === 'stock_in'
                                      ? 'Batch Quantity (Units)'
                                      : 'Quantity (Units)'
                            }}
                            <span class="text-red-500">*</span>
                        </label>
                        <input
                            id="batch-qty"
                            v-model="form.qty"
                            type="number"
                            inputmode="numeric"
                            step="1"
                            :min="isAdjustment ? undefined : 1"
                            :placeholder="isAdjustment ? 'e.g., 5 or -2' : 'e.g., 24'"
                            class="w-full rounded-lg border px-3 py-2 text-sm text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2"
                            :class="
                                errors.qty
                                    ? 'border-red-400 focus:border-red-500 focus:ring-red-100'
                                    : 'border-gray-300 focus:border-blue-500 focus:ring-blue-100'
                            "
                        />
                        <p v-if="errors.qty" class="text-xs text-red-500">{{ errors.qty }}</p>
                        <p v-else class="text-[11px] text-gray-400">
                            {{
                                isAdjustment
                                    ? 'Use negative numbers to deduct stock.'
                                    : form.type === 'stock_in'
                                      ? 'Added directly to current stock.'
                                      : 'Deducted from current stock.'
                            }}
                        </p>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="batch-cost" class="text-xs font-semibold text-gray-700">
                            Unit Cost <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-sm text-gray-400">₱</span>
                            <input
                                id="batch-cost"
                                v-model="form.unit_cost"
                                type="number"
                                inputmode="decimal"
                                step="0.01"
                                min="0"
                                placeholder="0.00"
                                class="w-full rounded-lg border pl-7 pr-3 py-2 text-sm text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2"
                                :class="
                                    errors.unit_cost
                                        ? 'border-red-400 focus:border-red-500 focus:ring-red-100'
                                        : 'border-gray-300 focus:border-blue-500 focus:ring-blue-100'
                                "
                            />
                        </div>
                        <p v-if="errors.unit_cost" class="text-xs text-red-500">{{ errors.unit_cost }}</p>
                        <p v-else class="text-[11px] text-gray-400">
                            Supplier cost per unit for this batch.
                        </p>
                    </div>
                </div>

                <!-- Batch Total Cost Summary Box -->
                <div class="rounded-lg border border-blue-100 bg-blue-50/60 px-3.5 py-2.5 flex items-center justify-between text-xs">
                    <span class="text-gray-600 font-medium">
                        {{ form.type === 'stock_in' ? 'Batch Total Cost' : 'Movement Total Cost' }}
                        <span v-if="signedQtyChange !== 0" class="text-gray-400">
                            ({{ Math.abs(signedQtyChange) }} × ₱ {{ formatPeso(numericUnitCost) }})
                        </span>
                    </span>
                    <span class="text-sm font-bold text-gray-900 tabular-nums">
                        ₱ {{ formatPeso(batchTotalCost) }}
                    </span>
                </div>

                <!-- Reference & Date -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="flex flex-col gap-1.5">
                        <label for="batch-ref" class="text-xs font-semibold text-gray-700">
                            Batch / Reference No.
                        </label>
                        <input
                            id="batch-ref"
                            v-model="form.reference"
                            type="text"
                            placeholder="e.g., PO-095 or BATCH-01"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm font-mono text-gray-800 placeholder-gray-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                        />
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="batch-date" class="text-xs font-semibold text-gray-700">
                            Date &amp; Time <span class="text-red-500">*</span>
                        </label>
                        <input
                            id="batch-date"
                            v-model="form.created_at"
                            type="datetime-local"
                            class="w-full rounded-lg border px-3 py-2 text-sm text-gray-800 focus:outline-none focus:ring-2"
                            :class="
                                errors.created_at
                                    ? 'border-red-400 focus:border-red-500 focus:ring-red-100'
                                    : 'border-gray-300 focus:border-blue-500 focus:ring-blue-100'
                            "
                        />
                        <p v-if="errors.created_at" class="text-xs text-red-500">{{ errors.created_at }}</p>
                    </div>
                </div>

                <!-- Note / Supplier -->
                <div class="flex flex-col gap-1.5">
                    <label for="batch-note" class="text-xs font-semibold text-gray-700">
                        Supplier / Note
                    </label>
                    <input
                        id="batch-note"
                        v-model="form.note"
                        type="text"
                        placeholder="e.g., Puregold grocery restock — price increased by ₱0.50"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-800 placeholder-gray-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                    />
                </div>

                <!-- Footer -->
                <div class="flex items-center justify-end gap-2 pt-2 border-t border-gray-100">
                    <button
                        type="button"
                        :disabled="submitting"
                        class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 cursor-pointer disabled:opacity-50"
                        @click="emit('close')"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        :disabled="submitting"
                        class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 transition cursor-pointer disabled:opacity-50"
                    >
                        {{
                            submitting
                                ? 'Saving...'
                                : isEditMode
                                  ? 'Update Entry'
                                  : 'Add Batch'
                        }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>
