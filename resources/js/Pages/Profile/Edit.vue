<script setup>
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const page = usePage();
const user = computed(() => page.props.auth?.user);
const searchQuery = ref('');

const userInitials = computed(() => {
    const name = (user.value?.name ?? 'U').trim();
    const parts = name.split(/\s+/).filter(Boolean);
    if (parts.length >= 2) {
        return (parts[0][0] + parts[1][0]).toUpperCase();
    }

    return name.slice(0, 2).toUpperCase();
});

const submitSearch = () => {
    const q = searchQuery.value.trim();
    router.get(route('beranda'), q ? { search: q } : {});
};
</script>

<template>
    <div class="min-h-screen bg-gray-50 text-gray-800">
        <Head title="Profil Saya" />

        <!-- Header Customer (Selaras dengan Beranda.vue) -->
        <header class="sticky top-0 z-20 border-b border-gray-200 bg-white">
            <div class="mx-auto max-w-7xl px-4 py-2 sm:px-6">
                <div class="flex items-center gap-3 sm:gap-4">
                    <!-- Brand Logo -->
                    <Link :href="route('beranda')" class="shrink-0">
                        <img
                            src="/images/logo_withbackground.jpeg"
                            alt="kyroShop"
                            class="h-16 w-auto object-contain sm:h-20"
                        />
                    </Link>

                    <!-- Search Input -->
                    <form @submit.prevent="submitSearch" class="relative flex-1">
                        <span
                            class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400"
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
                                <circle cx="11" cy="11" r="8" />
                                <path d="m21 21-4.3-4.3" />
                            </svg>
                        </span>
                        <input
                            v-model="searchQuery"
                            type="search"
                            placeholder="Cari kabel, lampu, panel, MCB..."
                            class="block w-full rounded-lg border border-gray-300 bg-white py-2 pl-10 pr-4 text-sm text-gray-800 placeholder-gray-400 focus:border-[#005CE6] focus:outline-none focus:ring-1 focus:ring-[#005CE6]"
                        />
                    </form>

                    <!-- Customer Actions: Keranjang, Pesanan, Profil -->
                    <div class="flex shrink-0 items-center gap-2">
                        <Link
                            :href="route('cart.index')"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-semibold text-gray-700 hover:border-[#005CE6] hover:text-[#005CE6] sm:text-sm"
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
                                <circle cx="8" cy="21" r="1" />
                                <circle cx="19" cy="21" r="1" />
                                <path
                                    d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"
                                />
                            </svg>
                            <span class="hidden sm:inline">Keranjang</span>
                            <span
                                v-if="$page.props.cartCount > 0"
                                class="rounded-full bg-[#005CE6] px-1.5 py-0.5 text-[10px] font-bold leading-none text-white"
                            >
                                {{ $page.props.cartCount }}
                            </span>
                        </Link>

                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-semibold text-gray-700 hover:border-[#005CE6] hover:text-[#005CE6] focus:outline-none sm:text-sm"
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
                                <path
                                    d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"
                                />
                                <polyline points="14 2 14 8 20 8" />
                                <line x1="16" y1="13" x2="8" y2="13" />
                                <line x1="16" y1="17" x2="8" y2="17" />
                            </svg>
                            <span class="hidden sm:inline">Pesanan</span>
                        </button>

                        <Dropdown align="right" width="48">
                            <template #trigger>
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-2 rounded-lg bg-[#005CE6] px-3.5 py-2 text-xs font-bold text-white hover:bg-[#004CC2] focus:outline-none sm:text-sm"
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
                                        <path
                                            d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"
                                        />
                                        <circle cx="12" cy="7" r="4" />
                                    </svg>
                                    <span class="max-w-[110px] truncate">
                                        {{ user?.name ?? 'Profil' }}
                                    </span>
                                </button>
                            </template>

                            <template #content>
                                <DropdownLink :href="route('beranda')">
                                    Beranda
                                </DropdownLink>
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

                <!-- Lokasi Toko -->
                <div class="mt-2 flex items-center justify-end">
                    <div class="inline-flex items-center gap-1 text-xs text-gray-600">
                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            class="h-3.5 w-3.5 text-gray-500"
                        >
                            <path
                                d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"
                            />
                            <circle cx="12" cy="10" r="3" />
                        </svg>
                        <span>Lokasi Toko</span>
                        <span class="font-bold text-gray-800">Bogor</span>
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Profile Content -->
        <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6">
            <div class="mb-6 flex items-center justify-between">
                <div>
                    <h1 class="text-xl font-bold text-gray-900 sm:text-2xl">
                        Pengaturan Profil
                    </h1>
                    <p class="mt-0.5 text-xs text-gray-500">
                        Kelola informasi akun dan keamanan kata sandi Anda.
                    </p>
                </div>

                <Link
                    :href="route('beranda')"
                    class="text-xs font-semibold text-[#005CE6] sm:text-sm"
                >
                    ← Kembali ke Beranda
                </Link>
            </div>

            <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
                <!-- Left Sidebar Card: Account Summary -->
                <aside class="lg:col-span-4">
                    <div
                        class="rounded-xl border border-gray-200 bg-white p-5 lg:sticky lg:top-28"
                    >
                        <div class="flex items-center gap-3.5">
                            <div
                                class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-[#005CE6] text-base font-bold text-white"
                            >
                                {{ userInitials }}
                            </div>
                            <div class="min-w-0">
                                <p class="truncate text-base font-bold text-gray-900">
                                    {{ user?.name }}
                                </p>
                                <p class="truncate text-xs text-gray-500">
                                    {{ user?.email }}
                                </p>
                                <p
                                    v-if="user?.phone"
                                    class="mt-0.5 text-xs font-medium text-gray-600"
                                >
                                    {{ user.phone }}
                                </p>
                            </div>
                        </div>

                        <nav class="mt-5 space-y-1 border-t border-gray-100 pt-4 text-xs font-semibold">
                            <a
                                href="#biodata"
                                class="block rounded-lg bg-blue-50 px-3 py-2 text-[#005CE6]"
                            >
                                Biodata Diri
                            </a>
                            <a
                                href="#keamanan"
                                class="block rounded-lg px-3 py-2 text-gray-600 hover:bg-gray-50"
                            >
                                Ubah Kata Sandi
                            </a>
                        </nav>
                    </div>
                </aside>

                <!-- Right Column: Forms -->
                <div class="space-y-5 lg:col-span-8">
                    <div
                        id="biodata"
                        class="rounded-xl border border-gray-200 bg-white p-6"
                    >
                        <UpdateProfileInformationForm
                            :must-verify-email="mustVerifyEmail"
                            :status="status"
                        />
                    </div>

                    <div
                        id="keamanan"
                        class="rounded-xl border border-gray-200 bg-white p-6"
                    >
                        <UpdatePasswordForm />
                    </div>
                </div>
            </div>
        </main>
    </div>
</template>
