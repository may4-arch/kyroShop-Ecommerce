<script setup>
import InputError from '@/Components/InputError.vue';
import PartnerLayout from '@/Layouts/PartnerLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({
    province: '',
    city: '',
});

const submit = () => {
    form.post(route('partner.locations.store'));
};
</script>

<template>
    <PartnerLayout
        title="Tambah Lokasi"
        subtitle="Tambahkan provinsi dan kota tujuan baru."
        active="location"
    >
        <Head title="Tambah Lokasi" />

        <div class="max-w-lg rounded-lg border border-slate-200 bg-white">
            <div
                class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5"
            >
                <h2 class="text-sm font-bold text-slate-900">
                    Form Tambah Lokasi
                </h2>
                <Link
                    :href="route('partner.locations.index')"
                    class="text-xs font-semibold text-[#0284C7]"
                >
                    Kembali
                </Link>
            </div>

            <form @submit.prevent="submit" class="space-y-4 p-5">
                <div>
                    <label
                        for="province"
                        class="block text-xs font-semibold text-slate-700"
                    >
                        Provinsi
                    </label>
                    <input
                        id="province"
                        v-model="form.province"
                        type="text"
                        required
                        maxlength="100"
                        placeholder="Contoh: Jawa Barat"
                        class="mt-1.5 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder-slate-400 focus:border-[#0EA5E9] focus:outline-none focus:ring-1 focus:ring-[#0EA5E9]"
                    />
                    <InputError class="mt-1.5" :message="form.errors.province" />
                </div>

                <div>
                    <label
                        for="city"
                        class="block text-xs font-semibold text-slate-700"
                    >
                        Kota / Kabupaten
                    </label>
                    <input
                        id="city"
                        v-model="form.city"
                        type="text"
                        required
                        maxlength="100"
                        placeholder="Contoh: Kota Bogor"
                        class="mt-1.5 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder-slate-400 focus:border-[#0EA5E9] focus:outline-none focus:ring-1 focus:ring-[#0EA5E9]"
                    />
                    <InputError class="mt-1.5" :message="form.errors.city" />
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-4">
                    <Link
                        :href="route('partner.locations.index')"
                        class="rounded-md border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700"
                    >
                        Batal
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="rounded-md bg-[#0EA5E9] px-4 py-2 text-xs font-semibold text-white focus:outline-none disabled:opacity-60"
                    >
                        Simpan Lokasi
                    </button>
                </div>
            </form>
        </div>
    </PartnerLayout>
</template>
