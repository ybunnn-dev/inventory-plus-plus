<script setup>
import { ref, computed, watch, onBeforeUnmount } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import MainLayout from '../../layouts/main-layout.vue';
import Items from './components/items.vue';
import PaymentSummary from './components/payment-summary.vue';

defineOptions({
    layout: MainLayout,
});

const props = defineProps({
    products: {
        type: Object,
        default: null,
    },
    filters: {
        type: Object,
        default: () => ({ search: '' }),
    },
    // 0.12 for VAT-registered stores; set to 0 for Non-VAT sari-sari stores
    vatRate: {
        type: Number,
        default: 0.12,
    },
    creditCustomers: {
        type: Array,
        default: null,
    },
});

const MOCK_PRODUCTS = [
    { id: 1, sku: 'NDL-001', name: 'Lucky Me! Pancit Canton Original', category: 'Noodles', price: 15, stock: 48, image: null },
    { id: 2, sku: 'NDL-002', name: 'Lucky Me! Pancit Canton Chilimansi', category: 'Noodles', price: 15, stock: 36, image: null },
    { id: 3, sku: 'NDL-003', name: 'Lucky Me! Instant Mami Beef', category: 'Noodles', price: 12, stock: 30, image: null },
    { id: 4, sku: 'BEV-001', name: 'Coca-Cola Mismo 290ml', category: 'Beverages', price: 18, stock: 24, image: null },
    { id: 5, sku: 'BEV-002', name: 'Sprite Mismo 290ml', category: 'Beverages', price: 18, stock: 18, image: null },
    { id: 6, sku: 'BEV-003', name: "Nature's Spring 500ml", category: 'Beverages', price: 15, stock: 40, image: null },
    { id: 7, sku: 'COF-001', name: 'Kopiko Blanca Twin Pack', category: 'Coffee', price: 15, stock: 50, image: null },
    { id: 8, sku: 'COF-002', name: 'Nescafe 3-in-1 Original Twin', category: 'Coffee', price: 15, stock: 44, image: null },
    { id: 9, sku: 'COF-003', name: 'Great Taste White Twin Pack', category: 'Coffee', price: 15, stock: 4, image: null },
    { id: 10, sku: 'CAN-001', name: 'Mega Sardines Green 155g', category: 'Canned Goods', price: 28, stock: 22, image: null },
    { id: 11, sku: 'CAN-002', name: 'Century Tuna Flakes in Oil 155g', category: 'Canned Goods', price: 38, stock: 19, image: null },
    { id: 12, sku: 'CAN-003', name: 'Argentina Corned Beef 150g', category: 'Canned Goods', price: 42, stock: 0, image: null },
    { id: 13, sku: 'SNK-001', name: 'Piattos Cheese 40g', category: 'Snacks', price: 20, stock: 16, image: null },
    { id: 14, sku: 'SNK-002', name: 'Nova Country Cheddar 40g', category: 'Snacks', price: 20, stock: 14, image: null },
    { id: 15, sku: 'SNK-003', name: 'SkyFlakes Crackers Single', category: 'Snacks', price: 8, stock: 60, image: null },
    { id: 16, sku: 'CND-001', name: 'Datu Puti Soy Sauce 100ml', category: 'Condiments', price: 12, stock: 25, image: null },
    { id: 17, sku: 'CND-002', name: 'Datu Puti Vinegar 100ml', category: 'Condiments', price: 10, stock: 25, image: null },
    { id: 18, sku: 'CND-003', name: 'Maggi Magic Sarap 8g', category: 'Condiments', price: 5, stock: 100, image: null },
    { id: 19, sku: 'HYG-001', name: 'Safeguard Pure White 60g', category: 'Toiletries', price: 25, stock: 20, image: null },
    { id: 20, sku: 'HYG-002', name: 'Sunsilk Pink Sachet', category: 'Toiletries', price: 8, stock: 55, image: null },
    { id: 21, sku: 'HYG-003', name: 'Colgate Regular Sachet', category: 'Toiletries', price: 12, stock: 3, image: null },
];

const PAGE_SIZE = 9;
const isUsingBackend = computed(() => props.products !== null && Array.isArray(props.products.data));

const search = ref(props.filters?.search ?? '');
const loadedItems = ref([]);
const mockPage = ref(1);
const loadingItems = ref(false);
const processing = ref(false);
const statusMessage = ref(null);
const cart = ref([]);

let searchTimeout = null;
let mockLoadTimeout = null;

const getFilteredMock = () => {
    const q = search.value.trim().toLowerCase();
    if (!q) return MOCK_PRODUCTS;
    return MOCK_PRODUCTS.filter(
        (item) =>
            item.name.toLowerCase().includes(q) ||
            item.sku.toLowerCase().includes(q) ||
            (item.category && item.category.toLowerCase().includes(q))
    );
};

watch(
    () => props.products,
    (paginated) => {
        if (!paginated || !Array.isArray(paginated.data)) return;
        if (paginated.current_page > 1) {
            const existingIds = new Set(loadedItems.value.map((i) => i.id));
            const fresh = paginated.data.filter((i) => !existingIds.has(i.id));
            loadedItems.value = [...loadedItems.value, ...fresh];
        } else {
            loadedItems.value = [...paginated.data];
        }
        loadingItems.value = false;
    },
    { immediate: true }
);

if (!isUsingBackend.value) {
    loadedItems.value = getFilteredMock().slice(0, PAGE_SIZE);
}

const hasMore = computed(() => {
    if (isUsingBackend.value) {
        return Boolean(props.products?.next_page_url);
    }
    return loadedItems.value.length < getFilteredMock().length;
});

const cartQuantities = computed(() => {
    const map = {};
    for (const item of cart.value) {
        map[item.id] = item.qty;
    }
    return map;
});

watch(search, (newVal) => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        if (isUsingBackend.value) {
            loadingItems.value = true;
            router.get(
                window.location.pathname,
                { search: newVal || undefined, page: 1 },
                {
                    preserveState: true,
                    preserveScroll: true,
                    replace: true,
                    only: ['products', 'filters'],
                    onFinish: () => {
                        loadingItems.value = false;
                    },
                }
            );
        } else {
            mockPage.value = 1;
            loadedItems.value = getFilteredMock().slice(0, PAGE_SIZE);
        }
    }, 300);
});

const loadMore = () => {
    if (loadingItems.value || !hasMore.value) return;
    loadingItems.value = true;

    if (isUsingBackend.value) {
        router.get(
            props.products.next_page_url,
            {},
            {
                preserveState: true,
                preserveScroll: true,
                only: ['products'],
                onFinish: () => {
                    loadingItems.value = false;
                },
            }
        );
        return;
    }

    mockLoadTimeout = setTimeout(() => {
        mockPage.value += 1;
        loadedItems.value = getFilteredMock().slice(0, mockPage.value * PAGE_SIZE);
        loadingItems.value = false;
    }, 250);
};

const addToCart = (item) => {
    if (item.stock !== undefined && item.stock <= 0) return;

    const existing = cart.value.find((c) => c.id === item.id);
    if (existing) {
        if (item.stock !== undefined && existing.qty >= item.stock) return;
        existing.qty += 1;
    } else {
        cart.value.push({
            ...item,
            qty: 1,
        });
    }
};

const updateQty = ({ id, qty }) => {
    const existing = cart.value.find((c) => c.id === id);
    if (!existing) return;

    const parsed = parseInt(qty, 10);
    if (Number.isNaN(parsed) || parsed <= 0) {
        removeFromCart(id);
        return;
    }

    existing.qty = existing.stock !== undefined ? Math.min(parsed, existing.stock) : parsed;
};

const removeFromCart = (id) => {
    cart.value = cart.value.filter((c) => c.id !== id);
};

const showStatus = (type, text) => {
    statusMessage.value = { type, text };
    setTimeout(() => {
        if (statusMessage.value?.text === text) {
            statusMessage.value = null;
        }
    }, 4000);
};

const handleProcessPayment = (payload) => {
    if (processing.value) return;

    if (!isUsingBackend.value) {
        processing.value = true;
        setTimeout(() => {
            for (const line of payload.items) {
                const target = loadedItems.value.find((i) => i.id === line.id);
                if (target && target.stock !== undefined) {
                    target.stock = Math.max(0, target.stock - line.qty);
                }
            }
            console.log('POS checkout payload:', payload);
            cart.value = [];
            processing.value = false;

            const customerName = payload.credit_customer?.name ?? 'customer';
            const message =
                payload.payment_method === 'credit'
                    ? `Utang recorded (₱ ${payload.credit_amount.toFixed(2)}) for ${customerName}.`
                    : payload.credit_amount > 0
                      ? `Payment processed. Utang: ₱ ${payload.credit_amount.toFixed(2)} (${customerName}). Change: ₱ ${payload.change.toFixed(2)}`
                      : `Payment processed (₱ ${payload.summary.total_payable.toFixed(2)}). Change: ₱ ${payload.change.toFixed(2)}`;

            showStatus('success', message);
        }, 400);
        return;
    }

    processing.value = true;
    router.post('/pos/checkout', payload, {
        preserveScroll: true,
        onSuccess: () => {
            cart.value = [];
            showStatus('success', 'Payment processed successfully.');
        },
        onError: (errors) => {
            const firstError = Object.values(errors)[0] ?? 'Failed to process payment.';
            showStatus('error', firstError);
        },
        onFinish: () => {
            processing.value = false;
        },
    });
};

onBeforeUnmount(() => {
    clearTimeout(searchTimeout);
    clearTimeout(mockLoadTimeout);
});
</script>

<template>
    <Head title="Point on Sales" />

    <div class="p-6 lg:p-10 text-gray-700 flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="font-bold text-3xl lg:text-4xl text-gray-900">Point on Sales</h1>

            <div
                v-if="statusMessage"
                class="px-4 py-2 rounded-lg text-sm font-medium border"
                :class="
                    statusMessage.type === 'success'
                        ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                        : 'bg-red-50 text-red-700 border-red-200'
                "
            >
                {{ statusMessage.text }}
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-5 items-start">
            <Items
                class="xl:col-span-2"
                v-model:search="search"
                :items="loadedItems"
                :cart-quantities="cartQuantities"
                :loading="loadingItems"
                :has-more="hasMore"
                @select-item="addToCart"
                @load-more="loadMore"
            />

            <PaymentSummary
                class="xl:col-span-1 xl:sticky xl:top-6"
                :cart="cart"
                :vat-rate="vatRate"
                :credit-customers="creditCustomers"
                :processing="processing"
                @update-qty="updateQty"
                @remove-item="removeFromCart"
                @process-payment="handleProcessPayment"
            />
        </div>
    </div>
</template>
