<script setup>
import InputError from '@/Components/InputError.vue';
import PartnerLayout from '@/Layouts/PartnerLayout.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    markets: {
        type: Array,
        default: () => [],
    },
    locations: {
        type: Array,
        default: () => [],
    },
});

const showCreateModal = ref(false);
const selectedProvince = ref('');

const form = useForm({
    location_id: '',
    main_branch: false,
    email: '',
    phone: '',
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
    form.location_id = '';
});

const openModal = () => {
    form.reset();
    form.clearErrors();
    selectedProvince.value = '';
    showCreateModal.value = true;
};

const closeModal = () => {
    showCreateModal.value = false;
    form.reset();
    form.clearErrors();
    selectedProvince.value = '';
};

const submitCreate = () => {
    form.post(route('partner.location-market.store'), {
        onSuccess: () => closeModal(),
    });
};

const deleteMarket = (id) => {
    if (!confirm('Hapus lokasi toko ini?')) {
        return;
    }

    router.delete(route('partner.location-market.destroy', id));
};
</script>

<template>
    <PartnerLayout
        title="Location Market"
        subtitle="Kelola lokasi cabang toko dan cabang utama."
        active="location-market"
    >
        <Head title="Location Market" />

        <div class="rounded-lg border border-slate-200 bg-white">
            <div
                class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5"
            >
                <h2 class="text-sm font-bold text-slate-900">
                    Daftar Lokasi Toko
                </h2>
                <button
                    type="button"
                    @click="openModal"
                    class="rounded-md bg-[#0EA5E9] px-3.5 py-2 text-xs font-semibold text-white focus:outline-none"
                >
                    + Tambah Lokasi
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 font-semibold text-slate-600">
                        <tr>
                            <th class="w-14 px-5 py-3">No</th>
                            <th class="px-5 py-3">Kota / Provinsi</th>
                            <th class="px-5 py-3">Email</th>
                            <th class="px-5 py-3">Telepon</th>
                            <th class="px-5 py-3">Cabang Utama</th>
                            <th class="w-40 px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        <tr v-if="markets.length === 0">
                            <td
                                colspan="6"
                                class="px-5 py-8 text-center text-slate-500"
                            >
                                Belum ada data lokasi toko.
                            </td>
                        </tr>
                        <tr v-for="(market, index) in markets" :key="market.id">
                            <td class="px-5 py-3 text-slate-500">
                                {{ index + 1 }}
                            </td>
                            <td class="px-5 py-3 font-medium text-slate-900">
                                {{ market.location?.city }},
                                {{ market.location?.province }}
                            </td>
                            <td class="px-5 py-3">{{ market.email }}</td>
                            <td class="px-5 py-3">{{ market.phone }}</td>
                            <td class="px-5 py-3">
                                <span
                                    class="inline-block rounded border px-2 py-0.5 text-[11px] font-semibold"
                                    :class="
                                        market.main_branch
                                            ? 'border-sky-200 bg-sky-50 text-[#0284C7]'
                                            : 'border-slate-200 bg-slate-100 text-slate-600'
                                    "
                                >
                                    {{ market.main_branch ? 'Main Branch' : 'Cabang' }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <Link
                                        :href="
                                            route(
                                                'partner.location-market.edit',
                                                market.id,
                                            )
                                        "
                                        class="rounded border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700"
                                    >
                                        Edit
                                    </Link>
                                    <button
                                        type="button"
                                        @click="deleteMarket(market.id)"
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
        </div>

        <!-- Modal Tambah Lokasi Toko -->
        <div
            v-if="showCreateModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 px-4"
        >
            <div class="w-full max-w-md rounded-lg border border-slate-200 bg-white">
                <div
                    class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5"
                >
                    <h3 class="text-sm font-bold text-slate-900">
                        Tambah Lokasi Toko
                    </h3>
                    <button
                        type="button"
                        @click="closeModal"
                        class="text-xs font-semibold text-slate-500 focus:outline-none"
                    >
                        Tutup
                    </button>
                </div>

                <form @submit.prevent="submitCreate" class="space-y-4 p-5">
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

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button
                            type="button"
                            @click="closeModal"
                            class="rounded-md border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="rounded-md bg-[#0EA5E9] px-4 py-2 text-xs font-semibold text-white focus:outline-none disabled:opacity-60"
                        >
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </PartnerLayout>
</template>
