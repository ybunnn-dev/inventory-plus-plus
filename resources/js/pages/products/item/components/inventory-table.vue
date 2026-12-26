<script setup>
import { ref, computed } from 'vue';

const props = defineProps({
    logs: {
        type: Array,
        default: () => [],
    },
    isEdit: {
        type: Boolean,
        default: false,
    },
    currentStock: {
        type: Number,
        default: 0,
    },
    currentCost: {
        type: Number,
        default: 0,
    },
    sku: {
        type: String,
        default: '',
    },
});

const emit = defineEmits(['add-batch', 'edit-log', 'delete-log']);

const typeFilter = ref('');

const filterOptions = [
    { value: '', label: 'All Movements' },
    { value: 'stock_in', label: 'Stock In' },
    { value: 'sale', label: 'Sale' },
    { value: 'stock_out', label: 'Stock Out' },
    { value: 'adjustment', label: 'Adjustment' },
];

const filteredLogs = computed(() => {
    if (!typeFilter.value) return props.logs;
    return props.logs.filter((log) => log.type === typeFilter.value);
});

const hasNumber = (val) =>
    val !== null && val !== undefined && val !== '' && !Number.isNaN(Number(val));

const formatPeso = (value) =>
    Number(value || 0).toLocaleString('en-PH', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });

const getTotalCost = (log) => {
    if (hasNumber(log.total_cost)) return Number(log.total_cost);
    if (!hasNumber(log.unit_cost)) return null;
    return Math.abs(Number(log.qty_change) || 0) * Number(log.unit_cost);
};

const showAvgAfter = (log) =>
    hasNumber(log.avg_cost_after) &&
    hasNumber(log.unit_cost) &&
    Math.abs(Number(log.avg_cost_after) - Number(log.unit_cost)) >= 0.005;

const getTypeMeta = (type) => {
    switch (type) {
        case 'stock_in':
            return { label: 'Stock In', classes: 'bg-emerald-50 text-emerald-700 border-emerald-200' };
        case 'sale':
            return { label: 'Sale', classes: 'bg-blue-50 text-blue-700 border-blue-200' };
        case 'stock_out':
            return { label: 'Stock Out', classes: 'bg-red-50 text-red-700 border-red-200' };
        case 'adjustment':
            return { label: 'Adjustment', classes: 'bg-amber-50 text-amber-700 border-amber-200' };
        default:
            return { label: type || 'Movement', classes: 'bg-gray-100 text-gray-600 border-gray-200' };
    }
};

const formatSignedQty = (qty) => {
    const num = Number(qty) || 0;
    return num > 0 ? `+${num}` : `${num}`;
};

const formatDateTime = (value) => {
    if (!value) return '—';
    const parsed = new Date(value);
    if (Number.isNaN(parsed.getTime())) return value;

    return parsed.toLocaleString('en-PH', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
        hour12: true,
    });
};
</script>

<template>
    <div class="rounded-xl border border-gray-200 bg-white shadow-sm overflow-hidden">
        <!-- Header, filter & Add Batch button -->
        <div class="px-5 py-4 border-b border-gray-200 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-gray-900">Inventory &amp; Cost History</h2>
                <p class="text-xs text-gray-500 mt-0.5">
                    <template v-if="isEdit">
                        Stock movements for <span class="font-mono font-semibold text-gray-700">{{ sku || 'this item' }}</span>
                        — Balance: <span class="font-semibold text-gray-800">{{ currentStock }}</span>
                        · Current Unit Cost: <span class="font-semibold text-gray-800">₱ {{ formatPeso(currentCost) }}</span>
                    </template>
                    <template v-else>
                        Save the product first, then use Add Batch to record restocks and supplier costs.
                    </template>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <select
                    v-if="isEdit && logs.length > 0"
                    v-model="typeFilter"
                    aria-label="Filter inventory movements"
                    class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs font-medium text-gray-700 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                >
                    <option v-for="opt in filterOptions" :key="opt.value" :value="opt.value">
                        {{ opt.label }}
                    </option>
                </select>

                <button
                    type="button"
                    :disabled="!isEdit"
                    :title="isEdit ? 'Record a new stock batch' : 'Save this product first before adding batches'"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-3.5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-blue-700 transition cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                    @click="emit('add-batch')"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" d="M12 5v14M5 12h14" />
                    </svg>
                    Add Batch
                </button>
            </div>
        </div>

        <!-- Table -->
        <div class="overflow-x-auto">
            <table class="w-full min-w-[920px] text-left text-sm">
                <thead class="bg-gray-50 border-b border-gray-200 text-xs font-semibold uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-5 py-3">Date &amp; Time</th>
                        <th class="px-5 py-3">Type</th>
                        <th class="px-5 py-3 text-right">Qty Change</th>
                        <th class="px-5 py-3 text-right">Balance</th>
                        <th class="px-5 py-3 text-right">Unit Cost</th>
                        <th class="px-5 py-3 text-right">Total Cost</th>
                        <th class="px-5 py-3">Reference / Note</th>
                        <th class="px-5 py-3">Recorded By</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100">
                    <tr v-if="!isEdit">
                        <td colspan="9" class="px-5 py-10 text-center text-sm text-gray-400">
                            No inventory history yet. Save the product to initialize stock and batch tracking.
                        </td>
                    </tr>

                    <tr v-else-if="filteredLogs.length === 0">
                        <td colspan="9" class="px-5 py-10 text-center text-sm text-gray-400">
                            {{
                                typeFilter
                                    ? 'No movements match the selected filter.'
                                    : 'No stock movements recorded yet. Click "Add Batch" to log incoming stock.'
                            }}
                        </td>
                    </tr>

                    <tr
                        v-for="log in filteredLogs"
                        :key="log.id"
                        class="hover:bg-gray-50/80 transition"
                    >
                        <td class="px-5 py-3 text-xs text-gray-600 whitespace-nowrap">
                            {{ formatDateTime(log.created_at) }}
                        </td>

                        <td class="px-5 py-3 whitespace-nowrap">
                            <span
                                class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-medium"
                                :class="getTypeMeta(log.type).classes"
                            >
                                {{ getTypeMeta(log.type).label }}
                            </span>
                        </td>

                        <td
                            class="px-5 py-3 text-right font-semibold tabular-nums whitespace-nowrap"
                            :class="
                                Number(log.qty_change) > 0
                                    ? 'text-emerald-600'
                                    : Number(log.qty_change) < 0
                                      ? 'text-red-600'
                                      : 'text-gray-600'
                            "
                        >
                            {{ formatSignedQty(log.qty_change) }}
                        </td>

                        <td class="px-5 py-3 text-right font-semibold text-gray-800 tabular-nums whitespace-nowrap">
                            {{ log.balance_after ?? '—' }}
                        </td>

                        <td class="px-5 py-3 text-right tabular-nums whitespace-nowrap">
                            <p v-if="hasNumber(log.unit_cost)" class="text-xs font-medium text-gray-700">
                                ₱ {{ formatPeso(log.unit_cost) }}
                            </p>
                            <p v-else class="text-xs text-gray-300">—</p>
                            <p v-if="showAvgAfter(log)" class="text-[11px] text-gray-400">
                                Avg: ₱ {{ formatPeso(log.avg_cost_after) }}
                            </p>
                        </td>

                        <td class="px-5 py-3 text-right text-xs font-semibold text-gray-900 tabular-nums whitespace-nowrap">
                            <span v-if="getTotalCost(log) !== null">₱ {{ formatPeso(getTotalCost(log)) }}</span>
                            <span v-else class="text-gray-300">—</span>
                        </td>

                        <td class="px-5 py-3 text-xs text-gray-600">
                            <span v-if="log.reference" class="font-mono font-semibold text-gray-800 mr-1.5">
                                {{ log.reference }}
                            </span>
                            <span>{{ log.note || '—' }}</span>
                        </td>

                        <td class="px-5 py-3 text-xs text-gray-500 whitespace-nowrap">
                            {{ log.recorded_by || 'System' }}
                        </td>

                        <td class="px-5 py-3 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <button
                                    type="button"
                                    title="Edit entry"
                                    class="inline-flex items-center justify-center rounded-lg border border-gray-200 p-1.5 text-gray-500 hover:border-blue-300 hover:bg-blue-50 hover:text-blue-600 transition cursor-pointer"
                                    @click="emit('edit-log', log)"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l2.651 2.651M7.5 19.5l-4 1 1-4L15.862 5.487a1.875 1.875 0 112.651 2.651L7.5 19.5z" />
                                    </svg>
                                </button>

                                <button
                                    type="button"
                                    title="Delete entry"
                                    class="inline-flex items-center justify-center rounded-lg border border-gray-200 p-1.5 text-gray-500 hover:border-red-300 hover:bg-red-50 hover:text-red-600 transition cursor-pointer"
                                    @click="emit('delete-log', log)"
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
    </div>
</template>
