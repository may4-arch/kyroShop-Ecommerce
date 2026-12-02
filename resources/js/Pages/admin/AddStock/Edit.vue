<script setup>
import InputError from '@/Components/InputError.vue';
import PartnerLayout from '@/Layouts/PartnerLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    product: {
        type: Object,
        required: true,
    },
});

const form = useForm({
    stock: props.product.stock,
});

const submit = () => {
    form.put(route('partner.add-stock.update', props.product.id));
};
</script>

<template>
    <PartnerLayout
        title="Edit Stok"
        subtitle="Sesuaikan jumlah stok produk secara langsung."
        active="add-stock"
    >
        <Head title="Edit Stok" />

        <div class="max-w-lg rounded-lg border border-slate-200 bg-white">
            <div
                class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5"
            >
                <h2 class="text-sm font-bold text-slate-900">
                    Form Edit Stok
                </h2>
                <Link
                    :href="route('partner.add-stock.index')"
                    class="text-xs font-semibold text-[#0284C7]"
                >
                    Kembali
                </Link>
            </div>

            <form @submit.prevent="submit" class="space-y-4 p-5">
                <div class="rounded-md border border-slate-200 bg-slate-50 p-3.5 text-xs">
                    <p class="font-bold text-slate-900">{{ product.name }}</p>
                    <p class="mt-0.5 text-slate-500">
                        Kategori: {{ product.category_name }}
                    </p>
                </div>

                <div>
                    <label
                        for="stock"
                        class="block text-xs font-semibold text-slate-700"
                    >
                        Jumlah Stok
                    </label>
                    <input
                        id="stock"
                        v-model="form.stock"
                        type="number"
                        min="0"
                        step="1"
                        required
                        class="mt-1.5 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-[#0EA5E9] focus:outline-none focus:ring-1 focus:ring-[#0EA5E9]"
                    />
                    <InputError class="mt-1.5" :message="form.errors.stock" />
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-4">
                    <Link
                        :href="route('partner.add-stock.index')"
                        class="rounded-md border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700"
                    >
                        Batal
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="rounded-md bg-[#0EA5E9] px-4 py-2 text-xs font-semibold text-white focus:outline-none disabled:opacity-60"
                    >
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </PartnerLayout>
</template>
