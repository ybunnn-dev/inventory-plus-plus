<script setup>
import { ref, reactive, computed, watch } from 'vue';

const props = defineProps({
    cart: {
        type: Array,
        default: () => [],
    },
    vatRate: {
        type: Number,
        default: 0.12,
    },
    processing: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['update-qty', 'remove-item', 'process-payment']);

const isSplitPayment = ref(false);
const paymentMethod = ref('cash'); // 'cash' | 'gcash' | 'paymaya'
const amountReceived = ref('');
const referenceNo = ref('');

const split = reactive({
    cash: '',
    gcash: '',
    paymaya: '',
});

const splitRefs = reactive({
    gcash: '',
    paymaya: '',
});

// Convert to integer centavos to avoid floating-point comparison issues
const toCents = (val) => Math.round((Number(val) || 0) * 100);

const formatPeso = (val) =>
    Number(val || 0).toLocaleString('en-PH', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });

const methodLabel = computed(() => {
    if (paymentMethod.value === 'gcash') return 'GCash';
    if (paymentMethod.value === 'paymaya') return 'PayMaya';
    return 'Cash';
});

const isSingleEwallet = computed(
    () => !isSplitPayment.value && (paymentMethod.value === 'gcash' || paymentMethod.value === 'paymaya')
);

const totalUnits = computed(() =>
    props.cart.reduce((sum, item) => sum + (Number(item.qty) || 0), 0)
);

const vatPercent = computed(() => Math.round(props.vatRate * 100));

const vatBreakdown = computed(() => {
    let grossVatable = 0;
    let zeroRatedSales = 0;
    let vatExemptSales = 0;

    for (const item of props.cart) {
        const lineTotal = (Number(item.price) || 0) * (Number(item.qty) || 0);
        if (item.is_zero_rated) {
            zeroRatedSales += lineTotal;
        } else if (item.is_vat_exempt) {
            vatExemptSales += lineTotal;
        } else {
            grossVatable += lineTotal;
        }
    }

    const totalVatInclusive = grossVatable + zeroRatedSales + vatExemptSales;

    let vatableSales = 0;
    let vatAmount = 0;

    if (props.vatRate > 0) {
        vatableSales = Math.round((grossVatable / (1 + props.vatRate)) * 100) / 100;
        vatAmount = Math.round((grossVatable - vatableSales) * 100) / 100;
    } else {
        vatableSales = grossVatable;
        vatAmount = 0;
    }

    const netOfVat = Math.round((totalVatInclusive - vatAmount) * 100) / 100;

    return {
        vatableSales,
        vatAmount,
        zeroRatedSales,
        vatExemptSales,
        totalVatInclusive,
        netOfVat,
        totalPayable: totalVatInclusive,
    };
});

const totalPayableCents = computed(() => toCents(vatBreakdown.value.totalPayable));

// Single payment calculations
const singleReceivedCents = computed(() => toCents(amountReceived.value));

// Split payment calculations
const splitCashCents = computed(() => toCents(split.cash));
const splitGcashCents = computed(() => toCents(split.gcash));
const splitPaymayaCents = computed(() => toCents(split.paymaya));
const splitNonCashCents = computed(() => splitGcashCents.value + splitPaymayaCents.value);
const splitTotalCents = computed(() => splitCashCents.value + splitNonCashCents.value);

const splitRemaining = computed(() =>
    Math.max(0, totalPayableCents.value - splitTotalCents.value) / 100
);

const changeAmount = computed(() => {
    if (totalPayableCents.value === 0) return 0;
    if (isSplitPayment.value) {
        if (splitNonCashCents.value > totalPayableCents.value) return 0;
        return Math.max(0, splitTotalCents.value - totalPayableCents.value) / 100;
    }
    return Math.max(0, singleReceivedCents.value - totalPayableCents.value) / 100;
});

const singleEwalletMismatch = computed(() => {
    if (!isSingleEwallet.value || amountReceived.value === '') return false;
    return singleReceivedCents.value !== totalPayableCents.value;
});

const splitNonCashExceeded = computed(
    () => isSplitPayment.value && splitNonCashCents.value > totalPayableCents.value
);

const canProcess = computed(() => {
    if (props.processing || props.cart.length === 0 || totalPayableCents.value <= 0) {
        return false;
    }

    if (isSplitPayment.value) {
        if (splitNonCashCents.value > totalPayableCents.value) return false;
        if (splitTotalCents.value < totalPayableCents.value) return false;
        if (splitGcashCents.value > 0 && !splitRefs.gcash.trim()) return false;
        if (splitPaymayaCents.value > 0 && !splitRefs.paymaya.trim()) return false;
        return true;
    }

    if (isSingleEwallet.value) {
        return (
            singleReceivedCents.value === totalPayableCents.value &&
            referenceNo.value.trim().length > 0
        );
    }

    return singleReceivedCents.value >= totalPayableCents.value;
});

const resetPayment = () => {
    amountReceived.value = '';
    referenceNo.value = '';
    split.cash = '';
    split.gcash = '';
    split.paymaya = '';
    splitRefs.gcash = '';
    splitRefs.paymaya = '';
};

const selectSingleMethod = (method) => {
    isSplitPayment.value = false;
    paymentMethod.value = method;
    amountReceived.value = '';
    referenceNo.value = '';
};

watch(isSplitPayment, () => {
    resetPayment();
});

watch(
    () => props.cart.length,
    (len) => {
        if (len === 0) resetPayment();
    }
);

const submitPayment = () => {
    if (!canProcess.value) return;

    const payments = isSplitPayment.value
        ? [
              ...(splitCashCents.value > 0
                  ? [{ method: 'cash', amount: splitCashCents.value / 100, reference_no: null }]
                  : []),
              ...(splitGcashCents.value > 0
                  ? [
                        {
                            method: 'gcash',
                            amount: splitGcashCents.value / 100,
                            reference_no: splitRefs.gcash.trim(),
                        },
                    ]
                  : []),
              ...(splitPaymayaCents.value > 0
                  ? [
                        {
                            method: 'paymaya',
                            amount: splitPaymayaCents.value / 100,
                            reference_no: splitRefs.paymaya.trim(),
                        },
                    ]
                  : []),
          ]
        : [
              {
                  method: paymentMethod.value,
                  amount: singleReceivedCents.value / 100,
                  reference_no: isSingleEwallet.value ? referenceNo.value.trim() : null,
              },
          ];

    emit('process-payment', {
        items: props.cart.map((item) => ({
            id: item.id,
            sku: item.sku,
            name: item.name,
            price: Number(item.price),
            qty: Number(item.qty),
            line_total: Math.round(Number(item.price) * Number(item.qty) * 100) / 100,
        })),
        is_split_payment: isSplitPayment.value,
        payment_method: isSplitPayment.value ? 'split' : paymentMethod.value,
        payments,
        amount_received: isSplitPayment.value
            ? splitTotalCents.value / 100
            : singleReceivedCents.value / 100,
        change: changeAmount.value,
        summary: {
            vatable_sales: vatBreakdown.value.vatableSales,
            vat_rate: props.vatRate,
            vat_amount: vatBreakdown.value.vatAmount,
            zero_rated_sales: vatBreakdown.value.zeroRatedSales,
            vat_exempt_sales: vatBreakdown.value.vatExemptSales,
            total_amount_vat_inclusive: vatBreakdown.value.totalVatInclusive,
            net_of_vat: vatBreakdown.value.netOfVat,
            total_payable: vatBreakdown.value.totalPayable,
        },
    });
};
</script>

<template>
    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm flex flex-col gap-3">
        <h2 class="text-xl font-bold text-gray-900">Payment Summary</h2>

        <!-- Selected items box -->
        <div
            v-if="cart.length === 0"
            class="rounded-lg border border-dashed border-gray-300 px-4 py-10 text-center text-sm text-gray-400"
        >
            No items selected yet.
        </div>

        <div
            v-else
            class="max-h-56 overflow-y-auto rounded-lg border border-gray-200 divide-y divide-gray-100 px-3"
        >
            <div
                v-for="item in cart"
                :key="item.id"
                class="py-2.5 flex flex-col gap-1.5"
            >
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-gray-800 leading-tight truncate">
                            {{ item.name }}
                        </p>
                        <p class="text-xs text-gray-400">
                            ₱ {{ formatPeso(item.price) }} each
                        </p>
                    </div>
                    <button
                        type="button"
                        aria-label="Remove item"
                        class="text-gray-300 hover:text-red-500 p-0.5 shrink-0"
                        @click="emit('remove-item', item.id)"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="flex items-center justify-between gap-2">
                    <div class="inline-flex items-center rounded-md border border-gray-300 overflow-hidden">
                        <button
                            type="button"
                            class="w-7 h-7 flex items-center justify-center text-gray-600 hover:bg-gray-100 text-sm font-bold"
                            @click="emit('update-qty', { id: item.id, qty: item.qty - 1 })"
                        >
                            −
                        </button>
                        <input
                            type="number"
                            min="1"
                            :max="item.stock"
                            :value="item.qty"
                            class="w-10 h-7 text-center text-xs font-semibold text-gray-800 border-x border-gray-200 focus:outline-none [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none"
                            @change="emit('update-qty', { id: item.id, qty: $event.target.value })"
                        />
                        <button
                            type="button"
                            :disabled="item.stock !== undefined && item.qty >= item.stock"
                            class="w-7 h-7 flex items-center justify-center text-gray-600 hover:bg-gray-100 text-sm font-bold disabled:opacity-40 disabled:cursor-not-allowed"
                            @click="emit('update-qty', { id: item.id, qty: item.qty + 1 })"
                        >
                            +
                        </button>
                    </div>

                    <span class="text-sm font-semibold text-gray-900">
                        ₱ {{ formatPeso(item.price * item.qty) }}
                    </span>
                </div>
            </div>
        </div>

        <p class="text-xs text-gray-500 border-b border-gray-200 pb-2.5">
            {{ totalUnits }} {{ totalUnits === 1 ? 'item' : 'items' }} selected
        </p>

        <!-- VAT price breakdown (no discount section) -->
        <div class="flex flex-col gap-1.5 text-sm text-gray-600">
            <div class="flex justify-between">
                <span>VATable Sales</span>
                <span>₱ {{ formatPeso(vatBreakdown.vatableSales) }}</span>
            </div>
            <div class="flex justify-between">
                <span>VAT ({{ vatPercent }}%)</span>
                <span>₱ {{ formatPeso(vatBreakdown.vatAmount) }}</span>
            </div>
            <div class="flex justify-between">
                <span>Zero Rated Sales</span>
                <span>₱ {{ formatPeso(vatBreakdown.zeroRatedSales) }}</span>
            </div>
            <div class="flex justify-between">
                <span>VAT-Exempt Sales</span>
                <span>₱ {{ formatPeso(vatBreakdown.vatExemptSales) }}</span>
            </div>

            <div class="border-t border-gray-200 my-1"></div>

            <div class="flex justify-between font-semibold text-gray-800">
                <span>Total Amount (VAT Inclusive)</span>
                <span>₱ {{ formatPeso(vatBreakdown.totalVatInclusive) }}</span>
            </div>
            <div class="flex justify-between">
                <span>Less: VAT</span>
                <span class="text-red-500">- ₱ {{ formatPeso(vatBreakdown.vatAmount) }}</span>
            </div>
            <div class="flex justify-between font-semibold text-gray-800">
                <span>Amount: Net of VAT</span>
                <span>₱ {{ formatPeso(vatBreakdown.netOfVat) }}</span>
            </div>
        </div>

        <div class="border-t border-gray-200 pt-3 flex items-baseline justify-between">
            <span class="text-base font-bold text-gray-900">Total Amount Payable</span>
            <span class="text-2xl font-bold text-gray-900">
                ₱ {{ formatPeso(vatBreakdown.totalPayable) }}
            </span>
        </div>

        <!-- Form of Payment -->
        <div class="flex flex-col gap-2.5 pt-1">
            <span class="text-sm font-semibold text-gray-800">Form of Payment:</span>

            <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-gray-700">
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input
                        v-model="isSplitPayment"
                        type="checkbox"
                        class="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                    />
                    <span>Split payment</span>
                </label>

                <label
                    v-for="opt in [
                        { value: 'cash', label: 'Cash' },
                        { value: 'gcash', label: 'GCash' },
                        { value: 'paymaya', label: 'PayMaya' },
                    ]"
                    :key="opt.value"
                    class="inline-flex items-center gap-1.5 cursor-pointer"
                >
                    <input
                        type="radio"
                        name="payment_method"
                        :value="opt.value"
                        :checked="!isSplitPayment && paymentMethod === opt.value"
                        class="border-gray-300 text-blue-600 focus:ring-blue-500"
                        @change="selectSingleMethod(opt.value)"
                    />
                    <span>{{ opt.label }}</span>
                </label>
            </div>

            <!-- Single payment inputs -->
            <template v-if="!isSplitPayment">
                <p v-if="isSingleEwallet" class="text-xs text-amber-600 font-medium leading-snug">
                    For GCash/Maya payments, enter the exact total amount payable in the Amount Received field.
                </p>

                <div v-if="isSingleEwallet" class="flex flex-col gap-1">
                    <label class="text-xs font-semibold text-gray-700">
                        Reference No. <span class="text-red-500">*</span>
                    </label>
                    <input
                        v-model="referenceNo"
                        type="text"
                        :placeholder="`Enter ${methodLabel} Reference No.`"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-800 placeholder-gray-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                    />
                </div>

                <div class="flex flex-col gap-1">
                    <label class="text-xs font-semibold text-gray-700">Amount Received</label>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-sm text-gray-400">₱</span>
                        <input
                            v-model="amountReceived"
                            type="number"
                            inputmode="decimal"
                            step="0.01"
                            min="0"
                            placeholder="0.00"
                            class="w-full rounded-lg border border-gray-300 pl-7 pr-3 py-2 text-sm text-gray-800 placeholder-gray-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                        />
                    </div>
                    <p v-if="singleEwalletMismatch" class="text-xs text-red-500">
                        Must equal ₱ {{ formatPeso(vatBreakdown.totalPayable) }} exactly.
                    </p>
                </div>
            </template>

            <!-- Split payment inputs -->
            <template v-else>
                <div class="flex flex-col gap-2.5 rounded-lg border border-gray-200 bg-gray-50 p-3">
                    <!-- Cash -->
                    <div class="flex flex-col gap-1">
                        <label class="text-xs font-semibold text-gray-700">Cash Amount</label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-sm text-gray-400">₱</span>
                            <input
                                v-model="split.cash"
                                type="number"
                                inputmode="decimal"
                                step="0.01"
                                min="0"
                                placeholder="0.00"
                                class="w-full rounded-lg border border-gray-300 bg-white pl-7 pr-3 py-1.5 text-sm focus:border-blue-500 focus:outline-none"
                            />
                        </div>
                    </div>

                    <!-- GCash -->
                    <div class="flex flex-col gap-1">
                        <label class="text-xs font-semibold text-gray-700">GCash Amount</label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-sm text-gray-400">₱</span>
                            <input
                                v-model="split.gcash"
                                type="number"
                                inputmode="decimal"
                                step="0.01"
                                min="0"
                                placeholder="0.00"
                                class="w-full rounded-lg border border-gray-300 bg-white pl-7 pr-3 py-1.5 text-sm focus:border-blue-500 focus:outline-none"
                            />
                        </div>
                        <input
                            v-if="splitGcashCents > 0"
                            v-model="splitRefs.gcash"
                            type="text"
                            placeholder="GCash Reference No. *"
                            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs focus:border-blue-500 focus:outline-none"
                        />
                    </div>

                    <!-- PayMaya -->
                    <div class="flex flex-col gap-1">
                        <label class="text-xs font-semibold text-gray-700">PayMaya Amount</label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-sm text-gray-400">₱</span>
                            <input
                                v-model="split.paymaya"
                                type="number"
                                inputmode="decimal"
                                step="0.01"
                                min="0"
                                placeholder="0.00"
                                class="w-full rounded-lg border border-gray-300 bg-white pl-7 pr-3 py-1.5 text-sm focus:border-blue-500 focus:outline-none"
                            />
                        </div>
                        <input
                            v-if="splitPaymayaCents > 0"
                            v-model="splitRefs.paymaya"
                            type="text"
                            placeholder="PayMaya Reference No. *"
                            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs focus:border-blue-500 focus:outline-none"
                        />
                    </div>

                    <div class="flex justify-between text-xs pt-1 border-t border-gray-200">
                        <span class="text-gray-500">Total Entered</span>
                        <span class="font-semibold text-gray-800">
                            ₱ {{ formatPeso(splitTotalCents / 100) }}
                        </span>
                    </div>
                    <p v-if="splitNonCashExceeded" class="text-xs text-red-500">
                        GCash/PayMaya total cannot exceed total amount payable.
                    </p>
                    <p v-else-if="splitRemaining > 0 && cart.length > 0" class="text-xs text-amber-600 font-medium">
                        Remaining: ₱ {{ formatPeso(splitRemaining) }}
                    </p>
                </div>
            </template>

            <!-- Change -->
            <p class="text-sm font-semibold text-gray-800">
                Change :
                <span class="text-emerald-600 font-bold">₱ {{ formatPeso(changeAmount) }}</span>
            </p>
        </div>

        <!-- Submit button (no Float Transaction button) -->
        <button
            type="button"
            :disabled="!canProcess"
            class="mt-1 w-full rounded-lg py-2.5 text-sm font-semibold border transition"
            :class="
                canProcess
                    ? 'bg-blue-600 border-blue-600 text-white hover:bg-blue-700 cursor-pointer'
                    : 'bg-blue-50 border-blue-200 text-blue-300 cursor-not-allowed'
            "
            @click="submitPayment"
        >
            {{ processing ? 'Processing...' : 'Process Payment' }}
        </button>
    </div>
</template>
