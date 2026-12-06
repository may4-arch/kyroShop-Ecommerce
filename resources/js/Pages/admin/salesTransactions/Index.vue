<script setup>
import PartnerLayout from '@/Layouts/PartnerLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    orders: { type: Object, required: true },
    filters: {
        type: Object,
        default: () => ({ search: '', status: '' }),
    },
    statuses: { type: Array, default: () => [] },
});

const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status ?? '');

const applyFilters = () => {
    router.get(
        route('partner.sales-transactions.index'),
        { search: search.value || undefined, status: status.value || undefined },
        { preserveState: true, replace: true },
    );
};

const resetFilters = () => {
    search.value = '';
    status.value = '';
    router.get(route('partner.sales-transactions.index'));
};

const changeStatus = (order, value) => {
    router.put(
        route('partner.sales-transactions.update', order.id),
        { status: value },
        { preserveScroll: true },
    );
};

const formatDate = (value) => (value ? String(value).slice(0, 10) : '-');
</script>

<template>
    <PartnerLayout
        title="Sales Transactions"
        subtitle="Daftar transaksi masuk dari customer."
        active="sales-transactions"
    >
        <Head title="Sales Transactions" />

        <div class="rounded-lg border border-slate-200 bg-white">
            <div class="border-b border-slate-200 px-5 py-3.5">
                <form
                    @submit.prevent="applyFilters"
                    class="flex flex-wrap items-center gap-2"
                >
                    <input
                        v-model="search"
                        type="search"
                        placeholder="Cari kode / nama customer..."
                        class="w-56 rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900 placeholder-slate-400 focus:border-[#0EA5E9] focus:outline-none focus:ring-1 focus:ring-[#0EA5E9]"
                    />
                    <select
                        v-model="status"
                        @change="applyFilters"
                        class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-700 focus:border-[#0EA5E9] focus:outline-none focus:ring-1 focus:ring-[#0EA5E9]"
                    >
                        <option value="">Semua Status</option>
                        <option v-for="s in statuses" :key="s" :value="s">
                            {{ s }}
                        </option>
                    </select>
                    <button
                        type="submit"
                        class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 focus:outline-none"
                    >
                        Cari
                    </button>
                    <button
                        v-if="filters.search || filters.status"
                        type="button"
                        @click="resetFilters"
                        class="rounded-md px-2.5 py-1.5 text-xs font-semibold text-slate-500 focus:outline-none"
                    >
                        Reset
                    </button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table
                    class="min-w-full divide-y divide-slate-200 text-left text-xs"
                >
                    <thead class="bg-slate-50 font-semibold text-slate-600">
                        <tr>
                            <th class="w-14 px-5 py-3">No</th>
                            <th class="px-5 py-3">Kode</th>
                            <th class="px-5 py-3">Customer</th>
                            <th class="px-5 py-3">Tanggal</th>
                            <th class="px-5 py-3">Total</th>
                            <th class="px-5 py-3">Pembayaran</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="w-24 px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        <tr v-if="orders.data.length === 0">
                            <td
                                colspan="8"
                                class="px-5 py-8 text-center text-slate-500"
                            >
                                Belum ada transaksi.
                            </td>
                        </tr>
                        <tr v-for="(order, index) in orders.data" :key="order.id">
                            <td class="px-5 py-3 text-slate-500">
                                {{ (orders.from ?? 1) + index }}
                            </td>
                            <td class="px-5 py-3 font-bold text-slate-900">
                                {{ order.order_code }}
                            </td>
                            <td class="px-5 py-3">
                                {{ order.user?.name ?? '-' }}
                            </td>
                            <td class="px-5 py-3 text-slate-600">
                                {{ formatDate(order.created_at) }}
                            </td>
                            <td class="px-5 py-3 font-semibold text-slate-900">
                                {{ $formatIdr(order.total) }}
                            </td>
                            <td class="px-5 py-3">{{ order.payment_status }}</td>
                            <td class="px-5 py-3">
                                <select
                                    :value="order.status"
                                    @change="changeStatus(order, $event.target.value)"
                                    class="rounded-md border border-slate-300 bg-white px-2 py-1 text-xs text-slate-700 focus:border-[#0EA5E9] focus:outline-none focus:ring-1 focus:ring-[#0EA5E9]"
                                >
                                    <option v-for="s in statuses" :key="s" :value="s">
                                        {{ s }}
                                    </option>
                                </select>
                            </td>
                            <td class="px-5 py-3 text-right">
                                <Link
                                    :href="route('partner.sales-transactions.show', order.id)"
                                    class="rounded border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700"
                                >
                                    View
                                </Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                v-if="orders.links && orders.links.length > 3"
                class="flex items-center justify-between border-t border-slate-200 px-5 py-3 text-xs text-slate-600"
            >
                <span>
                    Menampilkan {{ orders.from }} - {{ orders.to }} dari
                    {{ orders.total }} transaksi
                </span>
                <div class="flex items-center gap-1">
                    <template v-for="(link, i) in orders.links" :key="i">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            class="rounded border px-2.5 py-1"
                            :class="
                                link.active
                                    ? 'border-[#0EA5E9] bg-[#0EA5E9] font-semibold text-white'
                                    : 'border-slate-300 bg-white text-slate-700'
                            "
                            v-html="link.label"
                        />
                        <span
                            v-else
                            class="rounded border border-slate-200 bg-slate-50 px-2.5 py-1 text-slate-400"
                            v-html="link.label"
                        />
                    </template>
                </div>
            </div>
        </div>
    </PartnerLayout>
</template>
