<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import InputError from '@/Components/InputError.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps({
    canResetPassword: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const form = useForm({
    login: '',
    password: '',
    remember: false,
});

const showPassword = ref(false);
const googleNotice = ref('');

const submit = () => {
    googleNotice.value = '';
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};

const handleGoogleLogin = () => {
    googleNotice.value = '';
    window.location.href = route('auth.google.redirect', { mode: 'login' });
};
</script>

<template>
    <div
        class="relative flex min-h-screen flex-col items-center justify-center overflow-hidden bg-white px-4 py-10"
    >
        <Head title="Masuk" />

        <!-- Background Illustration (Original Pastel E-Commerce Backdrop) -->
        <div
            aria-hidden="true"
            class="pointer-events-none absolute inset-0 flex items-center justify-center select-none"
        >
            <svg
                viewBox="0 0 960 620"
                fill="none"
                xmlns="http://www.w3.org/2000/svg"
                class="w-full max-w-[920px] opacity-95"
            >
                <defs>
                    <linearGradient
                        id="bgBlobLeft"
                        x1="120"
                        y1="80"
                        x2="450"
                        y2="560"
                        gradientUnits="userSpaceOnUse"
                    >
                        <stop offset="0%" stop-color="#E6F7F0" />
                        <stop offset="100%" stop-color="#D7EFFA" />
                    </linearGradient>
                    <linearGradient
                        id="bgBlobRight"
                        x1="540"
                        y1="40"
                        x2="860"
                        y2="540"
                        gradientUnits="userSpaceOnUse"
                    >
                        <stop offset="0%" stop-color="#EBF8FF" />
                        <stop offset="100%" stop-color="#DCF5EA" />
                    </linearGradient>
                    <linearGradient
                        id="storeRoof"
                        x1="690"
                        y1="315"
                        x2="810"
                        y2="365"
                        gradientUnits="userSpaceOnUse"
                    >
                        <stop offset="0%" stop-color="#3B82F6" />
                        <stop offset="100%" stop-color="#005CE6" />
                    </linearGradient>
                    <linearGradient
                        id="bagBody"
                        x1="120"
                        y1="395"
                        x2="230"
                        y2="515"
                        gradientUnits="userSpaceOnUse"
                    >
                        <stop offset="0%" stop-color="#005CE6" />
                        <stop offset="100%" stop-color="#004CC2" />
                    </linearGradient>
                </defs>

                <!-- Soft Organic Blobs -->
                <path
                    d="M196 122C298 62 436 86 520 120C620 160 760 80 822 170C882 256 854 416 774 494C690 576 534 554 412 560C284 566 154 574 108 468C64 366 94 182 196 122Z"
                    fill="url(#bgBlobLeft)"
                />
                <circle cx="715" cy="170" r="118" fill="url(#bgBlobRight)" opacity="0.7" />

                <!-- Subtle City Skyline Silhouette -->
                <g fill="#CBE7F2" opacity="0.55">
                    <rect x="145" y="245" width="54" height="190" rx="6" />
                    <rect x="212" y="198" width="68" height="237" rx="6" />
                    <rect x="292" y="268" width="52" height="167" rx="6" />
                    <rect x="615" y="220" width="60" height="215" rx="6" />
                    <rect x="688" y="182" width="70" height="253" rx="6" />
                    <rect x="770" y="255" width="52" height="180" rx="6" />
                </g>

                <!-- Decorative Clouds -->
                <g fill="#FFFFFF" opacity="0.85">
                    <rect x="155" y="150" width="74" height="22" rx="11" />
                    <circle cx="178" cy="148" r="14" />
                    <circle cx="202" cy="145" r="16" />

                    <rect x="712" y="128" width="84" height="22" rx="11" />
                    <circle cx="736" cy="126" r="14" />
                    <circle cx="764" cy="123" r="17" />
                </g>

                <!-- Left Shopping Bag Accent -->
                <g transform="translate(122 385)">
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
                        fill="url(#bagBody)"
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
                    <!-- Sparkles -->
                    <path
                        d="M-8 14L-4 22L4 26L-4 30L-8 38L-12 30L-20 26L-12 22L-8 14Z"
                        fill="#FBBF24"
                    />
                    <circle cx="122" cy="18" r="5" fill="#FBBF24" />
                </g>

                <!-- Left Stacked Parcel Boxes -->
                <g transform="translate(245 362)" opacity="0.85">
                    <rect x="0" y="28" width="46" height="36" rx="6" fill="#A5D8EB" />
                    <rect x="34" y="34" width="42" height="30" rx="6" fill="#BCE3F2" />
                    <rect x="16" y="0" width="40" height="30" rx="6" fill="#D5EFF8" />
                </g>

                <!-- Right Mini Storefront -->
                <g transform="translate(684 326)">
                    <rect x="16" y="42" width="108" height="74" rx="8" fill="#FFFFFF" />
                    <rect x="32" y="64" width="32" height="52" rx="4" fill="#BFDBFE" />
                    <rect x="74" y="64" width="36" height="28" rx="4" fill="#BFDBFE" />
                    <!-- Awning -->
                    <path
                        d="M8 44L22 14H118L132 44H8Z"
                        fill="url(#storeRoof)"
                    />
                    <path
                        d="M28 14L20 44H42L46 14H28ZM66 14L64 44H86L84 14H66ZM104 14L108 44H128L118 14H104Z"
                        fill="#FFFFFF"
                        opacity="0.7"
                    />
                </g>

                <!-- Floating Delivery Package (Top Right) -->
                <g transform="translate(755 180)">
                    <path
                        d="M20 0C36 0 46 11 46 24H-6C-6 11 4 0 20 0Z"
                        fill="#3B82F6"
                    />
                    <path d="M4 24L12 40M36 24L28 40" stroke="#94A3B8" stroke-width="1.5" />
                    <rect x="8" y="38" width="24" height="20" rx="4" fill="#F59E0B" />
                    <rect x="17" y="38" width="6" height="20" fill="#FDE68A" opacity="0.8" />
                </g>

                <!-- Soft Floating Accent Pill (Top Left) -->
                <path
                    d="M114 252C116 208 134 176 160 156"
                    stroke="#BFDBFE"
                    stroke-width="10"
                    stroke-linecap="round"
                    opacity="0.7"
                />
            </svg>
        </div>

        <!-- Brand Logo (Above Form Card) -->
        <Link href="/" class="relative z-10 mb-4">
            <img
                src="/images/LOGO_KYROPEDIA_nobg.png"
                alt="kyropedia"
                class="h-28 w-auto object-contain sm:h-32"
            />
        </Link>

        <!-- Login Card -->
        <div
            class="relative z-10 w-full max-w-[400px] rounded-xl border border-gray-100 bg-white px-7 py-8 shadow-[0_8px_30px_rgba(0,0,0,0.08)] sm:px-8 sm:py-9"
        >
            <!-- Card Header (No Logo) -->
            <div class="mb-7 flex items-baseline justify-between">
                <h1 class="text-2xl font-bold tracking-tight text-gray-800">
                    Masuk
                </h1>
                <Link
                    :href="route('register')"
                    class="text-sm font-semibold text-[#005CE6]"
                >
                    Daftar
                </Link>
            </div>

            <div
                v-if="status"
                class="mb-4 rounded-lg bg-blue-50 px-3 py-2 text-sm font-medium text-[#005CE6]"
            >
                {{ status }}
            </div>

            <form @submit.prevent="submit" class="space-y-4">
                <!-- Email atau Nomor Telepon -->
                <div>
                    <label
                        for="login"
                        class="block text-xs font-semibold text-gray-600"
                    >
                        Email atau Nomor Telepon
                    </label>
                    <input
                        id="login"
                        v-model="form.login"
                        type="text"
                        required
                        autofocus
                        autocomplete="username"
                        placeholder="Email atau Nomor Telepon"
                        class="mt-1.5 block w-full rounded-lg border border-gray-300 px-3.5 py-2.5 text-sm text-gray-800 placeholder-gray-400 focus:border-[#005CE6] focus:outline-none focus:ring-1 focus:ring-[#005CE6]"
                    />
                    <InputError class="mt-1.5" :message="form.errors.login" />
                </div>

                <!-- Password with Eye Toggle -->
                <div>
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
                            autocomplete="current-password"
                            placeholder="Kata Sandi"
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
                            <!-- Eye Off -->
                            <svg
                                v-if="showPassword"
                                xmlns="http://www.w3.org/2000/svg"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.8"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                class="h-5 w-5"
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
                            <!-- Eye -->
                            <svg
                                v-else
                                xmlns="http://www.w3.org/2000/svg"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.8"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                class="h-5 w-5"
                            >
                                <path
                                    d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"
                                />
                                <circle cx="12" cy="12" r="3" />
                            </svg>
                        </button>
                    </div>
                    <InputError class="mt-1.5" :message="form.errors.password" />
                </div>

                <!-- Remember Me & Forgot Password -->
                <div class="flex items-center justify-between pt-0.5">
                    <label class="flex cursor-pointer items-center">
                        <Checkbox
                            name="remember"
                            v-model:checked="form.remember"
                            class="text-[#005CE6] focus:ring-[#005CE6]"
                        />
                        <span class="ms-2 text-xs text-gray-500">
                            Ingat saya
                        </span>
                    </label>

                    <Link
                        v-if="canResetPassword"
                        :href="route('password.request')"
                        class="text-xs font-semibold text-[#005CE6]"
                    >
                        Lupa kata sandi?
                    </Link>
                </div>

                <!-- Primary Submit Button -->
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="mt-2 flex w-full items-center justify-center rounded-lg bg-[#005CE6] px-4 py-2.5 text-sm font-bold text-white hover:bg-[#004CC2] focus:outline-none focus:ring-2 focus:ring-[#005CE6] focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    Masuk
                </button>
            </form>

            <!-- Divider -->
            <div class="relative my-6 flex items-center justify-center">
                <div class="w-full border-t border-gray-200" />
                <span
                    class="absolute bg-white px-3 text-xs text-gray-400"
                >
                    atau masuk dengan
                </span>
            </div>

            <!-- Google Login Button (Placeholder for future API) -->
            <div>
                <button
                    type="button"
                    @click="handleGoogleLogin"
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
                    v-if="googleNotice"
                    class="mt-2.5 text-center text-xs text-gray-500"
                >
                    {{ googleNotice }}
                </p>
            </div>
        </div>
    </div>
</template>
