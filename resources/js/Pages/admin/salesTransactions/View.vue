<script setup>
import PartnerLayout from '@/Layouts/PartnerLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';

const props = defineProps({
    order: { type: Object, required: true },
    statuses: { type: Array, default: () => [] },
});

const changeStatus = (value) => {
    router.put(
        route('partner.sales-transactions.update', props.order.id),
        { status: value },
        { preserveScroll: true },
    );
};

const payment = props.order.payments?.[0] ?? null;
</script>

<template>
    <PartnerLayout
        title="Detail Transaksi"
        :subtitle="order.order_code"
        active="sales-transactions"
    >
        <Head :title="`Transaksi ${order.order_code}`" />

        <div class="space-y-4">
            <div class="rounded-lg border border-slate-200 bg-white">
                <div
                    class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5"
                >
                    <h2 class="text-sm font-bold text-slate-900">
                        {{ order.order_code }}
                    </h2>
                    <div class="flex items-center gap-3">
                        <Link
                            v-if="order.payment_status === 'paid'"
                            :href="route('partner.sales-transactions.invoice', order.id)"
                            class="rounded border border-[#0EA5E9] bg-white px-3 py-1 text-xs font-semibold text-[#0284C7]"
                        >
                            Lihat Invoice
                        </Link>
                        <Link
                            :href="route('partner.sales-transactions.index')"
                            class="text-xs font-semibold text-[#0284C7]"
                        >
                            Kembali
                        </Link>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 p-5 text-xs sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <p class="font-bold text-slate-900">Customer</p>
                        <p>{{ order.user?.name }} ({{ order.user?.email }})</p>
                        <p>{{ order.user?.phone }}</p>
                    </div>
                    <div class="space-y-1.5">
                        <p class="font-bold text-slate-900">Alamat Pengiriman</p>
                        <p>
                            {{ order.address?.recipient_name }} -
                            {{ order.address?.phone }}
                        </p>
                        <p>
                            {{ order.address?.address }},
                            {{ order.address?.location?.city }},
                            {{ order.address?.location?.province }}
                            {{ order.address?.postal_code }}
                        </p>
                        <p>Pengiriman: {{ order.shipping_method?.name ?? '-' }}</p>
                    </div>
                    <div class="space-y-1.5">
                        <p class="font-bold text-slate-900">Pembayaran</p>
                        <p>Status bayar: {{ order.payment_status }}</p>
                        <p>Metode: {{ payment?.payment_type ?? '-' }}</p>
                        <p>ID Transaksi: {{ payment?.transaction_id ?? '-' }}</p>
                    </div>
                    <div class="space-y-1.5">
                        <p class="font-bold text-slate-900">Status Pesanan</p>
                        <select
                            :value="order.status"
                            @change="changeStatus($event.target.value)"
                            class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-700 focus:border-[#0EA5E9] focus:outline-none focus:ring-1 focus:ring-[#0EA5E9]"
                        >
                            <option v-for="s in statuses" :key="s" :value="s">
                                {{ s }}
                            </option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="rounded-lg border border-slate-200 bg-white">
                <div class="border-b border-slate-200 px-5 py-3.5">
                    <h2 class="text-sm font-bold text-slate-900">Item Pesanan</h2>
                </div>
                <div class="overflow-x-auto">
                    <table
                        class="min-w-full divide-y divide-slate-200 text-left text-xs"
                    >
                        <thead class="bg-slate-50 font-semibold text-slate-600">
                            <tr>
                                <th class="px-5 py-3">Produk</th>
                                <th class="px-5 py-3">Harga</th>
                                <th class="px-5 py-3">Qty</th>
                                <th class="px-5 py-3 text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            <tr v-for="item in order.items" :key="item.id">
                                <td class="px-5 py-3 font-semibold text-slate-900">
                                    {{ item.product?.name }}
                                </td>
                                <td class="px-5 py-3">{{ $formatIdr(item.price) }}</td>
                                <td class="px-5 py-3">{{ item.quantity }}</td>
                                <td class="px-5 py-3 text-right">
                                    {{ $formatIdr(item.price * item.quantity) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="space-y-1.5 border-t border-slate-200 px-5 py-4 text-xs">
                    <div class="flex justify-between">
                        <span>Subtotal</span>
                        <span>{{ $formatIdr(order.subtotal) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Diskon{{ order.voucher ? ` (${order.voucher.code})` : '' }}</span>
                        <span>-{{ $formatIdr(order.discount) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Asuransi / Ongkir</span>
                        <span>{{ $formatIdr(order.shipping_cost) }}</span>
                    </div>
                    <div class="flex justify-between text-sm font-bold text-slate-900">
                        <span>Total</span>
                        <span>{{ $formatIdr(order.total) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </PartnerLayout>
</template>
