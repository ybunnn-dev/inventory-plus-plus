<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';

const props = defineProps({
    modelValue: {
        type: Object,
        default: null,
    },
    // Expected shape: { id, name, nickname?, phone?, is_credit_eligible, credit_limit?, current_balance? }
    customers: {
        type: Array,
        default: null,
    },
    creditAmount: {
        type: Number,
        default: 0,
    },
    creditLimitExceeded: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['update:modelValue']);

// Fallback list until backend creditCustomers prop is wired
const MOCK_CREDIT_CUSTOMERS = [
    { id: 1, name: 'Maria Santos', nickname: 'Ate Maria', phone: '0917-123-4567', is_credit_eligible: true, credit_limit: 1000, current_balance: 250 },
    { id: 2, name: 'Juan Dela Cruz', nickname: 'Kuya Juan', phone: '0918-234-5678', is_credit_eligible: true, credit_limit: 500, current_balance: 420 },
    { id: 3, name: 'Elena Reyes', nickname: 'Nanay Elena', phone: '0919-345-6789', is_credit_eligible: true, credit_limit: 1500, current_balance: 0 },
    { id: 4, name: 'Roberto Bautista', nickname: 'Mang Bert', phone: '0920-456-7890', is_credit_eligible: true, credit_limit: null, current_balance: 180 },
    { id: 5, name: 'Liza Mendoza', nickname: 'Tita Liza', phone: '0921-567-8901', is_credit_eligible: true, credit_limit: 800, current_balance: 120 },
    { id: 6, name: 'Carlo Villanueva', nickname: 'Carlo', phone: '0922-678-9012', is_credit_eligible: false, credit_limit: 500, current_balance: 500 },
];

const dropdownRef = ref(null);
const inputRef = ref(null);
const search = ref('');
const isOpen = ref(false);
const highlightedIndex = ref(0);

const toCents = (val) => Math.round((Number(val) || 0) * 100);

const formatPeso = (val) =>
    Number(val || 0).toLocaleString('en-PH', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });

const hasCreditLimit = (customer) =>
    customer?.credit_limit !== null &&
    customer?.credit_limit !== undefined &&
    customer?.credit_limit !== '';

const availableCreditCents = (customer) => {
    if (!hasCreditLimit(customer)) return Infinity;
    return Math.max(0, toCents(customer.credit_limit) - toCents(customer.current_balance));
};

const creditAmountCents = computed(() => toCents(props.creditAmount));

const eligibleCustomers = computed(() => {
    const source = Array.isArray(props.customers)
        ? props.customers
        : MOCK_CREDIT_CUSTOMERS;

    return source.filter((customer) => {
        if (customer.is_credit_eligible === false) return false;
        if (customer.credit_eligible === false) return false;
        if (customer.status === 'blocked' || customer.status === 'ineligible') return false;
        return true;
    });
});

const filteredCustomers = computed(() => {
    const q = search.value.trim().toLowerCase();
    if (!q) return eligibleCustomers.value;

    return eligibleCustomers.value.filter(
        (customer) =>
            String(customer.name ?? '').toLowerCase().includes(q) ||
            String(customer.nickname ?? '').toLowerCase().includes(q) ||
            String(customer.phone ?? customer.contact_no ?? '').toLowerCase().includes(q) ||
            String(customer.id ?? '').toLowerCase().includes(q)
    );
});

const newBalance = computed(() => {
    if (!props.modelValue) return 0;
    return (toCents(props.modelValue.current_balance) + creditAmountCents.value) / 100;
});

const openDropdown = () => {
    isOpen.value = true;
    search.value = '';
    const idx = filteredCustomers.value.findIndex((c) => c.id === props.modelValue?.id);
    highlightedIndex.value = idx >= 0 ? idx : 0;
};

const closeDropdown = () => {
    isOpen.value = false;
    search.value = '';
};

const onSearchInput = (value) => {
    search.value = value;
    isOpen.value = true;
    highlightedIndex.value = 0;
};

const selectCustomer = (customer) => {
    emit('update:modelValue', customer);
    closeDropdown();
};

const clearCustomer = () => {
    emit('update:modelValue', null);
    search.value = '';
    isOpen.value = true;
    highlightedIndex.value = 0;
    inputRef.value?.focus();
};

const onKeydown = (event) => {
    const list = filteredCustomers.value;

    if (event.key === 'Escape') {
        closeDropdown();
    } else if (event.key === 'ArrowDown') {
        event.preventDefault();
        if (!isOpen.value) {
            openDropdown();
            return;
        }
        if (list.length > 0) {
            highlightedIndex.value = (highlightedIndex.value + 1) % list.length;
        }
    } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        if (isOpen.value && list.length > 0) {
            highlightedIndex.value = (highlightedIndex.value - 1 + list.length) % list.length;
        }
    } else if (event.key === 'Enter') {
        event.preventDefault();
        if (isOpen.value && list[highlightedIndex.value]) {
            selectCustomer(list[highlightedIndex.value]);
        }
    }
};

const handleOutsideClick = (event) => {
    if (dropdownRef.value && !dropdownRef.value.contains(event.target)) {
        closeDropdown();
    }
};

onMounted(() => {
    document.addEventListener('mousedown', handleOutsideClick);
});

onBeforeUnmount(() => {
    document.removeEventListener('mousedown', handleOutsideClick);
});
</script>

<template>
    <div class="flex flex-col gap-2 pt-0.5">
        <label class="text-xs font-semibold text-gray-700">
            Customer (Eligible for Credit) <span class="text-red-500">*</span>
        </label>

        <div ref="dropdownRef" class="relative">
            <div class="relative">
                <svg
                    class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    viewBox="0 0 24 24"
                >
                    <circle cx="11" cy="11" r="7" />
                    <path stroke-linecap="round" d="M20 20l-3.5-3.5" />
                </svg>

                <input
                    ref="inputRef"
                    :value="isOpen ? search : (modelValue?.name ?? '')"
                    type="text"
                    role="combobox"
                    :aria-expanded="isOpen"
                    aria-autocomplete="list"
                    placeholder="Search eligible customer name..."
                    class="w-full rounded-lg border border-gray-300 bg-white pl-9 pr-14 py-2 text-sm text-gray-800 placeholder-gray-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                    @focus="openDropdown"
                    @input="onSearchInput($event.target.value)"
                    @keydown="onKeydown"
                />

                <div class="absolute right-2 top-1/2 -translate-y-1/2 flex items-center gap-0.5">
                    <button
                        v-if="modelValue || search"
                        type="button"
                        aria-label="Clear selected customer"
                        class="p-1 text-gray-400 hover:text-gray-600 cursor-pointer"
                        @mousedown.prevent="clearCustomer"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>

                    <button
                        type="button"
                        aria-label="Toggle customer list"
                        class="p-1 text-gray-400 hover:text-gray-600 cursor-pointer"
                        @mousedown.prevent="isOpen ? closeDropdown() : openDropdown()"
                    >
                        <svg
                            class="w-4 h-4 transition-transform"
                            :class="isOpen ? 'rotate-180' : ''"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            viewBox="0 0 24 24"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Dropdown options -->
            <div
                v-if="isOpen"
                role="listbox"
                class="absolute z-30 mt-1 w-full max-h-56 overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg divide-y divide-gray-100"
            >
                <div
                    v-if="filteredCustomers.length === 0"
                    class="px-3 py-4 text-center text-xs text-gray-400"
                >
                    No eligible customers found.
                </div>

                <button
                    v-for="(customer, idx) in filteredCustomers"
                    :key="customer.id"
                    type="button"
                    role="option"
                    :aria-selected="customer.id === modelValue?.id"
                    class="w-full px-3 py-2.5 text-left transition flex items-start justify-between gap-2 cursor-pointer"
                    :class="[
                        customer.id === modelValue?.id
                            ? 'bg-blue-50 text-blue-900'
                            : idx === highlightedIndex
                              ? 'bg-gray-100 text-gray-900'
                              : 'hover:bg-gray-50 text-gray-800',
                    ]"
                    @mouseenter="highlightedIndex = idx"
                    @mousedown.prevent="selectCustomer(customer)"
                >
                    <div class="min-w-0">
                        <p class="text-sm font-semibold truncate">
                            {{ customer.name }}
                            <span v-if="customer.nickname" class="text-xs font-normal text-gray-500">
                                ({{ customer.nickname }})
                            </span>
                        </p>
                        <p v-if="customer.phone || customer.contact_no" class="text-[11px] text-gray-400">
                            {{ customer.phone || customer.contact_no }}
                        </p>
                    </div>

                    <div class="text-right shrink-0 text-[11px]">
                        <p class="text-gray-500">
                            Bal:
                            <span class="font-semibold text-gray-700">
                                ₱ {{ formatPeso(customer.current_balance) }}
                            </span>
                        </p>
                        <p
                            v-if="hasCreditLimit(customer)"
                            :class="
                                availableCreditCents(customer) < creditAmountCents
                                    ? 'text-red-500 font-semibold'
                                    : 'text-emerald-600 font-medium'
                            "
                        >
                            Avail: ₱ {{ formatPeso(availableCreditCents(customer) / 100) }}
                        </p>
                        <p v-else class="text-emerald-600 font-medium">No limit</p>
                    </div>
                </button>
            </div>
        </div>

        <!-- Selected customer balance preview -->
        <div
            v-if="modelValue"
            class="rounded-lg border px-3 py-2 text-xs flex flex-col gap-1"
            :class="
                creditLimitExceeded
                    ? 'border-red-200 bg-red-50 text-red-700'
                    : 'border-blue-100 bg-blue-50/50 text-gray-700'
            "
        >
            <div class="flex justify-between">
                <span>Current Balance</span>
                <span class="font-medium">₱ {{ formatPeso(modelValue.current_balance) }}</span>
            </div>
            <div class="flex justify-between">
                <span>Credit This Sale</span>
                <span class="font-semibold">₱ {{ formatPeso(creditAmountCents / 100) }}</span>
            </div>
            <div class="flex justify-between pt-1 border-t border-black/10 font-semibold">
                <span>New Balance</span>
                <span>₱ {{ formatPeso(newBalance) }}</span>
            </div>
            <div v-if="hasCreditLimit(modelValue)" class="flex justify-between text-[11px] opacity-80">
                <span>Credit Limit</span>
                <span>₱ {{ formatPeso(modelValue.credit_limit) }}</span>
            </div>
        </div>

        <p v-if="creditLimitExceeded && modelValue" class="text-xs text-red-500 font-medium">
            Exceeds available credit limit (₱ {{ formatPeso(availableCreditCents(modelValue) / 100) }} remaining).
        </p>
    </div>
</template>
