<script setup>
import { ref, computed, onBeforeUnmount } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import MainLayout from '../../../layouts/main-layout.vue';
import ProductsTable from './components/table.vue';
import Paginator from './components/paginator.vue';
import CreateProductModal from './modals/create-product.vue';


defineOptions({
    layout: MainLayout,
});

const props = defineProps({
    // Pass a Laravel LengthAwarePaginator from your controller:
    // Product::query()->paginate($perPage)->withQueryString()
    products: {
        type: Object,
        default: null,
    },
    // Array of category names: ['Noodles', 'Beverages', ...]
    categories: {
        type: Array,
        default: null,
    },
    // Current query params echoed back from Laravel (optional)
    filters: {
        type: Object,
        default: () => ({}),
    },

    saveUrl: {
        type: String,
        default: '/products/item',
    },

    vatRate: {
        type: Number,
        default: 0,
    },


});

// Fallback dataset so search, filters, sorting, pagination & delete work before wiring the DB
const INITIAL_MOCK_PRODUCTS = [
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
    { id: 17, sku: 'CND-002', name: 'Datu Puti Vinegar 100ml', category: 'Condiments', price: 10, stock: 25, image: null, is_vat_exempt: true },
    { id: 18, sku: 'CND-003', name: 'Maggi Magic Sarap 8g', category: 'Condiments', price: 5, stock: 100, image: null },
    { id: 19, sku: 'HYG-001', name: 'Safeguard Pure White 60g', category: 'Toiletries', price: 25, stock: 20, image: null },
    { id: 20, sku: 'HYG-002', name: 'Sunsilk Pink Sachet', category: 'Toiletries', price: 8, stock: 55, image: null, is_zero_rated: true },
    { id: 21, sku: 'HYG-003', name: 'Colgate Regular Sachet', category: 'Toiletries', price: 12, stock: 3, image: null },
];

const isUsingBackend = computed(
    () => props.products !== null && Array.isArray(props.products.data)
);

const mockRows = ref([...INITIAL_MOCK_PRODUCTS]);
const mockPage = ref(1);

// Filter & sort state (initialized from URL/backend filters when present)
const search = ref(props.filters?.search ?? '');
const category = ref(props.filters?.category ?? '');
const stockStatus = ref(props.filters?.stock_status ?? ''); // '' | 'in_stock' | 'low_stock' | 'out_of_stock'
const taxType = ref(props.filters?.tax_type ?? ''); // '' | 'vatable' | 'vat_exempt' | 'zero_rated'
const sort = ref(props.filters?.sort ?? 'name');
const direction = ref(props.filters?.direction === 'desc' ? 'desc' : 'asc');
const perPage = ref(Number(props.filters?.per_page) || 10);

const loading = ref(false);
const deleting = ref(false);
const deleteTarget = ref(null);
const statusMessage = ref(null);

const showCreateModal = ref(false);

const onProductCreated = (productName) => {
    showStatus('success', `"${productName}" saved to database.`);
};

let searchTimeout = null;

const categoryOptions = computed(() => {
    if (isUsingBackend.value) {
        return Array.isArray(props.categories) ? props.categories : [];
    }
    if (Array.isArray(props.categories) && props.categories.length > 0) {
        return props.categories;
    }
    const unique = new Set(mockRows.value.map((item) => item.category).filter(Boolean));
    return Array.from(unique).sort((a, b) => a.localeCompare(b));
});

const hasActiveFilters = computed(() =>
    Boolean(search.value.trim() || category.value || stockStatus.value || taxType.value)
);

const getTaxKey = (item) => {
    if (item.is_zero_rated) return 'zero_rated';
    if (item.is_vat_exempt) return 'vat_exempt';
    return 'vatable';
};

// Mock filtering + sorting (only evaluated when backend props are absent)
const filteredMockRows = computed(() => {
    const q = search.value.trim().toLowerCase();

    const filtered = mockRows.value.filter((item) => {
        if (q) {
            const matchesText =
                item.name.toLowerCase().includes(q) ||
                item.sku.toLowerCase().includes(q);
            if (!matchesText) return false;
        }

        if (category.value && item.category !== category.value) {
            return false;
        }

        if (stockStatus.value === 'in_stock' && item.stock <= 5) return false;
        if (stockStatus.value === 'low_stock' && (item.stock <= 0 || item.stock > 5)) return false;
        if (stockStatus.value === 'out_of_stock' && item.stock > 0) return false;

        if (taxType.value && getTaxKey(item) !== taxType.value) {
            return false;
        }

        return true;
    });

    const dir = direction.value === 'desc' ? -1 : 1;
    const key = sort.value || 'name';

    return [...filtered].sort((a, b) => {
        if (key === 'price' || key === 'stock') {
            return ((Number(a[key]) || 0) - (Number(b[key]) || 0)) * dir;
        }
        return String(a[key] ?? '').localeCompare(String(b[key] ?? '')) * dir;
    });
});

// Unified rows passed to <ProductsTable>
const displayedItems = computed(() => {
    if (isUsingBackend.value) {
        return props.products.data;
    }
    const start = (mockPage.value - 1) * perPage.value;
    return filteredMockRows.value.slice(start, start + perPage.value);
});

// Unified pagination metadata passed to <Paginator>
const pagination = computed(() => {
    if (isUsingBackend.value) {
        return {
            currentPage: props.products.current_page ?? 1,
            lastPage: props.products.last_page ?? 1,
            perPage: Number(props.products.per_page) || perPage.value,
            total: props.products.total ?? 0,
            from: props.products.from ?? 0,
            to: props.products.to ?? 0,
        };
    }

    const total = filteredMockRows.value.length;
    const lastPage = Math.max(1, Math.ceil(total / perPage.value));
    const currentPage = Math.min(mockPage.value, lastPage);
    const from = total === 0 ? 0 : (currentPage - 1) * perPage.value + 1;
    const to = total === 0 ? 0 : Math.min(currentPage * perPage.value, total);

    return {
        currentPage,
        lastPage,
        perPage: perPage.value,
        total,
        from,
        to,
    };
});

// Trigger backend Inertia fetch (or update mock page)
const fetchProducts = ({ page = 1, replace = false } = {}) => {
    if (!isUsingBackend.value) {
        mockPage.value = page;
        return;
    }

    loading.value = true;
    const query = {
        search: search.value.trim() || undefined,
        category: category.value || undefined,
        stock_status: stockStatus.value || undefined,
        tax_type: taxType.value || undefined,
        sort: sort.value && sort.value !== 'name' ? sort.value : undefined,
        direction: sort.value && direction.value !== 'asc' ? direction.value : undefined,
        per_page: perPage.value !== 10 ? perPage.value : undefined,
        page: page > 1 ? page : undefined,
    };

    router.get(window.location.pathname, query, {
        preserveState: true,
        preserveScroll: true,
        replace,
        only: ['products', 'filters'],
        onFinish: () => {
            loading.value = false;
        },
    });
};

// Explicit input handler avoids duplicate requests when resetFilters() clears search
const onSearchInput = (value) => {
    search.value = value;
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        fetchProducts({ page: 1, replace: true });
    }, 300);
};

const clearSearch = () => {
    clearTimeout(searchTimeout);
    search.value = '';
    fetchProducts({ page: 1, replace: true });
};

const onFilterChange = () => {
    fetchProducts({ page: 1, replace: true });
};

const onSort = (column) => {
    if (sort.value === column) {
        direction.value = direction.value === 'asc' ? 'desc' : 'asc';
    } else {
        sort.value = column;
        direction.value = 'asc';
    }
    fetchProducts({ page: 1, replace: true });
};

const onPageChange = (page) => {
    if (page < 1 || page > pagination.value.lastPage || page === pagination.value.currentPage) {
        return;
    }
    fetchProducts({ page, replace: false });
};

const onPerPageChange = (value) => {
    perPage.value = Number(value) || 10;
    fetchProducts({ page: 1, replace: true });
};

const resetFilters = () => {
    clearTimeout(searchTimeout);
    search.value = '';
    category.value = '';
    stockStatus.value = '';
    taxType.value = '';
    fetchProducts({ page: 1, replace: true });
};

const showStatus = (type, text) => {
    statusMessage.value = { type, text };
    setTimeout(() => {
        if (statusMessage.value?.text === text) {
            statusMessage.value = null;
        }
    }, 4000);
};

const confirmDelete = () => {
    if (!deleteTarget.value || deleting.value) return;

    const target = deleteTarget.value;

    if (!isUsingBackend.value) {
        mockRows.value = mockRows.value.filter((item) => item.id !== target.id);
        const newLastPage = Math.max(1, Math.ceil(filteredMockRows.value.length / perPage.value));
        if (mockPage.value > newLastPage) {
            mockPage.value = newLastPage;
        }
        deleteTarget.value = null;
        showStatus('success', `"${target.name}" removed.`);
        return;
    }

    deleting.value = true;
    router.delete(`/products/${target.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            deleteTarget.value = null;
            showStatus('success', `"${target.name}" deleted.`);
        },
        onError: () => {
            showStatus('error', 'Failed to delete product.');
        },
        onFinish: () => {
            deleting.value = false;
        },
    });
};

onBeforeUnmount(() => {
    clearTimeout(searchTimeout);
});
</script>

<template>
    <Head title="Products" />

    <div class="p-6 lg:p-10 text-gray-700 flex flex-col gap-5">
        <!-- Header -->
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="font-bold text-3xl lg:text-4xl text-gray-900">Products</h1>
                <p class="text-sm text-gray-500 mt-1">
                    Manage sari-sari store inventory, pricing, stock levels, and tax settings.
                </p>
            </div>

           <button
                type="button"
                class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-700 transition cursor-pointer"
                @click="showCreateModal = true"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" d="M12 5v14M5 12h14" />
                </svg>
                Add Product
            </button>

        </div>

        <!-- Status banner -->
        <div
            v-if="statusMessage"
            class="px-4 py-2.5 rounded-lg text-sm font-medium border"
            :class="
                statusMessage.type === 'success'
                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                    : 'bg-red-50 text-red-700 border-red-200'
            "
        >
            {{ statusMessage.text }}
        </div>

        <!-- Card container: Search/Filters + Table + Paginator -->
        <div class="rounded-xl border border-gray-200 bg-white shadow-sm overflow-hidden">
            <!-- Search & Filter toolbar -->
            <div class="p-4 border-b border-gray-200 flex flex-col lg:flex-row lg:items-center gap-3">
                <!-- Search -->
                <div class="relative flex-1 min-w-0">
                    <svg
                        class="w-4 h-4 text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        viewBox="0 0 24 24"
                    >
                        <circle cx="11" cy="11" r="7" />
                        <path stroke-linecap="round" d="M20 20l-3.5-3.5" />
                    </svg>

                    <input
                        :value="search"
                        type="text"
                        placeholder="Search product name or SKU"
                        class="w-full rounded-lg border border-gray-300 bg-white pl-10 pr-9 py-2 text-sm text-gray-800 placeholder-gray-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                        @input="onSearchInput($event.target.value)"
                    />

                    <button
                        v-if="search"
                        type="button"
                        aria-label="Clear search"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 p-1"
                        @click="clearSearch"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Filters -->
                <div class="flex flex-wrap items-center gap-2.5">
                    <select
                        v-model="category"
                        aria-label="Filter by category"
                        class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                        @change="onFilterChange"
                    >
                        <option value="">All Categories</option>
                        <option v-for="cat in categoryOptions" :key="cat" :value="cat">
                            {{ cat }}
                        </option>
                    </select>

                    <select
                        v-model="stockStatus"
                        aria-label="Filter by stock status"
                        class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                        @change="onFilterChange"
                    >
                        <option value="">All Stock</option>
                        <option value="in_stock">In Stock</option>
                        <option value="low_stock">Low Stock (1–5)</option>
                        <option value="out_of_stock">Out of Stock</option>
                    </select>

                    <select
                        v-model="taxType"
                        aria-label="Filter by tax type"
                        class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                        @change="onFilterChange"
                    >
                        <option value="">All Tax Types</option>
                        <option value="vatable">VATable</option>
                        <option value="vat_exempt">VAT-Exempt</option>
                        <option value="zero_rated">Zero-Rated</option>
                    </select>

                    <button
                        v-if="hasActiveFilters"
                        type="button"
                        class="rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-sm font-medium text-gray-600 hover:bg-gray-100 transition cursor-pointer"
                        @click="resetFilters"
                    >
                        Reset
                    </button>
                </div>
            </div>

            <!-- Table -->
            <ProductsTable
                :items="displayedItems"
                :sort="sort"
                :direction="direction"
                :loading="loading"
                :has-active-filters="hasActiveFilters"
                @sort="onSort"
                @delete="deleteTarget = $event"
                @reset-filters="resetFilters"
            />

            <!-- Paginator -->
            <Paginator
                :current-page="pagination.currentPage"
                :last-page="pagination.lastPage"
                :from="pagination.from"
                :to="pagination.to"
                :total="pagination.total"
                :per-page="pagination.perPage"
                :disabled="loading"
                @change-page="onPageChange"
                @change-per-page="onPerPageChange"
            />
        </div>

        <!-- Delete confirmation dialog -->
        <div
            v-if="deleteTarget"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
            @click.self="deleteTarget = null"
        >
            <div class="w-full max-w-sm rounded-xl bg-white p-5 shadow-xl border border-gray-200 flex flex-col gap-3">
                <h2 class="text-lg font-bold text-gray-900">Delete product?</h2>
                <p class="text-sm text-gray-600">
                    Are you sure you want to remove
                    <span class="font-semibold text-gray-900">{{ deleteTarget.name }}</span>
                    ({{ deleteTarget.sku }})? This action cannot be undone.
                </p>
                <div class="flex items-center justify-end gap-2 pt-2">
                    <button
                        type="button"
                        :disabled="deleting"
                        class="rounded-lg border border-gray-300 px-3.5 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 cursor-pointer disabled:opacity-50"
                        @click="deleteTarget = null"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        :disabled="deleting"
                        class="rounded-lg bg-red-600 px-3.5 py-2 text-sm font-semibold text-white hover:bg-red-700 cursor-pointer disabled:opacity-50"
                        @click="confirmDelete"
                    >
                        {{ deleting ? 'Deleting...' : 'Delete' }}
                    </button>
                </div>
            </div>
        </div>
        <!-- Create product modal -->
        <CreateProductModal
            :show="showCreateModal"
            :categories="props.categories"
            :vat-rate="vatRate"
            :save-url="saveUrl"
            @close="showCreateModal = false"
            @created="onProductCreated"
        />

    </div>
</template>
