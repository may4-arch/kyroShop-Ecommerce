<script setup>
import InputError from '@/Components/InputError.vue';
import PartnerLayout from '@/Layouts/PartnerLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({
    code: '',
    type: 'percent',
    type_voucher: 'general',
    value: '',
    min_order: '0',
    quota: '0',
    start_date: '',
    end_date: '',
});

const submit = () => {
    form.post(route('partner.vouchers.store'));
};
</script>

<template>
    <PartnerLayout
        title="Tambah Voucher"
        subtitle="Buat kode voucher diskon baru."
        active="voucher"
    >
        <Head title="Tambah Voucher" />

        <div class="max-w-2xl rounded-lg border border-slate-200 bg-white">
            <div
                class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5"
            >
                <h2 class="text-sm font-bold text-slate-900">
                    Form Tambah Voucher
                </h2>
                <Link
                    :href="route('partner.vouchers.index')"
                    class="text-xs font-semibold text-[#0284C7]"
                >
                    Kembali
                </Link>
            </div>

            <form @submit.prevent="submit" class="space-y-4 p-5">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label
                            for="code"
                            class="block text-xs font-semibold text-slate-700"
                        >
                            Kode Voucher
                        </label>
                        <input
                            id="code"
                            v-model="form.code"
                            type="text"
                            required
                            maxlength="50"
                            placeholder="Contoh: HEMAT10"
                            class="mt-1.5 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm uppercase text-slate-900 placeholder-slate-400 focus:border-[#0EA5E9] focus:outline-none focus:ring-1 focus:ring-[#0EA5E9]"
                        />
                        <InputError class="mt-1.5" :message="form.errors.code" />
                    </div>

                    <div>
                        <label
                            for="type"
                            class="block text-xs font-semibold text-slate-700"
                        >
                            Tipe Diskon
                        </label>
                        <select
                            id="type"
                            v-model="form.type"
                            required
                            class="mt-1.5 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-[#0EA5E9] focus:outline-none focus:ring-1 focus:ring-[#0EA5E9]"
                        >
                            <option value="percent">Percent (%)</option>
                            <option value="fixed">Fixed (Rp)</option>
                        </select>
                        <InputError class="mt-1.5" :message="form.errors.type" />
                    </div>

                    <div>
                        <label
                            for="value"
                            class="block text-xs font-semibold text-slate-700"
                        >
                            {{
                                form.type === 'percent'
                                    ? 'Nilai Diskon (%)'
                                    : 'Nilai Diskon (Rp)'
                            }}
                        </label>
                        <input
                            id="value"
                            v-model="form.value"
                            type="number"
                            min="0"
                            :max="form.type === 'percent' ? 100 : undefined"
                            step="0.01"
                            required
                            placeholder="0"
                            class="mt-1.5 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder-slate-400 focus:border-[#0EA5E9] focus:outline-none focus:ring-1 focus:ring-[#0EA5E9]"
                        />
                        <InputError class="mt-1.5" :message="form.errors.value" />
                    </div>

                    <div>
                        <label
                            for="min_order"
                            class="block text-xs font-semibold text-slate-700"
                        >
                            Minimal Order (Rp)
                        </label>
                        <input
                            id="min_order"
                            v-model="form.min_order"
                            type="number"
                            min="0"
                            step="0.01"
                            required
                            placeholder="0"
                            class="mt-1.5 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder-slate-400 focus:border-[#0EA5E9] focus:outline-none focus:ring-1 focus:ring-[#0EA5E9]"
                        />
                        <InputError
                            class="mt-1.5"
                            :message="form.errors.min_order"
                        />
                    </div>

                    <div>
                        <label
                            for="quota"
                            class="block text-xs font-semibold text-slate-700"
                        >
                            Kuota
                        </label>
                        <input
                            id="quota"
                            v-model="form.quota"
                            type="number"
                            min="0"
                            step="1"
                            required
                            placeholder="0"
                            class="mt-1.5 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder-slate-400 focus:border-[#0EA5E9] focus:outline-none focus:ring-1 focus:ring-[#0EA5E9]"
                        />
                        <InputError class="mt-1.5" :message="form.errors.quota" />
                    </div>

                    <div>
                        <label
                            for="type_voucher"
                            class="block text-xs font-semibold text-slate-700"
                        >
                            Peruntukan Voucher
                        </label>
                        <select
                            id="type_voucher"
                            v-model="form.type_voucher"
                            required
                            class="mt-1.5 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-[#0EA5E9] focus:outline-none focus:ring-1 focus:ring-[#0EA5E9]"
                        >
                            <option value="general">General (Semua Pesanan)</option>
                            <option value="products">Products (Produk Tertentu)</option>
                        </select>
                        <InputError
                            class="mt-1.5"
                            :message="form.errors.type_voucher"
                        />
                    </div>

                    <div>
                        <label
                            for="start_date"
                            class="block text-xs font-semibold text-slate-700"
                        >
                            Tanggal Mulai
                        </label>
                        <input
                            id="start_date"
                            v-model="form.start_date"
                            type="date"
                            required
                            class="mt-1.5 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-[#0EA5E9] focus:outline-none focus:ring-1 focus:ring-[#0EA5E9]"
                        />
                        <InputError
                            class="mt-1.5"
                            :message="form.errors.start_date"
                        />
                    </div>

                    <div>
                        <label
                            for="end_date"
                            class="block text-xs font-semibold text-slate-700"
                        >
                            Tanggal Selesai
                        </label>
                        <input
                            id="end_date"
                            v-model="form.end_date"
                            type="date"
                            required
                            class="mt-1.5 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-[#0EA5E9] focus:outline-none focus:ring-1 focus:ring-[#0EA5E9]"
                        />
                        <InputError
                            class="mt-1.5"
                            :message="form.errors.end_date"
                        />
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-4">
                    <Link
                        :href="route('partner.vouchers.index')"
                        class="rounded-md border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700"
                    >
                        Batal
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="rounded-md bg-[#0EA5E9] px-4 py-2 text-xs font-semibold text-white focus:outline-none disabled:opacity-60"
                    >
                        Simpan Voucher
                    </button>
                </div>
            </form>
        </div>
    </PartnerLayout>
</template>
