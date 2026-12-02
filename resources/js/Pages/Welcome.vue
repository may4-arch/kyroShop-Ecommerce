<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    canLogin: {
        type: Boolean,
        default: true,
    },
    canRegister: {
        type: Boolean,
        default: true,
    },
    categories: {
        type: Array,
        default: () => [],
    },
    products: {
        type: Array,
        default: () => [],
    },
});

const selectedCategoryId = ref('all');
const searchQuery = ref('');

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
</script>

<template>
    <div class="min-h-screen bg-white text-gray-800">
        <Head title="Beranda" />

        <!-- Clean Header: Logo + Search + Masuk & Daftar + Lokasi Toko -->
        <header class="sticky top-0 z-20 border-b border-gray-200 bg-white">
            <div class="mx-auto max-w-7xl px-4 py-2 sm:px-6">
                <div class="flex items-center gap-3 sm:gap-4">
                    <!-- Brand Logo -->
                    <Link href="/" class="shrink-0">
                        <img
                            src="/images/logo_withbackground.jpeg"
                            alt="kyroShop"
                            class="h-16 w-auto object-contain sm:h-20"
                        />
                    </Link>

                    <!-- Search Input -->
                    <div class="relative flex-1">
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
                            placeholder="Cari kabel, lampu, panel, MCB..."
                            class="block w-full rounded-lg border border-gray-300 bg-white py-2 pl-10 pr-4 text-sm text-gray-800 placeholder-gray-400 focus:border-[#005CE6] focus:outline-none focus:ring-1 focus:ring-[#005CE6]"
                        />
                    </div>

                    <!-- Auth Buttons -->
                    <div v-if="canLogin" class="flex shrink-0 items-center gap-2.5">
                        <Link
                            v-if="$page.props.auth?.user"
                            :href="route('dashboard')"
                            class="rounded-lg bg-[#005CE6] px-4 py-2 text-sm font-bold text-white hover:bg-[#004CC2]"
                        >
                            Dashboard
                        </Link>

                        <template v-else>
                            <Link
                                :href="route('login')"
                                class="rounded-lg border border-[#005CE6] bg-white px-4 py-2 text-sm font-bold text-[#005CE6] hover:bg-blue-50"
                            >
                                Masuk
                            </Link>
                            <Link
                                v-if="canRegister"
                                :href="route('register')"
                                class="rounded-lg bg-[#005CE6] px-4 py-2 text-sm font-bold text-white hover:bg-[#004CC2]"
                            >
                                Daftar
                            </Link>
                        </template>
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
                        <span class="font-bold text-gray-800">Bogor</span>
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6">
            <!-- Category Tabs (Dari Table categories) -->
            <nav
                aria-label="Kategori Produk Listrik"
                class="mb-6 flex items-center gap-6 overflow-x-auto border-b border-gray-100 pb-2"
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

            <!-- Product Grid (Dari Table products, Tanpa Image) -->
            <div
                v-if="filteredProducts.length > 0"
                class="grid grid-cols-2 gap-3.5 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6"
            >
                <article
                    v-for="product in filteredProducts"
                    :key="product.id"
                    class="flex flex-col overflow-hidden rounded-xl border border-gray-200 bg-white"
                >
                    <!-- Placeholder Box (Tanpa Image) -->
                    <div
                        class="relative flex aspect-square flex-col items-center justify-center bg-gray-100 p-4 text-center"
                    >
                        <span
                            class="rounded-full bg-white px-2.5 py-1 text-[11px] font-semibold text-gray-500"
                        >
                            {{ product.category?.name ?? 'Produk' }}
                        </span>
                    </div>

                    <!-- Product Details -->
                    <div class="flex flex-1 flex-col p-3">
                        <h2 class="line-clamp-2 text-xs leading-snug text-gray-800">
                            {{ product.name }}
                        </h2>

                        <p class="mt-2 text-sm font-bold text-rose-600">
                            {{ $formatIdr(product.sales_price) }}
                        </p>

                        <div
                            class="mt-auto flex items-center gap-1 pt-2 text-[11px] text-gray-500"
                        >
                            <span class="text-amber-400">★</span>
                            <span>0</span>
                            <span>·</span>
                            <span class="truncate">0 terjual</span>
                        </div>
                    </div>
                </article>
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
