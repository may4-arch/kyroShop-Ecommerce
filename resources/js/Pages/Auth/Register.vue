<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import InputError from '@/Components/InputError.vue';
import MapPicker from '@/Components/MapPicker.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    locations: {
        type: Array,
        default: () => [],
    },
    googleProfile: {
        type: Object,
        default: null,
    },
    status: {
        type: String,
        default: '',
    },
});

const step = ref(props.googleProfile ? 2 : 1);
const initialContact = ref('');
const initialError = ref('');
const startedWith = ref(props.googleProfile ? 'google' : ''); // 'email' | 'phone' | 'google'

const form = useForm({
    name: props.googleProfile?.name ?? '',
    email: props.googleProfile?.email ?? '',
    phone: '',
    password: '',
    password_confirmation: '',
    location_id: '',
    recipient_name: props.googleProfile?.name ?? '',
    address_phone: '',
    address: '',
    postal_code: '',
    latitude: null,
    longitude: null,
});

const sameAsAccount = ref(true);
const selectedProvince = ref('');
const showPassword = ref(false);
const showPasswordConfirmation = ref(false);
const googleNotice = ref('');

const provinces = computed(() => {
    return [...new Set(props.locations.map((location) => location.province))];
});

const filteredCities = computed(() => {
    if (!selectedProvince.value) {
        return [];
    }

    return props.locations.filter(
        (location) => location.province === selectedProvince.value,
    );
});

watch(selectedProvince, () => {
    if (
        !filteredCities.value.some(
            (loc) => String(loc.id) === String(form.location_id),
        )
    ) {
        form.location_id = '';
    }
});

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

watch(
    () => [form.name, form.phone, sameAsAccount.value],
    ([name, phone, isSame]) => {
        if (isSame) {
            form.recipient_name = name;
            form.address_phone = phone;
        }
    },
    { immediate: true },
);

const isValidEmail = (value) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value);
const isValidPhone = (value) => /^[0-9+\-\s()]{8,20}$/.test(value);

const continueToDetail = () => {
    googleNotice.value = '';
    initialError.value = '';

    const value = initialContact.value.trim();

    if (!value) {
        initialError.value = 'Nomor HP atau Email wajib diisi.';
        return;
    }

    if (isValidEmail(value)) {
        startedWith.value = 'email';
        form.email = value.toLowerCase();
        if (form.phone === value) {
            form.phone = '';
        }
        form.clearErrors('email');
        step.value = 2;
        return;
    }

    if (isValidPhone(value)) {
        startedWith.value = 'phone';
        form.phone = value;
        if (form.email === value) {
            form.email = '';
        }
        form.clearErrors('phone');
        step.value = 2;
        return;
    }

    initialError.value = 'Masukkan format email atau nomor HP yang valid.';
};

const backToInitial = () => {
    initialError.value = '';
    initialContact.value =
        startedWith.value === 'email' ? form.email : form.phone;
    step.value = 1;
};

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};

const handleGoogleRegister = () => {
    googleNotice.value = '';
    window.location.href = route('auth.google.redirect', { mode: 'register' });
};
</script>

<template>
    <div
        class="relative flex min-h-screen items-center justify-center overflow-hidden bg-white px-4 py-10"
    >
        <Head :title="step === 1 ? 'Daftar' : 'Lengkapi Pendaftaran'" />

        <!-- Background Illustration (Original Pastel E-Commerce Backdrop) -->
        <div
            aria-hidden="true"
            class="pointer-events-none absolute inset-0 flex items-center justify-center select-none"
        >
            <svg
                viewBox="0 0 1120 760"
                fill="none"
                xmlns="http://www.w3.org/2000/svg"
                class="w-full max-w-[1120px] opacity-95"
            >
                <defs>
                    <linearGradient
                        id="regBlobLeft"
                        x1="120"
                        y1="80"
                        x2="520"
                        y2="680"
                        gradientUnits="userSpaceOnUse"
                    >
                        <stop offset="0%" stop-color="#E6F7F0" />
                        <stop offset="100%" stop-color="#D7EFFA" />
                    </linearGradient>
                    <linearGradient
                        id="regBlobRight"
                        x1="640"
                        y1="60"
                        x2="1020"
                        y2="660"
                        gradientUnits="userSpaceOnUse"
                    >
                        <stop offset="0%" stop-color="#EBF8FF" />
                        <stop offset="100%" stop-color="#DCF5EA" />
                    </linearGradient>
                    <linearGradient
                        id="regStoreRoof"
                        x1="870"
                        y1="430"
                        x2="990"
                        y2="480"
                        gradientUnits="userSpaceOnUse"
                    >
                        <stop offset="0%" stop-color="#3B82F6" />
                        <stop offset="100%" stop-color="#005CE6" />
                    </linearGradient>
                    <linearGradient
                        id="regBagBody"
                        x1="90"
                        y1="495"
                        x2="200"
                        y2="615"
                        gradientUnits="userSpaceOnUse"
                    >
                        <stop offset="0%" stop-color="#005CE6" />
                        <stop offset="100%" stop-color="#004CC2" />
                    </linearGradient>
                </defs>

                <path
                    d="M200 130C320 60 490 95 600 135C730 180 890 85 968 195C1042 300 1005 510 910 605C810 705 620 680 475 688C320 696 155 705 98 575C45 450 80 200 200 130Z"
                    fill="url(#regBlobLeft)"
                />
                <circle
                    cx="870"
                    cy="200"
                    r="130"
                    fill="url(#regBlobRight)"
                    opacity="0.7"
                />

                <g fill="#CBE7F2" opacity="0.55">
                    <rect x="110" y="310" width="58" height="225" rx="6" />
                    <rect x="182" y="255" width="72" height="280" rx="6" />
                    <rect x="855" y="265" width="66" height="260" rx="6" />
                    <rect x="935" y="220" width="74" height="305" rx="6" />
                </g>

                <g fill="#FFFFFF" opacity="0.85">
                    <rect x="120" y="165" width="78" height="22" rx="11" />
                    <circle cx="144" cy="163" r="14" />
                    <circle cx="170" cy="160" r="16" />

                    <rect x="875" y="140" width="88" height="22" rx="11" />
                    <circle cx="900" cy="138" r="14" />
                    <circle cx="930" cy="135" r="17" />
                </g>

                <g transform="translate(82 485)">
                    <path
                        d="M32 34C32 16 44 6 58 6C72 6 84 16 84 34"
                        stroke="#004CC2"
                        stroke-width="8"
                        stroke-linecap="round"
                    />
                    <rect
                        x="10"
                        y="32"
                        width="96"
                        height="92"
                        rx="16"
                        fill="url(#regBagBody)"
                    />
                    <rect
                        x="28"
                        y="56"
                        width="60"
                        height="10"
                        rx="5"
                        fill="#BFDBFE"
                        opacity="0.85"
                    />
                    <rect
                        x="28"
                        y="76"
                        width="40"
                        height="8"
                        rx="4"
                        fill="#BFDBFE"
                        opacity="0.6"
                    />
                    <path
                        d="M-8 14L-4 22L4 26L-4 30L-8 38L-12 30L-20 26L-12 22L-8 14Z"
                        fill="#FBBF24"
                    />
                    <circle cx="122" cy="18" r="5" fill="#FBBF24" />
                </g>

                <g transform="translate(865 440)">
                    <rect x="16" y="42" width="108" height="74" rx="8" fill="#FFFFFF" />
                    <rect x="32" y="64" width="32" height="52" rx="4" fill="#BFDBFE" />
                    <rect x="74" y="64" width="36" height="28" rx="4" fill="#BFDBFE" />
                    <path
                        d="M8 44L22 14H118L132 44H8Z"
                        fill="url(#regStoreRoof)"
                    />
                    <path
                        d="M28 14L20 44H42L46 14H28ZM66 14L64 44H86L84 14H66ZM104 14L108 44H128L118 14H104Z"
                        fill="#FFFFFF"
                        opacity="0.7"
                    />
                </g>

                <g transform="translate(930 225)">
                    <path
                        d="M20 0C36 0 46 11 46 24H-6C-6 11 4 0 20 0Z"
                        fill="#3B82F6"
                    />
                    <path
                        d="M4 24L12 40M36 24L28 40"
                        stroke="#94A3B8"
                        stroke-width="1.5"
                    />
                    <rect x="8" y="38" width="24" height="20" rx="4" fill="#F59E0B" />
                    <rect x="17" y="38" width="6" height="20" fill="#FDE68A" opacity="0.8" />
                </g>
            </svg>
        </div>

        <!-- PHASE 1: Register (Nomor HP atau Email) -->
        <div
            v-if="step === 1"
            class="relative z-10 w-full max-w-[400px] rounded-xl border border-gray-100 bg-white px-7 py-8 shadow-[0_8px_30px_rgba(0,0,0,0.08)] sm:px-8 sm:py-9"
        >
            <div class="mb-7 flex items-baseline justify-between">
                <h1 class="text-2xl font-bold tracking-tight text-gray-800">
                    Daftar Sekarang
                </h1>
                <Link
                    :href="route('login')"
                    class="text-sm font-semibold text-[#005CE6]"
                >
                    Masuk
                </Link>
            </div>

            <form @submit.prevent="continueToDetail" class="space-y-4">
                <div>
                    
                    <input
                        id="initial_contact"
                        v-model="initialContact"
                        type="text"
                        required
                        autofocus
                        autocomplete="username"
                        placeholder="Nomor Hp atau Email"
                        class="mt-1.5 block w-full rounded-lg border border-gray-300 px-3.5 py-2.5 text-sm text-gray-800 placeholder-gray-400 focus:border-[#005CE6] focus:outline-none focus:ring-1 focus:ring-[#005CE6]"
                    />
                    <p class="mt-1.5 text-xs text-gray-400">
                        Masukkan salah satu untuk melanjutkan ke detail pendaftaran.
                    </p>
                    <InputError class="mt-1.5" :message="initialError" />
                </div>

                <button
                    type="submit"
                    class="mt-2 flex w-full items-center justify-center rounded-lg bg-[#005CE6] px-4 py-2.5 text-sm font-bold text-white hover:bg-[#004CC2] focus:outline-none focus:ring-2 focus:ring-[#005CE6] focus:ring-offset-2"
                >
                    Daftar
                </button>
            </form>

            <!-- Divider -->
            <div class="relative my-6 flex items-center justify-center">
                <div class="w-full border-t border-gray-200" />
                <span class="absolute bg-white px-3 text-xs text-gray-400">
                    atau daftar dengan
                </span>
            </div>

            <!-- Google Button (Placeholder for future API) -->
            <div>
                <button
                    type="button"
                    @click="handleGoogleRegister"
                    class="flex w-full items-center justify-center gap-2.5 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-bold text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-gray-200"
                >
                    <svg
                        class="h-4 w-4"
                        viewBox="0 0 24 24"
                        xmlns="http://www.w3.org/2000/svg"
                    >
                        <path
                            d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"
                            fill="#4285F4"
                        />
                        <path
                            d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"
                            fill="#34A853"
                        />
                        <path
                            d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"
                            fill="#FBBC05"
                        />
                        <path
                            d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"
                            fill="#EA4335"
                        />
                    </svg>
                    <span>Google</span>
                </button>

                <p
                    v-if="googleNotice || status"
                    class="mt-2.5 text-center text-xs text-rose-600"
                >
                    {{ googleNotice || status }}
                </p>
            </div>
        </div>

        <!-- PHASE 2: Register Detail -->
        <div
            v-else
            class="relative z-10 w-full max-w-2xl rounded-xl border border-gray-100 bg-white px-6 py-8 shadow-[0_8px_30px_rgba(0,0,0,0.08)] sm:px-8 sm:py-9"
        >
            <!-- Header with Back Button -->
            <div
                class="mb-6 flex items-start justify-between gap-4 border-b border-gray-100 pb-4"
            >
                <div class="flex items-start gap-3">
                    <button
                        type="button"
                        @click="backToInitial"
                        aria-label="Kembali"
                        class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-gray-200 text-gray-600 focus:outline-none"
                    >
                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            class="h-4 w-4"
                        >
                            <path d="M19 12H5" />
                            <path d="m12 19-7-7 7-7" />
                        </svg>
                    </button>
                    <div>
                        <h1
                            class="text-xl font-bold tracking-tight text-gray-800 sm:text-2xl"
                        >
                            Detail Pendaftaran
                        </h1>
                        <p class="mt-0.5 text-xs text-gray-500">
                            Lengkapi data akun dan alamat pengiriman utama Anda.
                        </p>
                    </div>
                </div>
                <Link
                    :href="route('login')"
                    class="shrink-0 text-sm font-semibold text-[#005CE6]"
                >
                    Masuk
                </Link>
            </div>

            <form @submit.prevent="submit" class="space-y-6">
                <!-- Section 1: Informasi Akun (users) -->
                <section class="space-y-4">
                    <div class="flex items-center gap-2.5">
                        <span
                            class="flex h-6 w-6 items-center justify-center rounded-full bg-[#005CE6] text-xs font-bold text-white"
                        >
                            1
                        </span>
                        <h2 class="text-sm font-bold text-gray-800">
                            Informasi Akun
                        </h2>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label
                                for="name"
                                class="block text-xs font-semibold text-gray-600"
                            >
                                Username / Nama Lengkap
                            </label>
                            <input
                                id="name"
                                v-model="form.name"
                                type="text"
                                required
                                autofocus
                                autocomplete="name"
                                placeholder="Masukkan username atau nama lengkap"
                                class="mt-1.5 block w-full rounded-lg border border-gray-300 px-3.5 py-2.5 text-sm text-gray-800 placeholder-gray-400 focus:border-[#005CE6] focus:outline-none focus:ring-1 focus:ring-[#005CE6]"
                            />
                            <InputError class="mt-1.5" :message="form.errors.name" />
                        </div>

                        <div>
                            <div class="flex items-center justify-between">
                                <label
                                    for="email"
                                    class="block text-xs font-semibold text-gray-600"
                                >
                                    Email
                                </label>
                                <button
                                    v-if="startedWith === 'email'"
                                    type="button"
                                    @click="backToInitial"
                                    class="text-xs font-semibold text-[#005CE6]"
                                >
                                    Ubah
                                </button>
                            </div>
                            <input
                                id="email"
                                v-model="form.email"
                                type="email"
                                required
                                :readonly="
                                    (startedWith === 'email' ||
                                        startedWith === 'google') &&
                                    !form.errors.email
                                "
                                autocomplete="email"
                                placeholder="nama@email.com"
                                class="mt-1.5 block w-full rounded-lg border border-gray-300 px-3.5 py-2.5 text-sm text-gray-800 placeholder-gray-400 focus:border-[#005CE6] focus:outline-none focus:ring-1 focus:ring-[#005CE6]"
                                :class="
                                    (startedWith === 'email' ||
                                        startedWith === 'google') &&
                                    !form.errors.email
                                        ? 'bg-blue-50/60 font-medium text-gray-700'
                                        : 'bg-white'
                                "
                            />
                            <InputError class="mt-1.5" :message="form.errors.email" />
                        </div>

                        <div>
                            <div class="flex items-center justify-between">
                                <label
                                    for="phone"
                                    class="block text-xs font-semibold text-gray-600"
                                >
                                    Nomor Telepon
                                </label>
                                <button
                                    v-if="startedWith === 'phone'"
                                    type="button"
                                    @click="backToInitial"
                                    class="text-xs font-semibold text-[#005CE6]"
                                >
                                    Ubah
                                </button>
                            </div>
                            <input
                                id="phone"
                                v-model="form.phone"
                                type="tel"
                                required
                                :readonly="
                                    startedWith === 'phone' && !form.errors.phone
                                "
                                autocomplete="tel"
                                placeholder="081234567890"
                                class="mt-1.5 block w-full rounded-lg border border-gray-300 px-3.5 py-2.5 text-sm text-gray-800 placeholder-gray-400 focus:border-[#005CE6] focus:outline-none focus:ring-1 focus:ring-[#005CE6]"
                                :class="
                                    startedWith === 'phone' && !form.errors.phone
                                        ? 'bg-blue-50/60 font-medium text-gray-700'
                                        : 'bg-white'
                                "
                            />
                            <InputError class="mt-1.5" :message="form.errors.phone" />
                        </div>

                        <div v-if="startedWith !== 'google'">
                            <label
                                for="password"
                                class="block text-xs font-semibold text-gray-600"
                            >
                                Kata Sandi
                            </label>
                            <div class="relative mt-1.5">
                                <input
                                    id="password"
                                    v-model="form.password"
                                    :type="showPassword ? 'text' : 'password'"
                                    required
                                    autocomplete="new-password"
                                    placeholder="Minimal 8 karakter"
                                    class="block w-full rounded-lg border border-gray-300 py-2.5 pl-3.5 pr-10 text-sm text-gray-800 placeholder-gray-400 focus:border-[#005CE6] focus:outline-none focus:ring-1 focus:ring-[#005CE6]"
                                />
                                <button
                                    type="button"
                                    @click="showPassword = !showPassword"
                                    :aria-label="
                                        showPassword
                                            ? 'Sembunyikan kata sandi'
                                            : 'Tampilkan kata sandi'
                                    "
                                    class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 focus:outline-none"
                                >
                                    <svg
                                        v-if="showPassword"
                                        xmlns="http://www.w3.org/2000/svg"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.8"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        class="h-4 w-4"
                                    >
                                        <path
                                            d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"
                                        />
                                        <path
                                            d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"
                                        />
                                        <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24" />
                                        <line x1="1" y1="1" x2="23" y2="23" />
                                    </svg>
                                    <svg
                                        v-else
                                        xmlns="http://www.w3.org/2000/svg"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.8"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        class="h-4 w-4"
                                    >
                                        <path
                                            d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"
                                        />
                                        <circle cx="12" cy="12" r="3" />
                                    </svg>
                                </button>
                            </div>
                            <InputError
                                class="mt-1.5"
                                :message="form.errors.password"
                            />
                        </div>

                        <div v-if="startedWith !== 'google'">
                            <label
                                for="password_confirmation"
                                class="block text-xs font-semibold text-gray-600"
                            >
                                Konfirmasi Kata Sandi
                            </label>
                            <div class="relative mt-1.5">
                                <input
                                    id="password_confirmation"
                                    v-model="form.password_confirmation"
                                    :type="
                                        showPasswordConfirmation
                                            ? 'text'
                                            : 'password'
                                    "
                                    required
                                    autocomplete="new-password"
                                    placeholder="Ulangi kata sandi"
                                    class="block w-full rounded-lg border border-gray-300 py-2.5 pl-3.5 pr-10 text-sm text-gray-800 placeholder-gray-400 focus:border-[#005CE6] focus:outline-none focus:ring-1 focus:ring-[#005CE6]"
                                />
                                <button
                                    type="button"
                                    @click="
                                        showPasswordConfirmation =
                                            !showPasswordConfirmation
                                    "
                                    :aria-label="
                                        showPasswordConfirmation
                                            ? 'Sembunyikan konfirmasi kata sandi'
                                            : 'Tampilkan konfirmasi kata sandi'
                                    "
                                    class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 focus:outline-none"
                                >
                                    <svg
                                        v-if="showPasswordConfirmation"
                                        xmlns="http://www.w3.org/2000/svg"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.8"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        class="h-4 w-4"
                                    >
                                        <path
                                            d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"
                                        />
                                        <path
                                            d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"
                                        />
                                        <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24" />
                                        <line x1="1" y1="1" x2="23" y2="23" />
                                    </svg>
                                    <svg
                                        v-else
                                        xmlns="http://www.w3.org/2000/svg"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.8"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        class="h-4 w-4"
                                    >
                                        <path
                                            d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"
                                        />
                                        <circle cx="12" cy="12" r="3" />
                                    </svg>
                                </button>
                            </div>
                            <InputError
                                class="mt-1.5"
                                :message="form.errors.password_confirmation"
                            />
                        </div>
                    </div>
                </section>

                <!-- Section 2: Alamat Pengiriman (user_addresses + locations) -->
                <section
                    class="space-y-4 rounded-xl border border-gray-200/80 bg-gray-50/70 p-4 sm:p-5"
                >
                    <div
                        class="flex flex-col justify-between gap-2.5 sm:flex-row sm:items-center"
                    >
                        <div class="flex items-center gap-2.5">
                            <span
                                class="flex h-6 w-6 items-center justify-center rounded-full bg-[#005CE6] text-xs font-bold text-white"
                            >
                                2
                            </span>
                            <h2 class="text-sm font-bold text-gray-800">
                                Alamat Pengiriman Utama
                            </h2>
                        </div>

                        <label class="inline-flex cursor-pointer items-center gap-2">
                            <Checkbox
                                name="same_as_account"
                                v-model:checked="sameAsAccount"
                                class="text-[#005CE6] focus:ring-[#005CE6]"
                            />
                            <span class="text-xs text-gray-600">
                                Samakan penerima dengan data akun
                            </span>
                        </label>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label
                                for="recipient_name"
                                class="block text-xs font-semibold text-gray-600"
                            >
                                Nama Penerima
                            </label>
                            <input
                                id="recipient_name"
                                v-model="form.recipient_name"
                                type="text"
                                :readonly="sameAsAccount"
                                maxlength="100"
                                required
                                placeholder="Nama penerima paket"
                                class="mt-1.5 block w-full rounded-lg border border-gray-300 px-3.5 py-2.5 text-sm text-gray-800 placeholder-gray-400 focus:border-[#005CE6] focus:outline-none focus:ring-1 focus:ring-[#005CE6]"
                                :class="
                                    sameAsAccount
                                        ? 'bg-gray-100 text-gray-500'
                                        : 'bg-white'
                                "
                            />
                            <InputError
                                class="mt-1.5"
                                :message="form.errors.recipient_name"
                            />
                        </div>

                        <div>
                            <label
                                for="address_phone"
                                class="block text-xs font-semibold text-gray-600"
                            >
                                Nomor Telepon Penerima
                            </label>
                            <input
                                id="address_phone"
                                v-model="form.address_phone"
                                type="tel"
                                :readonly="sameAsAccount"
                                maxlength="20"
                                required
                                placeholder="081234567890"
                                class="mt-1.5 block w-full rounded-lg border border-gray-300 px-3.5 py-2.5 text-sm text-gray-800 placeholder-gray-400 focus:border-[#005CE6] focus:outline-none focus:ring-1 focus:ring-[#005CE6]"
                                :class="
                                    sameAsAccount
                                        ? 'bg-gray-100 text-gray-500'
                                        : 'bg-white'
                                "
                            />
                            <InputError
                                class="mt-1.5"
                                :message="form.errors.address_phone"
                            />
                        </div>

                        <div class="sm:col-span-2">
                            <label
                                class="mb-1.5 block text-xs font-semibold text-gray-600"
                            >
                                Pin Lokasi di Peta (Opsional)
                            </label>
                            <MapPicker
                                :locations="locations"
                                @select="onMapSelect"
                            />
                        </div>

                        <div>
                            <label
                                for="province"
                                class="block text-xs font-semibold text-gray-600"
                            >
                                Provinsi
                            </label>
                            <select
                                id="province"
                                v-model="selectedProvince"
                                required
                                class="mt-1.5 block w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-800 focus:border-[#005CE6] focus:outline-none focus:ring-1 focus:ring-[#005CE6]"
                            >
                                <option value="" disabled>Pilih Provinsi</option>
                                <option
                                    v-for="province in provinces"
                                    :key="province"
                                    :value="province"
                                >
                                    {{ province }}
                                </option>
                            </select>
                        </div>

                        <div>
                            <label
                                for="location_id"
                                class="block text-xs font-semibold text-gray-600"
                            >
                                Kota / Kabupaten
                            </label>
                            <select
                                id="location_id"
                                v-model="form.location_id"
                                :disabled="!selectedProvince"
                                required
                                class="mt-1.5 block w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-800 focus:border-[#005CE6] focus:outline-none focus:ring-1 focus:ring-[#005CE6] disabled:cursor-not-allowed disabled:bg-gray-100 disabled:text-gray-400"
                            >
                                <option value="" disabled>
                                    {{
                                        selectedProvince
                                            ? 'Pilih Kota / Kabupaten'
                                            : 'Pilih provinsi terlebih dahulu'
                                    }}
                                </option>
                                <option
                                    v-for="location in filteredCities"
                                    :key="location.id"
                                    :value="location.id"
                                >
                                    {{ location.city }}
                                </option>
                            </select>
                            <InputError
                                class="mt-1.5"
                                :message="form.errors.location_id"
                            />
                        </div>

                        <div class="sm:col-span-2">
                            <label
                                for="address"
                                class="block text-xs font-semibold text-gray-600"
                            >
                                Alamat Lengkap
                            </label>
                            <textarea
                                id="address"
                                v-model="form.address"
                                rows="3"
                                required
                                placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan, kecamatan, atau patokan"
                                class="mt-1.5 block w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-800 placeholder-gray-400 focus:border-[#005CE6] focus:outline-none focus:ring-1 focus:ring-[#005CE6]"
                            />
                            <InputError
                                class="mt-1.5"
                                :message="form.errors.address"
                            />
                        </div>

                        <div>
                            <label
                                for="postal_code"
                                class="block text-xs font-semibold text-gray-600"
                            >
                                Kode Pos (Opsional)
                            </label>
                            <input
                                id="postal_code"
                                v-model="form.postal_code"
                                type="text"
                                maxlength="10"
                                autocomplete="postal-code"
                                placeholder="Contoh: 12345"
                                class="mt-1.5 block w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-800 placeholder-gray-400 focus:border-[#005CE6] focus:outline-none focus:ring-1 focus:ring-[#005CE6]"
                            />
                            <InputError
                                class="mt-1.5"
                                :message="form.errors.postal_code"
                            />
                        </div>
                    </div>
                </section>

                <!-- Primary Submit Button -->
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="flex w-full items-center justify-center rounded-lg bg-[#005CE6] px-4 py-2.5 text-sm font-bold text-white hover:bg-[#004CC2] focus:outline-none focus:ring-2 focus:ring-[#005CE6] focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    Selesai &amp; Daftar
                </button>
            </form>
        </div>
    </div>
</template>
