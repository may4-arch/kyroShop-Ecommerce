<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

defineProps({
    canLogin: {
        type: Boolean,
        default: true,
    },
    canRegister: {
        type: Boolean,
        default: true,
    },
});

const categories = [
    'Semua',
    'Kabel',
    'Lampu',
    'Panel',
    'MCB & Breaker',
    'Saklar & Stop Kontak',
    'Pipa & Conduit',
    'Alat Ukur',
    'Aksesoris Listrik',
];

const products = [
    {
        id: 1,
        name: 'Kabel Listrik NYM 3x2.5mm SNI 50 Meter Tembaga Murni',
        category: 'Kabel',
        price: 585000,
        
        discount: '15%',
        promo: 'Hemat s.d 8% Pakai Voucher',
        rating: '5.0',
        sold: '3rb+ terjual',
    },
    {
        id: 2,
        name: 'Lampu LED Bulb 18 Watt Putih Cool Daylight Garansi 2 Tahun',
        category: 'Lampu',
        price: 34500,
        discount: '35%',
        promo: 'Hemat s.d 8% Pakai Voucher',
        rating: '4.9',
        sold: '25rb+ terjual',
    },
    {
        id: 3,
        name: 'Box Panel Listrik Indoor 40x60x20cm Plat Besi Powder Coating',
        category: 'Panel',
        price: 425000,
        discount: '20%',
        promo: 'Hemat s.d 5% Pakai Voucher',
        rating: '4.9',
        sold: '1rb+ terjual',
    },
    {
        id: 4,
        name: 'MCB 1 Phase 16A 6kA SNI Pengaman Instalasi Rumah & Industri',
        category: 'MCB & Breaker',
        price: 68000,
        discount: '25%',
        promo: 'Hemat s.d 8% Pakai Voucher',
        rating: '5.0',
        sold: '12rb+ terjual',
    },
    {
        id: 5,
        name: 'Stop Kontak 4 Lubang + Saklar Individual Kabel 3 Meter SNI',
        category: 'Saklar & Stop Kontak',
        price: 72500,
        discount: '30%',
        promo: 'Hemat s.d 8% Pakai Voucher',
        rating: '4.9',
        sold: '18rb+ terjual',
    },
    {
        id: 6,
        name: 'Pipa Conduit PVC 20mm Panjang 2.9m High Impact Tahan Api',
        category: 'Pipa & Conduit',
        price: 16500,
        discount: '10%',
        promo: '',
        rating: '4.8',
        sold: '9rb+ terjual',
    },
    {
        id: 7,
        name: 'Kabel NYA 1.5mm 100 Meter Roll Warna Merah / Hitam / Biru SNI',
        category: 'Kabel',
        price: 315000,
        discount: '18%',
        promo: 'Hemat s.d 5% Pakai Voucher',
        rating: '4.9',
        sold: '4rb+ terjual',
    },
    {
        id: 8,
        name: 'Lampu Sorot LED Floodlight 50W IP66 Waterproof Outdoor',
        category: 'Lampu',
        price: 118000,
        discount: '40%',
        promo: 'Hemat s.d 8% Pakai Voucher',
        rating: '4.8',
        sold: '7rb+ terjual',
    },
    {
        id: 9,
        name: 'Multimeter Digital Auto Range AC/DC Voltage & Tang Ampere',
        category: 'Alat Ukur',
        price: 195000,
        discount: '28%',
        promo: 'Hemat s.d 5% Pakai Voucher',
        rating: '4.9',
        sold: '2rb+ terjual',
    },
    {
        id: 10,
        name: 'Box MCB Inbow 8 Group Pintu Transparan Bahan ABS Tebal',
        category: 'Panel',
        price: 94000,
        discount: '22%',
        promo: '',
        rating: '4.9',
        sold: '5rb+ terjual',
    },
    {
        id: 11,
        name: 'Saklar Ganda Inbow Minimalis Frame Putih + Inbow Dus SNI',
        category: 'Saklar & Stop Kontak',
        price: 28500,
        discount: '20%',
        promo: 'Hemat s.d 5% Pakai Voucher',
        rating: '4.9',
        sold: '15rb+ terjual',
    },
    {
        id: 12,
        name: 'Isolasi Listrik PVC Hitam 19mm x 20 Yard Daya Rekat Tinggi',
        category: 'Aksesoris Listrik',
        price: 12500,
        discount: '30%',
        promo: '',
        rating: '4.9',
        sold: '40rb+ terjual',
    },
    {
        id: 13,
        name: 'ELCB / RCCB 2 Phase 40A 30mA Anti Kontak Pengaman Bocor Arus',
        category: 'MCB & Breaker',
        price: 265000,
        discount: '15%',
        promo: 'Hemat s.d 8% Pakai Voucher',
        rating: '5.0',
        sold: '3rb+ terjual',
    },
    {
        id: 14,
        name: 'Tespen Digital LCD Detektor Tegangan AC/DC 12-250V',
        category: 'Alat Ukur',
        price: 24000,
        discount: '35%',
        promo: '',
        rating: '4.8',
        sold: '22rb+ terjual',
    },
];

const selectedCategory = ref('Semua');
const searchQuery = ref('');

const filteredProducts = computed(() => {
    const query = searchQuery.value.trim().toLowerCase();

    return products.filter((product) => {
        const matchesCategory =
            selectedCategory.value === 'Semua' ||
            product.category === selectedCategory.value;

        const matchesQuery =
            !query ||
            product.name.toLowerCase().includes(query) ||
            product.category.toLowerCase().includes(query);

        return matchesCategory && matchesQuery;
    });
});

const formatRupiah = (amount) => {
    return 'Rp' + new Intl.NumberFormat('id-ID').format(amount);
};
</script>

<template>
    <div class="min-h-screen bg-white text-gray-800">
        <Head title="Beranda" />

        <!-- Clean Header: Search + Masuk & Daftar + Lokasi Toko -->
        <header class="sticky top-0 z-20 border-b border-gray-200 bg-white">
            <div class="mx-auto max-w-7xl px-4 py-3 sm:px-6">
                <div class="flex items-center gap-3 sm:gap-4">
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
                            class="block w-full rounded-lg border border-gray-300 bg-white py-2 pl-10 pr-4 text-sm text-gray-800 placeholder-gray-400 focus:border-[#0EA5E9] focus:outline-none focus:ring-1 focus:ring-[#0EA5E9]"
                        />
                    </div>

                    <!-- Auth Buttons -->
                    <div v-if="canLogin" class="flex shrink-0 items-center gap-2.5">
                        <Link
                            v-if="$page.props.auth?.user"
                            :href="route('dashboard')"
                            class="rounded-lg bg-[#0EA5E9] px-4 py-2 text-sm font-bold text-white hover:bg-[#0284C7]"
                        >
                            Dashboard
                        </Link>

                        <template v-else>
                            <Link
                                :href="route('login')"
                                class="rounded-lg border border-[#0EA5E9] bg-white px-4 py-2 text-sm font-bold text-[#0EA5E9] hover:bg-sky-50"
                            >
                                Masuk
                            </Link>
                            <Link
                                v-if="canRegister"
                                :href="route('register')"
                                class="rounded-lg bg-[#0EA5E9] px-4 py-2 text-sm font-bold text-white hover:bg-[#0284C7]"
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
            <!-- Category Tabs (Khusus Listrik) -->
            <nav
                aria-label="Kategori Produk Listrik"
                class="mb-6 flex items-center gap-6 overflow-x-auto border-b border-gray-100 pb-2"
            >
                <button
                    v-for="category in categories"
                    :key="category"
                    type="button"
                    @click="selectedCategory = category"
                    class="shrink-0 pb-2 text-sm focus:outline-none"
                    :class="
                        selectedCategory === category
                            ? 'border-b-2 border-[#0EA5E9] font-bold text-[#0EA5E9]'
                            : 'font-medium text-gray-600'
                    "
                >
                    {{ category }}
                </button>
            </nav>

            <!-- Product Grid (No Images, No Per-Product Location) -->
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
                            v-if="product.discount"
                            class="absolute left-2.5 top-2.5 rounded-md bg-rose-500 px-2 py-0.5 text-[11px] font-bold text-white"
                        >
                            {{ product.discount }}
                        </span>
                        <span
                            class="rounded-full bg-white px-2.5 py-1 text-[11px] font-semibold text-gray-500"
                        >
                            {{ product.category }}
                        </span>
                    </div>

                    <!-- Product Details -->
                    <div class="flex flex-1 flex-col p-3">
                        <h2 class="line-clamp-2 text-xs leading-snug text-gray-800">
                            {{ product.name }}
                        </h2>

                        <p class="mt-2 text-sm font-bold text-rose-600">
                            {{ formatRupiah(product.price) }}
                        </p>

                        <p
                            v-if="product.promo"
                            class="mt-1 truncate text-[11px] font-medium text-orange-600"
                        >
                            {{ product.promo }}
                        </p>

                        <div
                            class="mt-auto flex items-center gap-1 pt-2 text-[11px] text-gray-500"
                        >
                            <span class="text-amber-400">★</span>
                            <span>{{ product.rating }}</span>
                            <span>·</span>
                            <span class="truncate">{{ product.sold }}</span>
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
