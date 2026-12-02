<script setup>
import InputError from '@/Components/InputError.vue';
import PartnerLayout from '@/Layouts/PartnerLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    shipping: {
        type: Object,
        required: true,
    },
});

const form = useForm({
    name: props.shipping.name,
});

const submit = () => {
    form.put(route('partner.shipping.update', props.shipping.id));
};
</script>

<template>
    <PartnerLayout
        title="Edit Shipping"
        subtitle="Perbarui metode pengiriman."
        active="shipping"
    >
        <Head title="Edit Shipping" />

        <div class="max-w-lg rounded-lg border border-slate-200 bg-white">
            <div
                class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5"
            >
                <h2 class="text-sm font-bold text-slate-900">
                    Form Edit Shipping
                </h2>
                <Link
                    :href="route('partner.shipping.index')"
                    class="text-xs font-semibold text-[#0284C7]"
                >
                    Kembali
                </Link>
            </div>

            <form @submit.prevent="submit" class="space-y-4 p-5">
                <div>
                    <label
                        for="name"
                        class="block text-xs font-semibold text-slate-700"
                    >
                        Nama Metode
                    </label>
                    <input
                        id="name"
                        v-model="form.name"
                        type="text"
                        required
                        maxlength="100"
                        class="mt-1.5 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-[#0EA5E9] focus:outline-none focus:ring-1 focus:ring-[#0EA5E9]"
                    />
                    <InputError class="mt-1.5" :message="form.errors.name" />
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <Link
                        :href="route('partner.shipping.index')"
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
