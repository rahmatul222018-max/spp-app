<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Banknote, CalendarClock, TriangleAlert, Users } from '@lucide/vue';
import { computed } from 'vue';
import StatTile from '@/components/StatTile.vue';
import { rupiah, tanggal } from '@/lib/format';

const props = defineProps<{
    tahun: number;
    jumlahSiswa: number;
    masukBulanIni: number;
    totalTunggakan: number;
    jumlahPenunggak: number;
    totalTagihan: number;
    totalDibayar: number;
    perBulan: number[];
    statusSiswa: { Lunas: number; Mencicil: number; Menunggak: number };
    penunggak: any[];
    terbaru: any[];
}>();

const persen = computed(() =>
    props.totalTagihan > 0
        ? Math.round((props.totalDibayar / props.totalTagihan) * 100)
        : 0,
);

/* ---------- grafik batang (SVG) ---------- */
const namaBulan = [
    'Jan',
    'Feb',
    'Mar',
    'Apr',
    'Mei',
    'Jun',
    'Jul',
    'Agu',
    'Sep',
    'Okt',
    'Nov',
    'Des',
];
const L = 54; // ruang label kiri
const T = 14;
const W = 640;
const H = 250;
const dasar = H - 28;
const tinggiArea = dasar - T;

// batas atas "bulat" supaya garis bantu rapi
const batasAtas = computed(() => {
    const maks = Math.max(...props.perBulan, 0);
    if (maks <= 0) return 1_000_000;
    const pangkat = 10 ** Math.floor(Math.log10(maks));
    const n = maks / pangkat;
    const langkah = n <= 1 ? 1 : n <= 2 ? 2 : n <= 5 ? 5 : 10;

    return langkah * pangkat;
});

const garis = computed(() =>
    [0, 0.25, 0.5, 0.75, 1].map((f) => ({
        y: dasar - f * tinggiArea,
        label: ringkas(batasAtas.value * f),
    })),
);

function ringkas(n: number) {
    if (n === 0) return '0';
    if (n >= 1_000_000) return `${+(n / 1_000_000).toFixed(2)} jt`;

    return `${+(n / 1000).toFixed(0)} rb`;
}

const lebarSlot = (W - L - 8) / 12;
const batang = computed(() =>
    props.perBulan.map((v, i) => {
        const h = (v / batasAtas.value) * tinggiArea;

        return {
            x: L + i * lebarSlot + lebarSlot * 0.2,
            w: lebarSlot * 0.6,
            y: dasar - h,
            h,
            v,
            bulan: namaBulan[i],
        };
    }),
);

/* ---------- donat status (SVG) ---------- */
const R = 54;
const KELILING = 2 * Math.PI * R;

const status = computed(() => [
    { nama: 'Lunas', jumlah: props.statusSiswa.Lunas, warna: '#16a34a' },
    { nama: 'Mencicil', jumlah: props.statusSiswa.Mencicil, warna: '#f59e0b' },
    {
        nama: 'Menunggak',
        jumlah: props.statusSiswa.Menunggak,
        warna: '#dc2626',
    },
]);

const totalStatus = computed(() =>
    status.value.reduce((a, s) => a + s.jumlah, 0),
);

const potongan = computed(() => {
    let geser = 0;

    return status.value.map((s) => {
        const panjang = totalStatus.value
            ? (s.jumlah / totalStatus.value) * KELILING
            : 0;
        const hasil = { ...s, panjang, geser };
        geser += panjang;

        return hasil;
    });
});
</script>

<template>
    <Head title="Dashboard" />

    <div class="space-y-4 p-4 text-sm">
        <!-- petak warna-warni -->
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatTile
                label="Jumlah Siswa"
                :value="jumlahSiswa"
                sub="yang ditagih SPP tahun ini"
                color="cyan"
                :icon="Users"
                href="/pembayaran"
                footer="Lihat pembayaran"
            />
            <StatTile
                label="Uang Masuk Bulan Ini"
                :value="rupiah(masukBulanIni)"
                color="green"
                :icon="Banknote"
                href="/riwayat"
                footer="Riwayat transaksi"
            />
            <StatTile
                label="Sedang Mencicil"
                :value="statusSiswa.Mencicil"
                sub="siswa"
                color="amber"
                :icon="CalendarClock"
                href="/cicilan"
                footer="Kelola cicilan"
            />
            <StatTile
                :label="`Tunggakan ${tahun}`"
                :value="rupiah(totalTunggakan)"
                :sub="`${jumlahPenunggak} siswa menunggak`"
                color="red"
                :icon="TriangleAlert"
                href="/laporan?status=Menunggak"
                footer="Lihat penunggak"
            />
        </div>

        <!-- realisasi -->
        <div class="rounded-xl border border-t-4 border-t-primary p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <b>Realisasi Pembayaran {{ tahun }}</b>
                <span class="text-muted-foreground"
                    >{{ rupiah(totalDibayar) }} dari
                    {{ rupiah(totalTagihan) }} ({{ persen }}%)</span
                >
            </div>
            <div class="mt-3 h-3 overflow-hidden rounded-full bg-muted">
                <div
                    class="h-full rounded-full bg-green-600 transition-all"
                    :style="{
                        width: Math.max(persen, persen > 0 ? 1 : 0) + '%',
                    }"
                />
            </div>
        </div>

        <!-- grafik -->
        <div class="grid gap-4 lg:grid-cols-3">
            <div
                class="rounded-xl border border-t-4 border-t-primary p-4 lg:col-span-2"
            >
                <b>Uang Masuk per Bulan {{ tahun }}</b>
                <svg
                    :viewBox="`0 0 ${W} ${H}`"
                    class="mt-3 w-full"
                    role="img"
                    aria-label="Grafik uang masuk per bulan"
                >
                    <g v-for="g in garis" :key="g.y">
                        <line
                            :x1="L"
                            :x2="W - 8"
                            :y1="g.y"
                            :y2="g.y"
                            stroke="currentColor"
                            stroke-opacity="0.12"
                        />
                        <text
                            :x="L - 8"
                            :y="g.y + 4"
                            text-anchor="end"
                            font-size="11"
                            fill="currentColor"
                            fill-opacity="0.6"
                        >
                            {{ g.label }}
                        </text>
                    </g>
                    <g v-for="b in batang" :key="b.bulan">
                        <rect
                            :x="b.x"
                            :y="b.v > 0 ? b.y : dasar - 2"
                            :width="b.w"
                            :height="b.v > 0 ? Math.max(b.h, 2) : 2"
                            rx="4"
                            :fill="b.v > 0 ? '#16a34a' : 'currentColor'"
                            :fill-opacity="b.v > 0 ? 1 : 0.1"
                        >
                            <title>{{ b.bulan }}: {{ rupiah(b.v) }}</title>
                        </rect>
                        <text
                            :x="b.x + b.w / 2"
                            :y="H - 8"
                            text-anchor="middle"
                            font-size="11"
                            fill="currentColor"
                            fill-opacity="0.65"
                        >
                            {{ b.bulan }}
                        </text>
                    </g>
                </svg>
            </div>

            <div class="rounded-xl border border-t-4 border-t-primary p-4">
                <b>Status Siswa</b>
                <div class="relative mx-auto mt-3 aspect-square w-44">
                    <svg viewBox="0 0 140 140" class="size-full -rotate-90">
                        <circle
                            cx="70"
                            cy="70"
                            :r="R"
                            fill="none"
                            stroke="currentColor"
                            stroke-opacity="0.1"
                            stroke-width="22"
                        />
                        <circle
                            v-for="p in potongan"
                            :key="p.nama"
                            cx="70"
                            cy="70"
                            :r="R"
                            fill="none"
                            :stroke="p.warna"
                            stroke-width="22"
                            :stroke-dasharray="`${p.panjang} ${KELILING - p.panjang}`"
                            :stroke-dashoffset="-p.geser"
                        >
                            <title>{{ p.nama }}: {{ p.jumlah }} siswa</title>
                        </circle>
                    </svg>
                    <div
                        class="absolute inset-0 flex flex-col items-center justify-center"
                    >
                        <span class="text-3xl font-bold">{{
                            totalStatus
                        }}</span>
                        <span class="text-xs text-muted-foreground">siswa</span>
                    </div>
                </div>
                <ul class="mt-4 space-y-1.5">
                    <li
                        v-for="s in status"
                        :key="s.nama"
                        class="flex items-center justify-between"
                    >
                        <span class="flex items-center gap-2"
                            ><span
                                class="size-3 rounded-full"
                                :style="{ background: s.warna }"
                            />
                            {{ s.nama }}</span
                        >
                        <b>{{ s.jumlah }}</b>
                    </li>
                </ul>
            </div>
        </div>

        <!-- daftar -->
        <div class="grid gap-4 lg:grid-cols-2">
            <div class="rounded-xl border border-t-4 border-t-red-600 p-4">
                <b>Tunggakan Terbesar</b>
                <p v-if="!penunggak.length" class="mt-3 text-muted-foreground">
                    Tidak ada siswa yang menunggak.
                </p>
                <ul v-else class="mt-2 divide-y">
                    <li
                        v-for="p in penunggak"
                        :key="p.id"
                        class="flex items-center justify-between py-2"
                    >
                        <span
                            >{{ p.nama }}
                            <span class="text-muted-foreground"
                                >({{ p.kelas }})</span
                            ></span
                        >
                        <b class="text-red-600">{{ rupiah(p.tunggakan) }}</b>
                    </li>
                </ul>
                <Link
                    href="/laporan?status=Menunggak"
                    class="mt-2 inline-block text-primary hover:underline"
                    >Lihat semua penunggak</Link
                >
            </div>

            <div class="rounded-xl border border-t-4 border-t-green-600 p-4">
                <b>Pembayaran Terbaru</b>
                <p v-if="!terbaru.length" class="mt-3 text-muted-foreground">
                    Belum ada pembayaran.
                </p>
                <ul v-else class="mt-2 divide-y">
                    <li
                        v-for="t in terbaru"
                        :key="t.id"
                        class="flex items-center justify-between py-2"
                    >
                        <span
                            >{{ t.siswa?.nama }}
                            <span class="text-muted-foreground"
                                >· {{ tanggal(t.tanggal_bayar) }}</span
                            ></span
                        >
                        <b class="text-green-600">{{ rupiah(t.jumlah) }}</b>
                    </li>
                </ul>
                <Link
                    href="/riwayat"
                    class="mt-2 inline-block text-primary hover:underline"
                    >Lihat semua transaksi</Link
                >
            </div>
        </div>
    </div>
</template>
