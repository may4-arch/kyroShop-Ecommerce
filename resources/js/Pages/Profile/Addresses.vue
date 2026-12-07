<script setup>
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import InputError from '@/Components/InputError.vue';
import MapPicker from '@/Components/MapPicker.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    addresses: {
        type: Array,
        default: () => [],
    },
    locations: {
        type: Array,
        default: () => [],
    },
});

const showModal = ref(false);
const editingAddress = ref(null);
const selectedProvince = ref('');

const form = useForm({
    location_id: '',
    recipient_name: '',
    phone: '',
    address: '',
    postal_code: '',
    latitude: null,
    longitude: null,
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

const openCreate = () => {
    editingAddress.value = null;
    form.reset();
    form.clearErrors();
    selectedProvince.value = '';
    showModal.value = true;
};

const openEdit = (addr) => {
    editingAddress.value = addr;
    form.clearErrors();
    selectedProvince.value = addr.location?.province ?? '';
    form.location_id = addr.location_id;
    form.recipient_name = addr.recipient_name;
    form.phone = addr.phone;
    form.address = addr.address;
    form.postal_code = addr.postal_code ?? '';
    form.latitude = addr.latitude !== null ? Number(addr.latitude) : null;
    form.longitude = addr.longitude !== null ? Number(addr.longitude) : null;
    showModal.value = true;
};

const onMapSelect = (picked) => {
    form.latitude = picked.latitude;
    form.longitude = picked.longitude;
    if (picked.address) {
        form.address = picked.address;
    }
    if (picked.postalCode) {
        form.postal_code = picked.postalCode;
    }
    if (picked.matchedLocation) {
        selectedProvince.value = picked.matchedLocation.province;
        form.location_id = picked.matchedLocation.id;
    }
};

const submit = () => {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            showModal.value = false;
            editingAddress.value = null;
            form.reset();
        },
    };

    if (editingAddress.value) {
        form.put(route('addresses.update', editingAddress.value.id), options);
    } else {
        form.post(route('addresses.store'), options);
    }
};

const deleteAddress = (id) => {
    if (!confirm('Hapus lokasi ini?')) {
        return;
    }

    router.delete(route('addresses.destroy', id), { preserveScroll: true });
};
</script>

<template>
    <div class="min-h-screen bg-gray-50 text-gray-800">
        <Head title="Lokasi Terdaftar" />

        <!-- Header Customer -->
        <header class="sticky top-0 z-20 border-b border-gray-200 bg-white">
            <div
                class="mx-auto flex max-w-5xl items-center justify-between gap-3 px-4 py-2 sm:px-6"
            >
                <Link :href="route('beranda')" class="shrink-0">
                    <img
                        src="/images/LOGO_KYROPEDIA_nobg.png"
                        alt="kyroPedia"
                        class="h-14 w-auto object-contain sm:h-16"
                    />
                </Link>

                <div class="flex items-center gap-2">
                    <Link
                        :href="route('cart.index')"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-semibold text-gray-700 hover:border-[#005CE6] hover:text-[#005CE6] sm:text-sm"
                    >
                        <span>Keranjang</span>
                        <span
                            v-if="$page.props.cartCount > 0"
                            class="rounded-full bg-[#005CE6] px-1.5 py-0.5 text-[10px] font-bold leading-none text-white"
                        >
                            {{ $page.props.cartCount }}
                        </span>
                    </Link>

                    <Link
                        :href="route('orders.index')"
                        class="inline-flex items-center rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-semibold text-gray-700 hover:border-[#005CE6] hover:text-[#005CE6] sm:text-sm"
                    >
                        Pesanan
                    </Link>

                    <Dropdown align="right" width="48">
                        <template #trigger>
                            <button
                                type="button"
                                class="inline-flex items-center gap-2 rounded-lg bg-[#005CE6] px-3.5 py-2 text-xs font-bold text-white hover:bg-[#004CC2] focus:outline-none sm:text-sm"
                            >
                                <span class="max-w-[110px] truncate">
                                    {{ $page.props.auth?.user?.name ?? 'Profil' }}
                                </span>
                            </button>
                        </template>

                        <template #content>
                            <DropdownLink :href="route('profile.edit')">
                                Profil Saya
                            </DropdownLink>
                            <DropdownLink :href="route('addresses.index')">
                                Lokasi Terdaftar
                            </DropdownLink>
                            <DropdownLink
                                :href="route('logout')"
                                method="post"
                                as="button"
                            >
                                Keluar
                            </DropdownLink>
                        </template>
                    </Dropdown>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-5xl px-4 py-7 sm:px-6">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-bold text-gray-900 sm:text-2xl">
                        Lokasi Terdaftar
                    </h1>
                    <p class="mt-0.5 text-xs text-gray-500">
                        Kelola alamat pengiriman yang tersimpan di akun Anda.
                    </p>
                </div>

                <button
                    type="button"
                    @click="openCreate"
                    class="rounded-lg bg-[#005CE6] px-4 py-2 text-xs font-bold text-white hover:bg-[#004CC2] focus:outline-none"
                >
                    + Tambah Lokasi
                </button>
            </div>

            <p
                v-if="$page.props.errors?.delete"
                class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-2.5 text-xs font-semibold text-rose-700"
            >
                {{ $page.props.errors.delete }}
            </p>

            <div
                v-if="addresses.length === 0"
                class="rounded-xl border border-gray-200 bg-white py-14 text-center"
            >
                <p class="text-sm font-bold text-gray-800">
                    Belum ada lokasi terdaftar
                </p>
                <button
                    type="button"
                    @click="openCreate"
                    class="mt-4 rounded-lg bg-[#005CE6] px-4 py-2 text-xs font-bold text-white hover:bg-[#004CC2]"
                >
                    + Tambah Lokasi
                </button>
            </div>

            <div v-else class="space-y-3">
                <div
                    v-for="addr in addresses"
                    :key="addr.id"
                    class="flex flex-col justify-between gap-4 rounded-xl border border-gray-200 bg-white p-4 sm:flex-row sm:items-center sm:p-5"
                >
                    <div class="min-w-0 space-y-1 text-xs">
                        <p class="text-sm font-bold text-gray-900">
                            {{ addr.recipient_name }}
                            <span class="font-normal text-gray-500">
                                ({{ addr.phone }})
                            </span>
                        </p>
                        <p class="leading-relaxed text-gray-600">
                            {{ addr.address }}, {{ addr.location?.city }},
                            {{ addr.location?.province
                            }}{{ addr.postal_code ? `, ${addr.postal_code}` : '' }}
                        </p>
                        <p
                            v-if="addr.latitude && addr.longitude"
                            class="text-[11px] font-medium text-[#005CE6]"
                        >
                            Pin Peta: {{ addr.latitude }}, {{ addr.longitude }}
                        </p>
                    </div>

                    <div class="flex shrink-0 items-center gap-2">
                        <button
                            type="button"
                            @click="openEdit(addr)"
                            class="rounded-lg border border-gray-300 bg-white px-3.5 py-1.5 text-xs font-semibold text-gray-700 hover:border-[#005CE6] hover:text-[#005CE6]"
                        >
                            Edit
                        </button>
                        <button
                            type="button"
                            @click="deleteAddress(addr.id)"
                            class="rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-1.5 text-xs font-semibold text-rose-700"
                        >
                            Hapus
                        </button>
                    </div>
                </div>
            </div>
        </main>

        <!-- Modal Tambah / Edit Lokasi -->
        <div
            v-if="showModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/40 px-4"
        >
            <div
                class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-xl border border-gray-200 bg-white p-5"
            >
                <div
                    class="flex items-center justify-between border-b border-gray-100 pb-3"
                >
                    <h2 class="text-base font-bold text-gray-900">
                        {{
                            editingAddress
                                ? 'Edit Lokasi'
                                : 'Tambah Lokasi Baru'
                        }}
                    </h2>
                    <button
                        type="button"
                        @click="showModal = false"
                        class="text-xs font-semibold text-gray-500"
                    >
                        Tutup
                    </button>
                </div>

                <form @submit.prevent="submit" class="mt-4 space-y-3">
                    <div>
                        <label
                            class="mb-1 block text-xs font-semibold text-gray-600"
                        >
                            Pin Lokasi di Peta (Opsional)
                        </label>
                        <MapPicker
                            :key="editingAddress?.id ?? 'new'"
                            :locations="locations"
                            :initial-lat="
                                editingAddress?.latitude
                                    ? Number(editingAddress.latitude)
                                    : -6.5971
                            "
                            :initial-lng="
                                editingAddress?.longitude
                                    ? Number(editingAddress.longitude)
                                    : 106.806
                            "
                            @select="onMapSelect"
                        />
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-semibold text-gray-600">
                                Nama Penerima
                            </label>
                            <input
                                v-model="form.recipient_name"
                                type="text"
                                required
                                maxlength="100"
                                class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-xs"
                            />
                            <InputError
                                class="mt-1"
                                :message="form.errors.recipient_name"
                            />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-600">
                                Nomor Telepon
                            </label>
                            <input
                                v-model="form.phone"
                                type="tel"
                                required
                                maxlength="20"
                                class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-xs"
                            />
                            <InputError
                                class="mt-1"
                                :message="form.errors.phone"
                            />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-600">
                                Provinsi
                            </label>
                            <select
                                v-model="selectedProvince"
                                required
                                class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-xs"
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
                            <label class="block text-xs font-semibold text-gray-600">
                                Kota / Kabupaten
                            </label>
                            <select
                                v-model="form.location_id"
                                :disabled="!selectedProvince"
                                required
                                class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-xs"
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
                            <InputError
                                class="mt-1"
                                :message="form.errors.location_id"
                            />
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-gray-600">
                                Alamat Lengkap
                            </label>
                            <textarea
                                v-model="form.address"
                                rows="2"
                                required
                                class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-xs"
                            />
                            <InputError
                                class="mt-1"
                                :message="form.errors.address"
                            />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-600">
                                Kode Pos (Opsional)
                            </label>
                            <input
                                v-model="form.postal_code"
                                type="text"
                                maxlength="10"
                                class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-xs"
                            />
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button
                            type="button"
                            @click="showModal = false"
                            class="rounded-lg border border-gray-300 px-3.5 py-2 text-xs font-semibold text-gray-700"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="rounded-lg bg-[#005CE6] px-4 py-2 text-xs font-bold text-white hover:bg-[#004CC2]"
                        >
                            {{ editingAddress ? 'Simpan Perubahan' : 'Simpan Lokasi' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>
