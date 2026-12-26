<script setup>
import { ref, reactive, computed, watch } from 'vue';
import CartItems from './cart-items.vue';
import CreditCustomerSelect from './credit-customer-select.vue';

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
    creditCustomers: {
        type: Array,
        default: null,
    },
});

const emit = defineEmits(['update-qty', 'remove-item', 'process-payment']);

const paymentOptions = [
    { value: 'cash', label: 'Cash' },
    { value: 'gcash', label: 'GCash' },
    { value: 'paymaya', label: 'PayMaya' },
    { value: 'credit', label: 'Credit (Utang)' },
];

const splitOptions = [
    { key: 'cash', label: 'Cash Amount', refPlaceholder: null },
    { key: 'gcash', label: 'GCash Amount', refPlaceholder: 'GCash Reference No. *' },
    { key: 'paymaya', label: 'PayMaya Amount', refPlaceholder: 'PayMaya Reference No. *' },
    { key: 'credit', label: 'Credit (Utang) Amount', refPlaceholder: null },
];

const isSplitPayment = ref(false);
const paymentMethod = ref('cash'); // 'cash' | 'gcash' | 'paymaya' | 'credit'
const amountReceived = ref('');
const referenceNo = ref('');
const selectedCustomer = ref(null);

const split = reactive({ cash: '', gcash: '', paymaya: '', credit: '' });
const splitRefs = reactive({ gcash: '', paymaya: '' });

// Integer centavos prevent floating-point drift on payment comparisons
const toCents = (val) => Math.round((Number(val) || 0) * 100);

const formatPeso = (val) =>
    Number(val || 0).toLocaleString('en-PH', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });

const methodLabel = computed(() => {
    return paymentOptions.find((o) => o.value === paymentMethod.value)?.label ?? 'Cash';
});

const isSingleEwallet = computed(
    () => !isSplitPayment.value && (paymentMethod.value === 'gcash' || paymentMethod.value === 'paymaya')
);
const isSingleCredit = computed(
    () => !isSplitPayment.value && paymentMethod.value === 'credit'
);

const vatPercent = computed(() => Math.round(props.vatRate * 100));

const vatBreakdown = computed(() => {
    let grossVatable = 0;
    let zeroRatedSales = 0;
    let vatExemptSales = 0;

    for (const item of props.cart) {
        const lineTotal = (Number(item.price) || 0) * (Number(item.qty) || 0);
        if (item.is_zero_rated) zeroRatedSales += lineTotal;
        else if (item.is_vat_exempt) vatExemptSales += lineTotal;
        else grossVatable += lineTotal;
    }

    const totalVatInclusive = grossVatable + zeroRatedSales + vatExemptSales;
    const vatableSales =
        props.vatRate > 0
            ? Math.round((grossVatable / (1 + props.vatRate)) * 100) / 100
            : grossVatable;
    const vatAmount =
        props.vatRate > 0
            ? Math.round((grossVatable - vatableSales) * 100) / 100
            : 0;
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
const singleReceivedCents = computed(() => toCents(amountReceived.value));

const splitCashCents = computed(() => toCents(split.cash));
const splitGcashCents = computed(() => toCents(split.gcash));
const splitPaymayaCents = computed(() => toCents(split.paymaya));
const splitCreditCents = computed(() => toCents(split.credit));
const splitNonCashCents = computed(
    () => splitGcashCents.value + splitPaymayaCents.value + splitCreditCents.value
);
const splitTotalCents = computed(() => splitCashCents.value + splitNonCashCents.value);
const splitRemaining = computed(
    () => Math.max(0, totalPayableCents.value - splitTotalCents.value) / 100
);

const requiresCreditCustomer = computed(
    () => isSingleCredit.value || (isSplitPayment.value && splitCreditCents.value > 0)
);

const creditAmountCents = computed(() => {
    if (isSingleCredit.value) return totalPayableCents.value;
    if (isSplitPayment.value) return splitCreditCents.value;
    return 0;
});

const creditLimitExceeded = computed(() => {
    const customer = selectedCustomer.value;
    if (!customer || creditAmountCents.value <= 0) return false;
    if (customer.credit_limit === null || customer.credit_limit === undefined || customer.credit_limit === '') {
        return false;
    }
    const availableCents = Math.max(0, toCents(customer.credit_limit) - toCents(customer.current_balance));
    return creditAmountCents.value > availableCents;
});

const changeAmount = computed(() => {
    if (totalPayableCents.value === 0 || isSingleCredit.value) return 0;
    if (isSplitPayment.value) {
        if (splitNonCashCents.value > totalPayableCents.value) return 0;
        return Math.max(0, splitTotalCents.value - totalPayableCents.value) / 100;
    }
    return Math.max(0, singleReceivedCents.value - totalPayableCents.value) / 100;
});

const singleEwalletMismatch = computed(
    () => isSingleEwallet.value && amountReceived.value !== '' && singleReceivedCents.value !== totalPayableCents.value
);

const splitNonCashExceeded = computed(
    () => isSplitPayment.value && splitNonCashCents.value > totalPayableCents.value
);

const canProcess = computed(() => {
    if (props.processing || props.cart.length === 0 || totalPayableCents.value <= 0) return false;

    if (isSplitPayment.value) {
        if (splitNonCashCents.value > totalPayableCents.value) return false;
        if (splitTotalCents.value < totalPayableCents.value) return false;
        if (splitGcashCents.value > 0 && !splitRefs.gcash.trim()) return false;
        if (splitPaymayaCents.value > 0 && !splitRefs.paymaya.trim()) return false;
        if (splitCreditCents.value > 0 && (!selectedCustomer.value || creditLimitExceeded.value)) return false;
        return true;
    }

    if (isSingleCredit.value) {
        return Boolean(selectedCustomer.value) && !creditLimitExceeded.value;
    }

    if (isSingleEwallet.value) {
        return singleReceivedCents.value === totalPayableCents.value && referenceNo.value.trim().length > 0;
    }

    return singleReceivedCents.value >= totalPayableCents.value;
});

const resetPayment = () => {
    amountReceived.value = '';
    referenceNo.value = '';
    split.cash = '';
    split.gcash = '';
    split.paymaya = '';
    split.credit = '';
    splitRefs.gcash = '';
    splitRefs.paymaya = '';
    selectedCustomer.value = null;
};

const selectSingleMethod = (method) => {
    isSplitPayment.value = false;
    paymentMethod.value = method;
    resetPayment();
};

watch(isSplitPayment, resetPayment);
watch(requiresCreditCustomer, (needed) => {
    if (!needed) selectedCustomer.value = null;
});
watch(
    () => props.cart.length,
    (len) => {
        if (len === 0) resetPayment();
    }
);

const submitPayment = () => {
    if (!canProcess.value) return;

    const customer = selectedCustomer.value;
    const customerPayload = customer
        ? { id: customer.id, name: customer.name, phone: customer.phone ?? customer.contact_no ?? null }
        : null;

    const payments = isSplitPayment.value
        ? [
              splitCashCents.value > 0 && { method: 'cash', amount: splitCashCents.value / 100, reference_no: null },
              splitGcashCents.value > 0 && { method: 'gcash', amount: splitGcashCents.value / 100, reference_no: splitRefs.gcash.trim() },
              splitPaymayaCents.value > 0 && { method: 'paymaya', amount: splitPaymayaCents.value / 100, reference_no: splitRefs.paymaya.trim() },
              splitCreditCents.value > 0 && { method: 'credit', amount: splitCreditCents.value / 100, reference_no: null, customer_id: customer.id },
          ].filter(Boolean)
        : isSingleCredit.value
          ? [{ method: 'credit', amount: totalPayableCents.value / 100, reference_no: null, customer_id: customer.id }]
          : [{ method: paymentMethod.value, amount: singleReceivedCents.value / 100, reference_no: isSingleEwallet.value ? referenceNo.value.trim() : null }];

    const tenderedCents = isSplitPayment.value
        ? splitCashCents.value + splitGcashCents.value + splitPaymayaCents.value
        : isSingleCredit.value
          ? 0
          : singleReceivedCents.value;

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
        amount_received: tenderedCents / 100,
        credit_amount: creditAmountCents.value / 100,
        credit_customer_id: creditAmountCents.value > 0 ? customer.id : null,
        credit_customer: creditAmountCents.value > 0 ? customerPayload : null,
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

        <CartItems
            :cart="cart"
            @update-qty="emit('update-qty', $event)"
            @remove-item="emit('remove-item', $event)"
        />

        <!-- VAT price breakdown -->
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

            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-gray-700">
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input
                        v-model="isSplitPayment"
                        type="checkbox"
                        class="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                    />
                    <span>Split payment</span>
                </label>

                <label
                    v-for="opt in paymentOptions"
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

                <p v-if="isSingleCredit" class="text-xs text-amber-600 font-medium leading-snug">
                    The full total amount payable will be recorded as credit (utang) under the selected customer.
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

                <div v-if="!isSingleCredit" class="flex flex-col gap-1">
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
                    <div v-for="field in splitOptions" :key="field.key" class="flex flex-col gap-1">
                        <label class="text-xs font-semibold text-gray-700">{{ field.label }}</label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-sm text-gray-400">₱</span>
                            <input
                                v-model="split[field.key]"
                                type="number"
                                inputmode="decimal"
                                step="0.01"
                                min="0"
                                placeholder="0.00"
                                class="w-full rounded-lg border border-gray-300 bg-white pl-7 pr-3 py-1.5 text-sm focus:border-blue-500 focus:outline-none"
                            />
                        </div>
                        <input
                            v-if="field.refPlaceholder && toCents(split[field.key]) > 0"
                            v-model="splitRefs[field.key]"
                            type="text"
                            :placeholder="field.refPlaceholder"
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
                        GCash/PayMaya/Credit total cannot exceed total amount payable.
                    </p>
                    <p v-else-if="splitRemaining > 0 && cart.length > 0" class="text-xs text-amber-600 font-medium">
                        Remaining: ₱ {{ formatPeso(splitRemaining) }}
                    </p>
                </div>
            </template>

            <CreditCustomerSelect
                v-if="requiresCreditCustomer"
                v-model="selectedCustomer"
                :customers="creditCustomers"
                :credit-amount="creditAmountCents / 100"
                :credit-limit-exceeded="creditLimitExceeded"
            />

            <p v-if="isSingleCredit" class="text-sm font-semibold text-gray-800">
                Charged to Utang :
                <span class="text-amber-600 font-bold">₱ {{ formatPeso(vatBreakdown.totalPayable) }}</span>
            </p>
            <p v-else class="text-sm font-semibold text-gray-800">
                Change :
                <span class="text-emerald-600 font-bold">₱ {{ formatPeso(changeAmount) }}</span>
            </p>
        </div>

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
            {{
                processing
                    ? 'Processing...'
                    : isSingleCredit
                      ? 'Record Credit (Utang)'
                      : 'Process Payment'
            }}
        </button>
    </div>
</template>
