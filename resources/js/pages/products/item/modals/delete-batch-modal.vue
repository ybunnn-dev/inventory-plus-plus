<script setup>
defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    entry: {
        type: Object,
        default: null,
    },
    submitting: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['close', 'confirm']);

const formatPeso = (val) =>
    Number(val || 0).toLocaleString('en-PH', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });

const formatSignedQty = (qty) => {
    const num = Number(qty) || 0;
    return num > 0 ? `+${num}` : `${num}`;
};

const getTypeLabel = (type) => {
    switch (type) {
        case 'stock_in':
            return 'Stock In';
        case 'sale':
            return 'Sale';
        case 'stock_out':
            return 'Stock Out';
        case 'adjustment':
            return 'Adjustment';
        default:
            return type || 'Movement';
    }
};
</script>

<template>
    <div
        v-if="show && entry"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
        @click.self="!submitting && emit('close')"
    >
        <div class="w-full max-w-sm rounded-xl bg-white p-5 shadow-xl border border-gray-200 flex flex-col gap-3">
            <h2 class="text-lg font-bold text-gray-900">Delete inventory entry?</h2>

            <p class="text-sm text-gray-600">
                Remove this <span class="font-semibold text-gray-900">{{ getTypeLabel(entry.type) }}</span>
                entry (<span class="font-semibold text-gray-900">{{ formatSignedQty(entry.qty_change) }}</span> units
                <template v-if="entry.unit_cost !== null && entry.unit_cost !== undefined">
                    at <span class="font-semibold text-gray-900">₱ {{ formatPeso(entry.unit_cost) }}</span>
                </template>
                <template v-if="entry.reference">
                    · <span class="font-mono text-gray-800">{{ entry.reference }}</span>
                </template>)? Stock balances will recalculate automatically.
            </p>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button
                    type="button"
                    :disabled="submitting"
                    class="rounded-lg border border-gray-300 px-3.5 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 cursor-pointer disabled:opacity-50"
                    @click="emit('close')"
                >
                    Cancel
                </button>
                <button
                    type="button"
                    :disabled="submitting"
                    class="rounded-lg bg-red-600 px-3.5 py-2 text-sm font-semibold text-white hover:bg-red-700 cursor-pointer disabled:opacity-50"
                    @click="emit('confirm')"
                >
                    {{ submitting ? 'Deleting...' : 'Delete Entry' }}
                </button>
            </div>
        </div>
    </div>
</template>
