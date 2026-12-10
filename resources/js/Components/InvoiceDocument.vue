<script setup>
import { formatIdr } from '@/utils/currency';
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    order: {
        type: Object,
        required: true,
    },
    backHref: {
        type: String,
        required: true,
    },
    backLabel: {
        type: String,
        default: '← Kembali',
    },
    showOrderStatus: {
        type: Boolean,
        default: false,
    },
});

const formatDate = (value) => (value ? String(value).slice(0, 10) : '-');
const payment = props.order.payments?.[0] ?? null;

const bankBrands = {
    mandiri: { code: 'MANDIRI', label: 'Mandiri', bg: '#003D79', accent: '#FFB700', text: '#FFFFFF' },
    bca: { code: 'BCA', label: 'BCA', bg: '#0060AF', accent: '#0060AF', text: '#FFFFFF' },
    bri: { code: 'BRI', label: 'BRI', bg: '#00529C', accent: '#F37021', text: '#FFFFFF' },
    bni: { code: 'BNI', label: 'BNI', bg: '#F15A22', accent: '#006677', text: '#FFFFFF' },
    permata: { code: 'PERMATA', label: 'Permata', bg: '#6BB536', accent: '#6BB536', text: '#FFFFFF' },
    cimb: { code: 'CIMB', label: 'CIMB Niaga', bg: '#790008', accent: '#790008', text: '#FFFFFF' },
    qris: { code: 'QRIS', label: 'QRIS', bg: '#111827', accent: '#E11D48', text: '#FFFFFF' },
    gopay: { code: 'GOPAY', label: 'GoPay', bg: '#00AED6', accent: '#00AED6', text: '#FFFFFF' },
    shopeepay: { code: 'SPAY', label: 'ShopeePay', bg: '#EE4D2D', accent: '#EE4D2D', text: '#FFFFFF' },
};

const rawMethod = String(payment?.payment_type ?? '').toLowerCase();
const paymentBrand = bankBrands[rawMethod] ?? {
    code: (rawMethod || '-').toUpperCase(),
    label: rawMethod ? rawMethod.toUpperCase() : '-',
    bg: '#1E293B',
    accent: '#005CE6',
    text: '#FFFFFF',
};

const downloadPdf = () => {
    window.print();
};

const loadLogo = () =>
    new Promise((resolve) => {
        const img = new Image();
        img.crossOrigin = 'anonymous';
        img.onload = () => resolve(img);
        img.onerror = () => resolve(null);
        img.src = '/images/LOGO_KYROPEDIA_nobg.png';
    });

const downloadImage = async () => {
    const items = props.order.items ?? [];
    const width = 794;
    const height = Math.max(1123, 620 + items.length * 42);
    const scale = 2;
    const canvas = document.createElement('canvas');
    canvas.width = width * scale;
    canvas.height = height * scale;
    const ctx = canvas.getContext('2d');
    ctx.scale(scale, scale);

    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, width, height);

    const logo = await loadLogo();
    if (logo) {
        const logoH = 48;
        const logoW = (logo.naturalWidth / logo.naturalHeight) * logoH;
        ctx.drawImage(logo, 56, 48, logoW, logoH);
    }

    ctx.fillStyle = '#6B7280';
    ctx.font = '12px sans-serif';
    ctx.fillText('Toko Alat Listrik · Bogor', 56, 114);

    ctx.textAlign = 'right';
    ctx.fillStyle = '#111827';
    ctx.font = 'bold 22px sans-serif';
    ctx.fillText('INVOICE', width - 56, 70);
    ctx.fillStyle = '#005CE6';
    ctx.font = '600 12px sans-serif';
    ctx.fillText(String(props.order.order_code), width - 56, 90);
    ctx.fillStyle = '#047857';
    ctx.font = 'bold 11px sans-serif';
    const badgeLine = props.showOrderStatus && props.order.status
        ? `LUNAS · ${String(props.order.status).toUpperCase()}`
        : 'LUNAS';
    ctx.fillText(badgeLine, width - 56, 110);
    ctx.textAlign = 'left';

    ctx.strokeStyle = '#E5E7EB';
    ctx.beginPath();
    ctx.moveTo(56, 134);
    ctx.lineTo(width - 56, 134);
    ctx.stroke();

    ctx.fillStyle = '#9CA3AF';
    ctx.font = 'bold 11px sans-serif';
    ctx.fillText('DITAGIHKAN & DIKIRIM KEPADA', 56, 162);
    ctx.textAlign = 'right';
    ctx.fillText('DETAIL PEMBAYARAN', width - 56, 162);
    ctx.textAlign = 'left';

    ctx.fillStyle = '#111827';
    ctx.font = 'bold 12px sans-serif';
    ctx.fillText(
        String(props.order.address?.recipient_name ?? props.order.user?.name ?? '-'),
        56,
        182,
    );
    ctx.fillStyle = '#4B5563';
    ctx.font = '12px sans-serif';
    ctx.fillText(
        String(props.order.address?.phone ?? props.order.user?.phone ?? '-'),
        56,
        200,
    );
    const addr = `${props.order.address?.address ?? ''}, ${props.order.address?.location?.city ?? ''}, ${props.order.address?.location?.province ?? ''} ${props.order.address?.postal_code ?? ''}`.trim();
    ctx.fillText(addr.slice(0, 62), 56, 218);
    if (addr.length > 62) {
        ctx.fillText(addr.slice(62, 124), 56, 234);
    }

    ctx.textAlign = 'right';
    ctx.fillStyle = '#4B5563';
    ctx.fillText(
        `Tanggal Bayar: ${formatDate(props.order.paid_at ?? props.order.created_at)}`,
        width - 56,
        182,
    );

    ctx.font = 'bold 12px sans-serif';
    const labelText = paymentBrand.label;
    const labelW = ctx.measureText(labelText).width;
    ctx.font = 'bold 9px sans-serif';
    const badgeW = Math.max(40, ctx.measureText(paymentBrand.code).width + 12);
    const badgeX = width - 56 - labelW - 6 - badgeW;

    ctx.fillStyle = paymentBrand.bg;
    ctx.fillRect(badgeX, 189, badgeW, 15);
    ctx.fillStyle = paymentBrand.accent;
    ctx.fillRect(badgeX, 201, badgeW, 3);
    ctx.fillStyle = paymentBrand.text;
    ctx.textAlign = 'center';
    ctx.fillText(paymentBrand.code, badgeX + badgeW / 2, 199);

    ctx.textAlign = 'right';
    ctx.fillStyle = '#111827';
    ctx.font = 'bold 12px sans-serif';
    ctx.fillText(labelText, width - 56, 200);
    ctx.fillStyle = '#4B5563';
    ctx.font = '12px sans-serif';
    ctx.fillText('Metode:', badgeX - 6, 200);

    ctx.fillText('Toko Alamat: Bogor', width - 56, 218);
    ctx.fillText(
        `Kurir: ${props.order.shipping_method?.name ?? '-'}`,
        width - 56,
        236,
    );
    ctx.textAlign = 'left';

    let y = 276;
    ctx.fillStyle = '#F9FAFB';
    ctx.fillRect(56, y - 22, width - 112, 32);
    ctx.fillStyle = '#4B5563';
    ctx.font = 'bold 12px sans-serif';
    ctx.fillText('Produk', 68, y - 2);
    ctx.textAlign = 'right';
    ctx.fillText('Harga', 500, y - 2);
    ctx.textAlign = 'center';
    ctx.fillText('Qty', 575, y - 2);
    ctx.textAlign = 'right';
    ctx.fillText('Subtotal', width - 68, y - 2);
    ctx.textAlign = 'left';

    y += 30;
    ctx.font = '12px sans-serif';
    for (const item of items) {
        ctx.fillStyle = '#111827';
        ctx.font = '600 12px sans-serif';
        ctx.fillText(String(item.product?.name ?? 'Produk').slice(0, 44), 68, y);
        ctx.font = '12px sans-serif';
        ctx.fillStyle = '#4B5563';
        ctx.textAlign = 'right';
        ctx.fillText(formatIdr(item.price), 500, y);
        ctx.textAlign = 'center';
        ctx.fillText(String(item.quantity), 575, y);
        ctx.textAlign = 'right';
        ctx.fillStyle = '#111827';
        ctx.font = '600 12px sans-serif';
        ctx.fillText(formatIdr(item.price * item.quantity), width - 68, y);
        ctx.textAlign = 'left';

        y += 14;
        ctx.strokeStyle = '#F3F4F6';
        ctx.beginPath();
        ctx.moveTo(56, y);
        ctx.lineTo(width - 56, y);
        ctx.stroke();
        y += 24;
    }

    y += 8;
    ctx.strokeStyle = '#E5E7EB';
    ctx.beginPath();
    ctx.moveTo(56, y);
    ctx.lineTo(width - 56, y);
    ctx.stroke();

    const drawTotalRow = (label, value, bold = false, color = '#4B5563') => {
        y += 24;
        ctx.font = bold ? 'bold 14px sans-serif' : '12px sans-serif';
        ctx.fillStyle = bold ? '#111827' : color;
        ctx.fillText(label, 450, y);
        ctx.textAlign = 'right';
        ctx.fillText(value, width - 68, y);
        ctx.textAlign = 'left';
    };

    drawTotalRow('Subtotal', formatIdr(props.order.subtotal));
    if (Number(props.order.discount) > 0) {
        const label = props.order.voucher ? `Hemat (${props.order.voucher.code})` : 'Hemat';
        drawTotalRow(label, `-${formatIdr(props.order.discount)}`, false, '#059669');
    }
    drawTotalRow('Ongkir / Asuransi', formatIdr(props.order.shipping_cost));

    y += 12;
    ctx.strokeStyle = '#E5E7EB';
    ctx.beginPath();
    ctx.moveTo(450, y);
    ctx.lineTo(width - 56, y);
    ctx.stroke();

    drawTotalRow('Total Belanja', formatIdr(props.order.total), true);

    const link = document.createElement('a');
    link.download = `invoice-${props.order.order_code}.png`;
    link.href = canvas.toDataURL('image/png');
    link.click();
};
</script>

<template>
    <div class="min-h-screen bg-gray-50 text-gray-800 print:bg-white">
        <Head :title="`Invoice ${order.order_code}`" />

        <!-- Top Bar (Hidden on Print) -->
        <header class="border-b border-gray-200 bg-white print:hidden">
            <div
                class="mx-auto flex max-w-[842px] items-center justify-between px-4 py-2.5 sm:px-6"
            >
                <Link
                    :href="backHref"
                    class="text-xs font-semibold text-[#005CE6] sm:text-sm"
                >
                    {{ backLabel }}
                </Link>

                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="downloadImage"
                        class="rounded-lg border border-[#005CE6] bg-white px-3.5 py-2 text-xs font-bold text-[#005CE6] focus:outline-none"
                    >
                        Unduh Gambar
                    </button>
                    <button
                        type="button"
                        @click="downloadPdf"
                        class="rounded-lg bg-[#005CE6] px-3.5 py-2 text-xs font-bold text-white focus:outline-none"
                    >
                        Unduh PDF
                    </button>
                </div>
            </div>
        </header>

        <!-- Invoice Preview Card (Ukuran A4) -->
        <main class="mx-auto max-w-[842px] px-4 py-7 sm:px-6 print:max-w-none print:p-0">
            <article
                class="mx-auto min-h-[1123px] w-full max-w-[794px] border border-gray-200 bg-white p-10 shadow-sm sm:p-14 print:min-h-0 print:max-w-none print:border-0 print:p-0 print:shadow-none"
            >
                <!-- Header -->
                <div
                    class="flex flex-wrap items-start justify-between gap-4 border-b border-gray-200 pb-5"
                >
                    <div>
                        <img
                            src="/images/LOGO_KYROPEDIA_nobg.png"
                            alt="kyroPedia"
                            class="h-12 w-auto object-contain"
                        />
                        <p class="mt-2 text-xs text-gray-500">
                            Toko Alat Listrik · Bogor
                        </p>
                    </div>

                    <div class="text-right">
                        <h1 class="text-xl font-bold tracking-tight text-gray-900">
                            INVOICE
                        </h1>
                        <p class="mt-0.5 text-xs font-semibold text-[#005CE6]">
                            {{ order.order_code }}
                        </p>
                        <div class="mt-1.5 flex items-center justify-end gap-1.5">
                            <span
                                class="inline-block rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700"
                            >
                                LUNAS
                            </span>
                            <span
                                v-if="showOrderStatus && order.status"
                                class="inline-block rounded-full bg-sky-50 px-2.5 py-0.5 text-[11px] font-bold uppercase text-[#0284C7]"
                            >
                                {{ order.status }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Customer & Payment Metadata -->
                <div
                    class="mt-5 grid grid-cols-1 gap-4 text-xs sm:grid-cols-2"
                >
                    <div class="space-y-1">
                        <p class="font-bold uppercase tracking-wide text-gray-400">
                            Ditagihkan &amp; Dikirim Kepada
                        </p>
                        <p class="font-bold text-gray-900">
                            {{ order.address?.recipient_name ?? order.user?.name }}
                        </p>
                        <p class="text-gray-600">
                            {{ order.address?.phone ?? order.user?.phone }}
                        </p>
                        <p class="text-gray-600">
                            {{ order.address?.address }},
                            {{ order.address?.location?.city }},
                            {{ order.address?.location?.province }}
                            {{ order.address?.postal_code }}
                        </p>
                    </div>

                    <div class="space-y-1 sm:text-right">
                        <p class="font-bold uppercase tracking-wide text-gray-400">
                            Detail Pembayaran
                        </p>
                        <p class="text-gray-600">
                            Tanggal Bayar:
                            <strong class="text-gray-900">
                                {{ formatDate(order.paid_at ?? order.created_at) }}
                            </strong>
                        </p>
                        <div class="flex items-center gap-1.5 text-gray-600 sm:justify-end">
                            <span>Metode:</span>
                            <span
                                class="inline-flex items-center rounded px-1.5 py-0.5 text-[10px] font-extrabold tracking-wide"
                                :style="{
                                    backgroundColor: paymentBrand.bg,
                                    color: paymentBrand.text,
                                    borderBottom: `2px solid ${paymentBrand.accent}`,
                                }"
                            >
                                {{ paymentBrand.code }}
                            </span>
                            <strong class="text-gray-900">
                                {{ paymentBrand.label }}
                            </strong>
                        </div>
                        <p class="text-gray-600">
                            Toko Alamat: <strong class="text-gray-900">Bogor</strong>
                        </p>
                        <p class="text-gray-600">
                            Kurir: {{ order.shipping_method?.name ?? '-' }}
                        </p>
                    </div>
                </div>

                <!-- Items Table -->
                <div class="mt-6 overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-left text-xs">
                        <thead class="bg-gray-50 font-bold text-gray-600">
                            <tr>
                                <th class="px-3 py-2.5">Produk</th>
                                <th class="px-3 py-2.5 text-right">Harga</th>
                                <th class="px-3 py-2.5 text-center">Qty</th>
                                <th class="px-3 py-2.5 text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-gray-700">
                            <tr v-for="item in order.items" :key="item.id">
                                <td class="px-3 py-2.5 font-semibold text-gray-900">
                                    {{ item.product?.name ?? 'Produk' }}
                                </td>
                                <td class="px-3 py-2.5 text-right">
                                    {{ formatIdr(item.price) }}
                                </td>
                                <td class="px-3 py-2.5 text-center">
                                    {{ item.quantity }}
                                </td>
                                <td class="px-3 py-2.5 text-right font-semibold text-gray-900">
                                    {{ formatIdr(item.price * item.quantity) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Totals -->
                <div
                    class="mt-5 flex justify-end border-t border-gray-200 pt-4 text-xs"
                >
                    <div class="w-full max-w-xs space-y-1.5 text-gray-600">
                        <div class="flex justify-between">
                            <span>Subtotal</span>
                            <span>{{ formatIdr(order.subtotal) }}</span>
                        </div>
                        <div
                            v-if="Number(order.discount) > 0"
                            class="flex justify-between text-emerald-600"
                        >
                            <span>
                                Hemat{{
                                    order.voucher ? ` (${order.voucher.code})` : ''
                                }}
                            </span>
                            <span>-{{ formatIdr(order.discount) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Ongkir / Asuransi</span>
                            <span>{{ formatIdr(order.shipping_cost) }}</span>
                        </div>
                        <div
                            class="flex justify-between border-t border-gray-200 pt-2 text-sm font-bold text-gray-900"
                        >
                            <span>Total Belanja</span>
                            <span>{{ formatIdr(order.total) }}</span>
                        </div>
                    </div>
                </div>
            </article>
        </main>
    </div>
</template>
