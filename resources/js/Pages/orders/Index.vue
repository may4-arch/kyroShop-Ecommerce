<script setup>
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import { formatIdr } from '@/utils/currency';
import { Head, Link, router } from '@inertiajs/vue3';

defineProps({
    orders: {
        type: Array,
        default: () => [],
    },
});

const statusLabels = {
    pending: 'Pending',
    process: 'Dikemas',
    await: 'Menunggu Driver',
    shipped: 'Dikirim',
    cancelled: 'Dibatalkan Toko',
    completed: 'Diterima',
};

const statusClass = (status) => {
    if (status === 'completed') {
        return 'bg-emerald-50 text-emerald-700 border-emerald-200';
    }
    if (status === 'cancelled') {
        return 'bg-rose-50 text-rose-700 border-rose-200';
    }
    return 'bg-blue-50 text-[#005CE6] border-blue-200';
};

const formatDate = (value) => (value ? String(value).slice(0, 10) : '-');

const markFinished = (orderId) => {
    router.post(
        route('orders.finish', orderId),
        {},
        { preserveScroll: true },
    );
};

const buyAgain = (orderId) => {
    router.post(route('orders.buy-again', orderId));
};
</script>

<template>
    <div class="min-h-screen bg-gray-50 text-gray-800">
        <Head title="Pesanan Saya" />

        <!-- Header Customer -->
        <header class="sticky top-0 z-20 border-b border-gray-200 bg-white">
            <div
                class="mx-auto flex max-w-5xl items-center justify-between gap-3 px-4 py-2 sm:px-6"
            >
                <Link :href="route('beranda')" class="shrink-0">
                    <img
                        src="/images/LOGO_KYROPEDIA_nobg.png"
                        alt="kyroPedia"
                        class="h-14 w-auto object-contain sm:h-16"
                    />
                </Link>

                <div class="flex items-center gap-2">
                    <Link
                        :href="route('cart.index')"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-semibold text-gray-700 hover:border-[#005CE6] hover:text-[#005CE6] sm:text-sm"
                    >
                        <span>Keranjang</span>
                        <span
                            v-if="$page.props.cartCount > 0"
                            class="rounded-full bg-[#005CE6] px-1.5 py-0.5 text-[10px] font-bold leading-none text-white"
                        >
                            {{ $page.props.cartCount }}
                        </span>
                    </Link>

                    <Link
                        :href="route('orders.index')"
                        class="inline-flex items-center rounded-lg border border-[#005CE6] bg-blue-50 px-3 py-2 text-xs font-bold text-[#005CE6] sm:text-sm"
                    >
                        Pesanan
                    </Link>

                    <Dropdown align="right" width="48">
                        <template #trigger>
                            <button
                                type="button"
                                class="inline-flex items-center gap-2 rounded-lg bg-[#005CE6] px-3.5 py-2 text-xs font-bold text-white hover:bg-[#004CC2] focus:outline-none sm:text-sm"
                            >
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
        </header>

        <!-- Main Content -->
        <main class="mx-auto max-w-5xl px-4 py-7 sm:px-6">
            <div class="mb-5 flex items-center justify-between">
                <h1 class="text-xl font-bold text-gray-900 sm:text-2xl">
                    Pesanan Saya
                </h1>
                <Link
                    :href="route('beranda')"
                    class="text-xs font-semibold text-[#005CE6] sm:text-sm"
                >
                    ← Kembali ke Beranda
                </Link>
            </div>

            <div
                v-if="orders.length === 0"
                class="rounded-xl border border-gray-200 bg-white py-14 text-center"
            >
                <p class="text-sm font-bold text-gray-800">
                    Belum ada pesanan
                </p>
                <Link
                    :href="route('beranda')"
                    class="mt-4 inline-block rounded-lg bg-[#005CE6] px-5 py-2 text-xs font-bold text-white hover:bg-[#004CC2]"
                >
                    Belanja Sekarang
                </Link>
            </div>

            <div v-else class="space-y-3">
                <div
                    v-for="order in orders"
                    :key="order.id"
                    class="rounded-xl border border-gray-200 bg-white p-4 sm:p-5"
                >
                    <div
                        class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-3"
                    >
                        <div class="text-xs text-gray-500">
                            Tanggal Checkout:
                            <span class="font-semibold text-gray-800">
                                {{ formatDate(order.created_at) }}
                            </span>
                        </div>

                        <span
                            class="rounded-full border px-2.5 py-0.5 text-xs font-bold"
                            :class="statusClass(order.status)"
                        >
                            {{ statusLabels[order.status] ?? order.status }}
                        </span>
                    </div>

                    <div
                        class="mt-3 flex flex-wrap items-center justify-between gap-4"
                    >
                        <div class="space-y-1 text-xs">
                            <p class="text-gray-500">
                                Total Belanja
                                <span
                                    class="ms-1 text-sm font-bold text-gray-900"
                                >
                                    {{ formatIdr(order.total) }}
                                </span>
                            </p>

                            <p
                                v-if="Number(order.discount) > 0"
                                class="font-semibold text-emerald-600"
                            >
                                Hemat {{ formatIdr(order.discount) }}
                            </p>
                        </div>

                        <div class="flex items-center gap-2">
                            <Link
                                :href="route('orders.show', order.id)"
                                class="rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 hover:border-[#005CE6] hover:text-[#005CE6]"
                            >
                                Detail
                            </Link>

                            <template v-if="order.status === 'completed'">
                                <button
                                    v-if="!order.finished_at"
                                    type="button"
                                    @click="markFinished(order.id)"
                                    class="rounded-lg bg-[#005CE6] px-4 py-2 text-xs font-bold text-white hover:bg-[#004CC2] focus:outline-none"
                                >
                                    Selesai
                                </button>
                                <template v-else>
                                    <Link
                                        :href="route('orders.reviews.create', order.id)"
                                        class="rounded-lg bg-[#005CE6] px-4 py-2 text-xs font-bold text-white hover:bg-[#004CC2]"
                                    >
                                        Beri Ulasan
                                    </Link>
                                    <button
                                        type="button"
                                        @click="buyAgain(order.id)"
                                        class="rounded-lg border border-[#005CE6] bg-white px-4 py-2 text-xs font-bold text-[#005CE6] hover:bg-blue-50 focus:outline-none"
                                    >
                                        Beli Lagi
                                    </button>
                                </template>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</template>
