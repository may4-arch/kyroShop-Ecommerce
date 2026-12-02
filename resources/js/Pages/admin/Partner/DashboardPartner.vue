<script setup>
import PartnerLayout from '@/Layouts/PartnerLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    stats: {
        type: Object,
        required: true,
    },
    recentOrders: {
        type: Array,
        default: () => [],
    },
});

const formatRupiah = (amount) =>
    'Rp' + new Intl.NumberFormat('id-ID').format(amount ?? 0);

const statusStyle = {
    pending: { label: 'Menunggu', cls: 'border-amber-200 bg-amber-50 text-amber-700' },
    paid: { label: 'Dibayar', cls: 'border-sky-200 bg-sky-50 text-sky-700' },
    failed: { label: 'Gagal', cls: 'border-rose-200 bg-rose-50 text-rose-700' },
    expired: { label: 'Kedaluwarsa', cls: 'border-gray-200 bg-gray-100 text-gray-600' },
    cancelled: { label: 'Dibatalkan', cls: 'border-gray-200 bg-gray-100 text-gray-600' },
};
</script>

<template>
    <PartnerLayout
        title="Dashboard Partner"
        subtitle="Ringkasan performa dan data toko Anda."
        active="dashboard"
    >
        <Head title="Dashboard Partner" />

        <div class="space-y-6">
            <!-- KPI Row (4 Cards in 1 row on md+) -->
            <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div
                    class="rounded-lg border border-gray-200 border-t-4 border-t-[#0EA5E9] bg-white p-4"
                >
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-semibold text-gray-500">
                            Total Pendapatan
                        </p>
                        <span
                            class="rounded bg-sky-50 px-2 py-0.5 text-[10px] font-bold text-[#0284C7]"
                        >
                            PAID
                        </span>
                    </div>
                    <p class="mt-2 text-2xl font-bold text-gray-900">
                        {{ formatRupiah(stats.revenue) }}
                    </p>
                    <p class="mt-1 text-[11px] text-gray-400">
                        Akumulasi transaksi lunas
                    </p>
                </div>

                <div class="rounded-lg border border-gray-200 bg-white p-4">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-semibold text-gray-500">
                            Total Pesanan
                        </p>
                        <span
                            class="rounded bg-gray-100 px-2 py-0.5 text-[10px] font-bold text-gray-600"
                        >
                            ORDERS
                        </span>
                    </div>
                    <p class="mt-2 text-2xl font-bold text-gray-900">
                        {{ stats.orders }}
                    </p>
                    <p class="mt-1 text-[11px] text-gray-400">
                        Seluruh pesanan masuk
                    </p>
                </div>

                <div class="rounded-lg border border-gray-200 bg-white p-4">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-semibold text-gray-500">
                            Total Produk
                        </p>
                        <span
                            class="rounded bg-gray-100 px-2 py-0.5 text-[10px] font-bold text-gray-600"
                        >
                            CATALOG
                        </span>
                    </div>
                    <p class="mt-2 text-2xl font-bold text-gray-900">
                        {{ stats.products }}
                    </p>
                    <p class="mt-1 text-[11px] text-gray-400">
                        {{ stats.categories }} kategori terdaftar
                    </p>
                </div>

                <div class="rounded-lg border border-gray-200 bg-white p-4">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-semibold text-gray-500">
                            Total Pelanggan
                        </p>
                        <span
                            class="rounded bg-gray-100 px-2 py-0.5 text-[10px] font-bold text-gray-600"
                        >
                            USERS
                        </span>
                    </div>
                    <p class="mt-2 text-2xl font-bold text-gray-900">
                        {{ stats.customers }}
                    </p>
                    <p class="mt-1 text-[11px] text-gray-400">
                        {{ stats.vouchers }} voucher tersedia
                    </p>
                </div>
            </section>

            <!-- Main 2-Column Section -->
            <section class="grid grid-cols-1 gap-6 md:grid-cols-3">
                <!-- Recent Orders (2/3) -->
                <div class="rounded-lg border border-gray-200 bg-white md:col-span-2">
                    <div
                        class="flex items-center justify-between border-b border-gray-200 px-5 py-3.5"
                    >
                        <h2 class="text-sm font-bold text-gray-900">
                            Pesanan Terbaru
                        </h2>
                        <span class="text-xs text-gray-400">
                            5 transaksi terakhir
                        </span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-xs">
                            <thead class="bg-gray-50 font-semibold text-gray-600">
                                <tr>
                                    <th class="px-5 py-3 text-left">Kode Pesanan</th>
                                    <th class="px-5 py-3 text-left">Pelanggan</th>
                                    <th class="px-5 py-3 text-left">Total</th>
                                    <th class="px-5 py-3 text-left">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 text-gray-700">
                                <tr v-if="recentOrders.length === 0">
                                    <td
                                        colspan="4"
                                        class="px-5 py-10 text-center text-gray-400"
                                    >
                                        Belum ada data pesanan.
                                    </td>
                                </tr>
                                <tr v-for="order in recentOrders" :key="order.id">
                                    <td class="px-5 py-3 font-semibold text-gray-900">
                                        {{ order.order_code }}
                                    </td>
                                    <td class="px-5 py-3">
                                        {{ order.customer_name || '-' }}
                                    </td>
                                    <td class="px-5 py-3 font-semibold text-gray-900">
                                        {{ formatRupiah(order.total) }}
                                    </td>
                                    <td class="px-5 py-3">
                                        <span
                                            class="inline-block rounded border px-2 py-0.5 text-[11px] font-semibold"
                                            :class="
                                                (
                                                    statusStyle[order.payment_status] ?? {
                                                        cls: 'border-gray-200 bg-gray-100 text-gray-600',
                                                    }
                                                ).cls
                                            "
                                        >
                                            {{
                                                (
                                                    statusStyle[order.payment_status] ?? {
                                                        label: order.payment_status,
                                                    }
                                                ).label
                                            }}
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Data Summary Panel (1/3) -->
                <div class="flex flex-col rounded-lg border border-gray-200 bg-white">
                    <div class="border-b border-gray-200 px-5 py-3.5">
                        <h2 class="text-sm font-bold text-gray-900">
                            Ringkasan Master Data
                        </h2>
                    </div>

                    <div class="divide-y divide-gray-100 px-5 text-xs">
                        <div class="flex items-center justify-between py-3">
                            <span class="text-gray-600">Categories</span>
                            <span class="font-bold text-gray-900">
                                {{ stats.categories }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between py-3">
                            <span class="text-gray-600">Product</span>
                            <span class="font-bold text-gray-900">
                                {{ stats.products }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between py-3">
                            <span class="text-gray-600">Voucher</span>
                            <span class="font-bold text-gray-900">
                                {{ stats.vouchers }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between py-3">
                            <span class="text-gray-600">Pelanggan</span>
                            <span class="font-bold text-gray-900">
                                {{ stats.customers }}
                            </span>
                        </div>
                    </div>

                    <div class="mt-auto border-t border-gray-100 p-4">
                        <Link
                            :href="route('partner.categories.index')"
                            class="block w-full rounded-md bg-[#0EA5E9] px-4 py-2 text-center text-xs font-semibold text-white"
                        >
                            Kelola Categories
                        </Link>
                    </div>
                </div>
            </section>
        </div>
    </PartnerLayout>
</template>
