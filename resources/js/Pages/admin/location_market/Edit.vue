<script setup>
import InputError from '@/Components/InputError.vue';
import PartnerLayout from '@/Layouts/PartnerLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    market: {
        type: Object,
        required: true,
    },
    locations: {
        type: Array,
        default: () => [],
    },
});

const selectedProvince = ref(props.market.location?.province ?? '');

const form = useForm({
    location_id: props.market.location_id,
    main_branch: Boolean(props.market.main_branch),
    email: props.market.email,
    phone: props.market.phone,
});

const provinces = computed(() => [
    ...new Set(props.locations.map((loc) => loc.province)),
]);

const filteredCities = computed(() =>
    selectedProvince.value
        ? props.locations.filter((loc) => loc.province === selectedProvince.value)
        : [],
);

watch(selectedProvince, () => {
    if (
        !filteredCities.value.some(
            (loc) => String(loc.id) === String(form.location_id),
        )
    ) {
        form.location_id = '';
    }
});

const submit = () => {
    form.put(route('partner.location-market.update', props.market.id));
};
</script>

<template>
    <PartnerLayout
        title="Edit Location Market"
        subtitle="Perbarui lokasi cabang toko."
        active="location-market"
    >
        <Head title="Edit Location Market" />

        <div class="max-w-lg rounded-lg border border-slate-200 bg-white">
            <div
                class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5"
            >
                <h2 class="text-sm font-bold text-slate-900">
                    Form Edit Lokasi Toko
                </h2>
                <Link
                    :href="route('partner.location-market.index')"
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
                    <select
                        id="province"
                        v-model="selectedProvince"
                        required
                        class="mt-1.5 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-[#0EA5E9] focus:outline-none focus:ring-1 focus:ring-[#0EA5E9]"
                    >
                        <option value="" disabled>Pilih Provinsi</option>
                        <option
                            v-for="prov in provinces"
                            :key="prov"
                            :value="prov"
                        >
                            {{ prov }}
                        </option>
                    </select>
                </div>

                <div>
                    <label
                        for="location_id"
                        class="block text-xs font-semibold text-slate-700"
                    >
                        Kota / Kabupaten
                    </label>
                    <select
                        id="location_id"
                        v-model="form.location_id"
                        :disabled="!selectedProvince"
                        required
                        class="mt-1.5 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-[#0EA5E9] focus:outline-none focus:ring-1 focus:ring-[#0EA5E9]"
                    >
                        <option value="" disabled>Pilih Kota</option>
                        <option
                            v-for="loc in filteredCities"
                            :key="loc.id"
                            :value="loc.id"
                        >
                            {{ loc.city }}
                        </option>
                    </select>
                    <InputError class="mt-1.5" :message="form.errors.location_id" />
                </div>

                <div>
                    <label
                        for="email"
                        class="block text-xs font-semibold text-slate-700"
                    >
                        Email
                    </label>
                    <input
                        id="email"
                        v-model="form.email"
                        type="email"
                        required
                        maxlength="255"
                        class="mt-1.5 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-[#0EA5E9] focus:outline-none focus:ring-1 focus:ring-[#0EA5E9]"
                    />
                    <InputError class="mt-1.5" :message="form.errors.email" />
                </div>

                <div>
                    <label
                        for="phone"
                        class="block text-xs font-semibold text-slate-700"
                    >
                        Telepon
                    </label>
                    <input
                        id="phone"
                        v-model="form.phone"
                        type="text"
                        required
                        maxlength="255"
                        class="mt-1.5 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-[#0EA5E9] focus:outline-none focus:ring-1 focus:ring-[#0EA5E9]"
                    />
                    <InputError class="mt-1.5" :message="form.errors.phone" />
                </div>

                <label class="inline-flex cursor-pointer items-center gap-2 text-xs text-slate-700">
                    <input
                        v-model="form.main_branch"
                        type="checkbox"
                        class="rounded border-slate-300 text-[#0EA5E9] focus:ring-[#0EA5E9]"
                    />
                    <span>Jadikan Cabang Utama (main_branch = 1)</span>
                </label>

                <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-4">
                    <Link
                        :href="route('partner.location-market.index')"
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
