<script setup>
import PartnerLayout from '@/Layouts/PartnerLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    locations: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({ search: '' }),
    },
});

const search = ref(props.filters.search ?? '');

const applyFilters = () => {
    router.get(
        route('partner.locations.index'),
        {
            search: search.value || undefined,
        },
        { preserveState: true, replace: true },
    );
};

const resetFilters = () => {
    search.value = '';
    router.get(route('partner.locations.index'));
};

const deleteLocation = (id) => {
    if (!confirm('Hapus lokasi ini?')) {
        return;
    }

    router.delete(route('partner.locations.destroy', id));
};
</script>

<template>
    <PartnerLayout
        title="Locations"
        subtitle="Kelola daftar provinsi dan kota pengiriman."
        active="location"
    >
        <Head title="Locations" />

        <div class="rounded-lg border border-slate-200 bg-white">
            <!-- Header & Search Bar -->
            <div
                class="flex flex-col gap-3 border-b border-slate-200 px-5 py-3.5 sm:flex-row sm:items-center sm:justify-between"
            >
                <form
                    @submit.prevent="applyFilters"
                    class="flex flex-wrap items-center gap-2"
                >
                    <input
                        v-model="search"
                        type="search"
                        placeholder="Cari provinsi atau kota..."
                        class="w-60 rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900 placeholder-slate-400 focus:border-[#0EA5E9] focus:outline-none focus:ring-1 focus:ring-[#0EA5E9]"
                    />

                    <button
                        type="submit"
                        class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 focus:outline-none"
                    >
                        Cari
                    </button>

                    <button
                        v-if="filters.search"
                        type="button"
                        @click="resetFilters"
                        class="rounded-md px-2.5 py-1.5 text-xs font-semibold text-slate-500 focus:outline-none"
                    >
                        Reset
                    </button>
                </form>

                <Link
                    :href="route('partner.locations.create')"
                    class="inline-block shrink-0 rounded-md bg-[#0EA5E9] px-3.5 py-2 text-center text-xs font-semibold text-white"
                >
                    + Tambah Lokasi
                </Link>
            </div>

            <!-- Table -->
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 font-semibold text-slate-600">
                        <tr>
                            <th class="w-16 px-5 py-3">No</th>
                            <th class="px-5 py-3">Provinsi</th>
                            <th class="px-5 py-3">Kota / Kabupaten</th>
                            <th class="w-36 px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        <tr v-if="locations.data.length === 0">
                            <td
                                colspan="4"
                                class="px-5 py-8 text-center text-slate-500"
                            >
                                Belum ada data lokasi.
                            </td>
                        </tr>
                        <tr
                            v-for="(location, index) in locations.data"
                            :key="location.id"
                        >
                            <td class="px-5 py-3 text-slate-500">
                                {{ (locations.from ?? 1) + index }}
                            </td>
                            <td class="px-5 py-3 font-medium text-slate-900">
                                {{ location.province }}
                            </td>
                            <td class="px-5 py-3 text-slate-700">
                                {{ location.city }}
                            </td>
                            <td class="px-5 py-3 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <Link
                                        :href="route('partner.locations.edit', location.id)"
                                        class="rounded border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700"
                                    >
                                        Edit
                                    </Link>
                                    <button
                                        type="button"
                                        @click="deleteLocation(location.id)"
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

            <!-- Pagination -->
            <div
                v-if="locations.links && locations.links.length > 3"
                class="flex items-center justify-between border-t border-slate-200 px-5 py-3 text-xs text-slate-600"
            >
                <span>
                    Menampilkan {{ locations.from }} - {{ locations.to }} dari
                    {{ locations.total }} lokasi
                </span>

                <div class="flex items-center gap-1">
                    <template v-for="(link, i) in locations.links" :key="i">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            class="rounded border px-2.5 py-1"
                            :class="
                                link.active
                                    ? 'border-[#0EA5E9] bg-[#0EA5E9] font-semibold text-white'
                                    : 'border-slate-300 bg-white text-slate-700'
                            "
                            v-html="link.label"
                        />
                        <span
                            v-else
                            class="rounded border border-slate-200 bg-slate-50 px-2.5 py-1 text-slate-400"
                            v-html="link.label"
                        />
                    </template>
                </div>
            </div>
        </div>
    </PartnerLayout>
</template>
