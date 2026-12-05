<script setup>
import PartnerLayout from '@/Layouts/PartnerLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    vouchers: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({ search: '', type: '' }),
    },
});

const search = ref(props.filters.search ?? '');
const type = ref(props.filters.type ?? '');

const applyFilters = () => {
    router.get(
        route('partner.vouchers.index'),
        {
            search: search.value || undefined,
            type: type.value || undefined,
        },
        { preserveState: true, replace: true },
    );
};

const resetFilters = () => {
    search.value = '';
    type.value = '';
    router.get(route('partner.vouchers.index'));
};

const deleteVoucher = (id) => {
    if (!confirm('Hapus voucher ini?')) {
        return;
    }

    router.delete(route('partner.vouchers.destroy', id));
};

const formatDate = (value) => {
    if (!value) {
        return '-';
    }

    return String(value).slice(0, 10);
};
</script>

<template>
    <PartnerLayout
        title="Vouchers"
        subtitle="Kelola kode promo dan diskon belanja."
        active="voucher"
    >
        <Head title="Vouchers" />

        <div class="rounded-lg border border-slate-200 bg-white">
            <!-- Header & Filter Bar -->
            <div
                class="flex flex-col gap-3 border-b border-slate-200 px-5 py-3.5 sm:flex-row sm:items-center sm:justify-between"
            >
                <form
                    @submit.prevent="applyFilters"
                    class="flex flex-wrap items-center gap-2"
                >
                    <input
                        v-model="search"
                        type="search"
                        placeholder="Cari kode voucher..."
                        class="w-52 rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900 placeholder-slate-400 focus:border-[#0EA5E9] focus:outline-none focus:ring-1 focus:ring-[#0EA5E9]"
                    />

                    <select
                        v-model="type"
                        @change="applyFilters"
                        class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-700 focus:border-[#0EA5E9] focus:outline-none focus:ring-1 focus:ring-[#0EA5E9]"
                    >
                        <option value="">Semua Tipe</option>
                        <option value="percent">Percent (%)</option>
                        <option value="fixed">Fixed (Rp)</option>
                    </select>

                    <button
                        type="submit"
                        class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 focus:outline-none"
                    >
                        Cari
                    </button>

                    <button
                        v-if="filters.search || filters.type"
                        type="button"
                        @click="resetFilters"
                        class="rounded-md px-2.5 py-1.5 text-xs font-semibold text-slate-500 focus:outline-none"
                    >
                        Reset
                    </button>
                </form>

                <Link
                    :href="route('partner.vouchers.create')"
                    class="inline-block shrink-0 rounded-md bg-[#0EA5E9] px-3.5 py-2 text-center text-xs font-semibold text-white"
                >
                    + Tambah Voucher
                </Link>
            </div>

            <!-- Table -->
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 font-semibold text-slate-600">
                        <tr>
                            <th class="w-14 px-5 py-3">No</th>
                            <th class="px-5 py-3">Kode</th>
                            <th class="px-5 py-3">Kategori</th>
                            <th class="px-5 py-3">Tipe</th>
                            <th class="px-5 py-3">Nilai</th>
                            <th class="px-5 py-3">Min. Order</th>
                            <th class="w-20 px-5 py-3">Kuota</th>
                            <th class="px-5 py-3">Periode</th>
                            <th class="w-36 px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        <tr v-if="vouchers.data.length === 0">
                            <td
                                colspan="9"
                                class="px-5 py-8 text-center text-slate-500"
                            >
                                Belum ada data voucher.
                            </td>
                        </tr>
                        <tr
                            v-for="(voucher, index) in vouchers.data"
                            :key="voucher.id"
                        >
                            <td class="px-5 py-3 text-slate-500">
                                {{ (vouchers.from ?? 1) + index }}
                            </td>
                            <td class="px-5 py-3 font-bold text-slate-900">
                                {{ voucher.code }}
                            </td>
                            <td class="px-5 py-3">
                                <span
                                    class="inline-block rounded border px-2 py-0.5 text-[11px] font-semibold"
                                    :class="
                                        voucher.type_voucher === 'products'
                                            ? 'border-amber-200 bg-amber-50 text-amber-700'
                                            : 'border-slate-200 bg-slate-100 text-slate-700'
                                    "
                                >
                                    {{
                                        voucher.type_voucher === 'products'
                                            ? 'Products'
                                            : 'General'
                                    }}
                                </span>
                            </td>
                            <td class="px-5 py-3">
                                <span
                                    class="inline-block rounded border px-2 py-0.5 text-[11px] font-semibold"
                                    :class="
                                        voucher.type === 'percent'
                                            ? 'border-sky-200 bg-sky-50 text-[#0284C7]'
                                            : 'border-slate-200 bg-slate-100 text-slate-700'
                                    "
                                >
                                    {{ voucher.type === 'percent' ? 'Percent' : 'Fixed' }}
                                </span>
                            </td>
                            <td class="px-5 py-3 font-semibold text-slate-900">
                                {{
                                    voucher.type === 'percent'
                                        ? `${Number(voucher.value)}%`
                                        : $formatIdr(voucher.value)
                                }}
                            </td>
                            <td class="px-5 py-3 text-slate-700">
                                {{ $formatIdr(voucher.min_order) }}
                            </td>
                            <td class="px-5 py-3 font-semibold text-slate-900">
                                {{ voucher.quota }}
                            </td>
                            <td class="px-5 py-3 text-slate-600">
                                {{ formatDate(voucher.start_date) }} s/d
                                {{ formatDate(voucher.end_date) }}
                            </td>
                            <td class="px-5 py-3 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <Link
                                        :href="route('partner.vouchers.edit', voucher.id)"
                                        class="rounded border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700"
                                    >
                                        Edit
                                    </Link>
                                    <button
                                        type="button"
                                        @click="deleteVoucher(voucher.id)"
                                        class="rounded border border-rose-200 bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700 focus:outline-none"
                                    >
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div
                v-if="vouchers.links && vouchers.links.length > 3"
                class="flex items-center justify-between border-t border-slate-200 px-5 py-3 text-xs text-slate-600"
            >
                <span>
                    Menampilkan {{ vouchers.from }} - {{ vouchers.to }} dari
                    {{ vouchers.total }} voucher
                </span>

                <div class="flex items-center gap-1">
                    <template v-for="(link, i) in vouchers.links" :key="i">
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
