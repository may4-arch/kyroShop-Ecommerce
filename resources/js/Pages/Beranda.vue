<script setup>
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import { formatIdr } from '@/utils/currency';
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    categories: {
        type: Array,
        default: () => [],
    },
    products: {
        type: Array,
        default: () => [],
    },
    initialSearch: {
        type: String,
        default: '',
    },
    mainStoreLocation: {
        type: String,
        default: '',
    },
});

const selectedCategoryId = ref('all');
const searchQuery = ref(props.initialSearch ?? '');

const filteredProducts = computed(() => {
    const query = searchQuery.value.trim().toLowerCase();

    return props.products.filter((product) => {
        const matchesCategory =
            selectedCategoryId.value === 'all' ||
            String(product.category_id) === String(selectedCategoryId.value);

        const categoryName = (product.category?.name ?? '').toLowerCase();
        const matchesQuery =
            !query ||
            product.name.toLowerCase().includes(query) ||
            categoryName.includes(query);

        return matchesCategory && matchesQuery;
    });
});

const getActiveVoucher = (product) => {
    const list = product.product_vouchers ?? [];
    if (!list.length) {
        return null;
    }

    return [...list].sort(
        (a, b) => Number(a.total_price) - Number(b.total_price),
    )[0];
};

const getDiscountBadge = (product, promo) => {
    if (!promo) {
        return '';
    }

    if (promo.voucher?.type === 'percent') {
        return `${Number(promo.voucher.value)}%`;
    }

    const salesPrice = Number(product.sales_price ?? 0);
    const totalPrice = Number(promo.total_price ?? 0);
    if (salesPrice > 0 && totalPrice < salesPrice) {
        const pct = Math.round(((salesPrice - totalPrice) / salesPrice) * 100);
        return pct > 0 ? `${pct}%` : 'PROMO';
    }

    return 'PROMO';
};

const getQtyLabel = (promo) => {
    if (!promo) {
        return '';
    }

    return promo.qty_min === promo.qty_max
        ? `Beli ${promo.qty_min}`
        : `Beli ${promo.qty_min}-${promo.qty_max}`;
};
</script>

<template>
    <div class="min-h-screen bg-white text-gray-800">
        <Head title="Beranda" />

        <!-- Header Customer: Logo + Search + Keranjang, Pesanan & Profil + Lokasi Toko -->
        <header class="sticky top-0 z-20 border-b border-gray-200 bg-white">
            <div class="mx-auto max-w-7xl px-3 py-2 sm:px-6">
                <div class="flex flex-wrap items-center justify-between gap-2.5 sm:flex-nowrap sm:gap-4">
                    <!-- Brand Logo -->
                    <Link :href="route('beranda')" class="shrink-0">
                        <img
                            src="/images/LOGO_KYROPEDIA_nobg.png"
                            alt="kyroPedia"
                            class="h-11 w-auto object-contain sm:h-16 md:h-20"
                        />
                    </Link>

                    <!-- Search Input -->
                    <div class="relative order-last w-full sm:order-none sm:flex-1">
                        <span
                            class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400"
                        >
                            <svg
                                xmlns="http://www.w3.org/2000/svg"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                class="h-4 w-4"
                            >
                                <circle cx="11" cy="11" r="8" />
                                <path d="m21 21-4.3-4.3" />
                            </svg>
                        </span>
                        <input
                            v-model="searchQuery"
                            type="search"
                            placeholder="Cari produk eletrik yang kamu butuhkan..."
                            class="block w-full rounded-lg border border-gray-300 bg-white py-2 pl-10 pr-4 text-sm text-gray-800 placeholder-gray-400 focus:border-[#005CE6] focus:outline-none focus:ring-1 focus:ring-[#005CE6]"
                        />
                    </div>

                    <!-- Customer Actions: Keranjang, Pesanan, Profil -->
                    <div class="flex shrink-0 items-center gap-2">
                        <!-- Keranjang -->
                        <Link
                            :href="route('cart.index')"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-semibold text-gray-700 hover:border-[#005CE6] hover:text-[#005CE6] sm:text-sm"
                        >
                            <svg
                                xmlns="http://www.w3.org/2000/svg"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                class="h-4 w-4"
                            >
                                <circle cx="8" cy="21" r="1" />
                                <circle cx="19" cy="21" r="1" />
                                <path
                                    d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"
                                />
                            </svg>
                            <span class="hidden sm:inline">Keranjang</span>
                            <span
                                v-if="$page.props.cartCount > 0"
                                class="rounded-full bg-[#005CE6] px-1.5 py-0.5 text-[10px] font-bold leading-none text-white"
                            >
                                {{ $page.props.cartCount }}
                            </span>
                        </Link>

                        <!-- Pesanan -->
                        <Link
                            :href="route('orders.index')"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-semibold text-gray-700 hover:border-[#005CE6] hover:text-[#005CE6] sm:text-sm"
                        >
                            <svg
                                xmlns="http://www.w3.org/2000/svg"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                class="h-4 w-4"
                            >
                                <path
                                    d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"
                                />
                                <polyline points="14 2 14 8 20 8" />
                                <line x1="16" y1="13" x2="8" y2="13" />
                                <line x1="16" y1="17" x2="8" y2="17" />
                            </svg>
                            <span class="hidden sm:inline">Pesanan</span>
                        </Link>

                        <!-- Profil Dropdown -->
                        <Dropdown align="right" width="48">
                            <template #trigger>
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-2 rounded-lg bg-[#005CE6] px-3.5 py-2 text-xs font-bold text-white hover:bg-[#004CC2] focus:outline-none sm:text-sm"
                                >
                                    <svg
                                        xmlns="http://www.w3.org/2000/svg"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        class="h-4 w-4"
                                    >
                                        <path
                                            d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"
                                        />
                                        <circle cx="12" cy="7" r="4" />
                                    </svg>
                                    <span class="max-w-[110px] truncate">
                                        {{ $page.props.auth?.user?.name ?? 'Profil' }}
                                    </span>
                                </button>
                            </template>

                            <template #content>
                                <DropdownLink :href="route('profile.edit')">
                                    Profil Saya
                                </DropdownLink>
                                <DropdownLink :href="route('addresses.index')">
                                    Lokasi Terdaftar
                                </DropdownLink>
                                <DropdownLink
                                    :href="route('logout')"
                                    method="post"
                                    as="button"
                                >
                                    Keluar
                                </DropdownLink>
                            </template>
                        </Dropdown>
                    </div>
                </div>

                <!-- Lokasi Toko -->
                <div class="mt-2 flex items-center justify-end">
                    <div class="inline-flex items-center gap-1 text-xs text-gray-600">
                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            class="h-3.5 w-3.5 text-gray-500"
                        >
                            <path
                                d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"
                            />
                            <circle cx="12" cy="10" r="3" />
                        </svg>
                        <span>Lokasi Toko</span>
                        <span class="font-bold text-gray-800">
                            {{ mainStoreLocation || 'Bogor' }}
                        </span>
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <main class="mx-auto max-w-7xl px-3 py-4 sm:px-6 sm:py-6">
            <!-- Category Tabs -->
            <nav
                aria-label="Kategori Produk Listrik"
                class="mb-4 flex items-center gap-4 overflow-x-auto border-b border-gray-100 pb-2 sm:mb-6 sm:gap-6"
            >
                <button
                    type="button"
                    @click="selectedCategoryId = 'all'"
                    class="shrink-0 pb-2 text-sm focus:outline-none"
                    :class="
                        selectedCategoryId === 'all'
                            ? 'border-b-2 border-[#005CE6] font-bold text-[#005CE6]'
                            : 'font-medium text-gray-600'
                    "
                >
                    Semua
                </button>
                <button
                    v-for="category in categories"
                    :key="category.id"
                    type="button"
                    @click="selectedCategoryId = category.id"
                    class="shrink-0 pb-2 text-sm focus:outline-none"
                    :class="
                        selectedCategoryId === category.id
                            ? 'border-b-2 border-[#005CE6] font-bold text-[#005CE6]'
                            : 'font-medium text-gray-600'
                    "
                >
                    {{ category.name }}
                </button>
            </nav>

            <!-- Product Grid -->
            <div
                v-if="filteredProducts.length > 0"
                class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 sm:gap-3.5 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6"
            >
                <Link
                    v-for="product in filteredProducts"
                    :key="product.id"
                    :href="route('products.show', product.id)"
                    class="flex flex-col overflow-hidden rounded-xl border border-gray-200 bg-white hover:border-[#005CE6]"
                >
                    <!-- Product Media / Placeholder + Discount Badge -->
                    <div
                        class="relative flex aspect-square flex-col items-center justify-center overflow-hidden bg-gray-100 text-center"
                    >
                        <img
                            v-if="product.image"
                            :src="`/storage/${product.image}`"
                            :alt="product.name"
                            class="h-full w-full object-cover"
                        />
                        <span
                            v-else
                            class="rounded-full bg-white px-2.5 py-1 text-[11px] font-semibold text-gray-500"
                        >
                            {{ product.category?.name ?? 'Produk' }}
                        </span>

                        <!-- Top-Left Discount Badge -->
                        <span
                            v-if="getActiveVoucher(product)"
                            class="absolute left-2 top-2 rounded-md bg-rose-600 px-2 py-0.5 text-[11px] font-bold text-white"
                        >
                            -{{
                                getDiscountBadge(
                                    product,
                                    getActiveVoucher(product),
                                )
                            }}
                        </span>

                        <!-- Out of Stock Overlay Badge -->
                        <span
                            v-if="product.stock <= 0"
                            class="absolute bottom-2 right-2 rounded bg-gray-900/80 px-2 py-0.5 text-[10px] font-semibold text-white"
                        >
                            Stok Habis
                        </span>
                    </div>

                    <!-- Product Details -->
                    <div class="flex flex-1 flex-col p-3">
                        <span class="text-[10px] font-medium text-gray-400">
                            {{ product.category?.name ?? 'Produk' }}
                        </span>

                        <h2
                            class="mt-0.5 line-clamp-2 text-xs font-medium leading-snug text-gray-800"
                        >
                            {{ product.name }}
                        </h2>

                        <!-- Price Section: Discounted vs Normal -->
                        <div class="mt-2">
                            <template v-if="getActiveVoucher(product)">
                                <p class="text-sm font-bold text-rose-600">
                                    {{
                                        formatIdr(
                                            getActiveVoucher(product)
                                                .total_price,
                                        )
                                    }}
                                </p>

                                <div class="mt-0.5 flex items-center gap-1.5">
                                    <span
                                        class="rounded bg-rose-50 px-1 py-0.5 text-[10px] font-bold text-rose-600"
                                    >
                                        {{
                                            getDiscountBadge(
                                                product,
                                                getActiveVoucher(product),
                                            )
                                        }}
                                    </span>
                                    <span
                                        class="truncate text-[11px] text-gray-400 line-through"
                                    >
                                        {{ formatIdr(product.sales_price) }}
                                    </span>
                                </div>

                                <p
                                    v-if="getActiveVoucher(product).voucher"
                                    class="mt-1 truncate text-[10px] font-medium text-orange-600"
                                >
                                    {{ getActiveVoucher(product).voucher.code }}
                                    ·
                                    {{ getQtyLabel(getActiveVoucher(product)) }}
                                </p>
                            </template>

                            <template v-else>
                                <p class="text-sm font-bold text-gray-900">
                                    {{ formatIdr(product.sales_price) }}
                                </p>
                            </template>
                        </div>

                        <!-- Star Product, Sold & Stock -->
                        <div
                            class="mt-auto space-y-1 border-t border-gray-100 pt-2.5 text-[11px] text-gray-500"
                        >
                            <div class="flex items-center gap-1">
                                <div
                                    class="flex items-center text-sm leading-none text-amber-400"
                                    aria-label="Rating produk"
                                >
                                    <span>★</span>
                                </div>
                                <span class="font-medium text-gray-700">
                                    {{ Number(product.reviews_avg_rate ?? 0).toFixed(1) }}
                                </span>
                                <span>·</span>
                                <span class="truncate">
                                    {{ Number(product.sold_count ?? 0) }} terjual
                                </span>
                            </div>

                            <p class="text-[10px] text-gray-400">
                                Stok:
                                <span class="font-semibold text-gray-600">
                                    {{ product.stock }}
                                </span>
                            </p>
                        </div>
                    </div>
                </Link>
            </div>

            <!-- Empty State -->
            <div
                v-else
                class="rounded-xl border border-gray-200 py-16 text-center"
            >
                <p class="text-sm font-semibold text-gray-700">
                    Produk tidak ditemukan
                </p>
                <p class="mt-1 text-xs text-gray-500">
                    Coba kata kunci atau pilih kategori lain.
                </p>
            </div>
        </main>
    </div>
</template>
