<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    tahun: number;
    jumlahSiswa: number;
    masukBulanIni: number;
    totalTunggakan: number;
    jumlahPenunggak: number;
    totalTagihan: number;
    totalDibayar: number;
    perBulan: number[];
    statusSiswa: Record<string, number>;
    penunggak: any[];
    terbaru: any[];
}>();

const rupiah = (n: number) => 'Rp ' + n.toLocaleString('id-ID');

const ringkas = (n: number) =>
    n >= 1_000_000
        ? n / 1_000_000 + ' jt'
        : n >= 1000
          ? Math.round(n / 1000) + ' rb'
          : String(n);

const bulanSingkat = [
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

// ---------- grafik batang ----------
const maks = computed(() => Math.max(...props.perBulan, 1));

const batang = computed(() =>
    props.perBulan.map((v, i) => {
        const h = (v / maks.value) * 170;

        return { x: 55 + i * 44, y: 200 - h, h, v, label: bulanSingkat[i] };
    }),
);

// ---------- progres ----------
const persen = computed(() =>
    props.totalTagihan > 0
        ? Math.min(
              100,
              Math.round((props.totalDibayar / props.totalTagihan) * 100),
          )
        : 0,
);

// ---------- donat ----------
const warnaStatus: Record<string, string> = {
    Lunas: '#16a34a',
    Mencicil: '#2563eb',
    Menunggak: '#dc2626',
};

const R = 40;
const C = 2 * Math.PI * R;

const totalSiswa = computed(() =>
    Object.values(props.statusSiswa).reduce((a, b) => a + b, 0),
);

const irisan = computed(() => {
    let terpakai = 0;

    return Object.entries(props.statusSiswa)
        .filter(([, v]) => v > 0)
        .map(([label, v]) => {
            const panjang = totalSiswa.value ? (v / totalSiswa.value) * C : 0;
            const item = {
                label,
                v,
                warna: warnaStatus[label],
                dash: `${panjang} ${C - panjang}`,
                offset: -terpakai,
            };
            terpakai += panjang;

            return item;
        });
});
</script>

<template>
    <Head title="Dashboard" />

    <div class="space-y-4 p-4">
        <div class="grid gap-4 md:grid-cols-3">
            <div class="rounded-xl border p-4">
                <p class="text-sm">Jumlah Siswa</p>
                <p class="text-2xl font-bold">{{ jumlahSiswa }}</p>
            </div>
            <div class="rounded-xl border p-4">
                <p class="text-sm">Uang Masuk Bulan Ini</p>
                <p class="text-2xl font-bold text-green-600">
                    {{ rupiah(masukBulanIni) }}
                </p>
            </div>
            <div class="rounded-xl border p-4">
                <p class="text-sm">
                    Tunggakan {{ tahun }} ({{ jumlahPenunggak }} siswa)
                </p>
                <p class="text-2xl font-bold text-red-600">
                    {{ rupiah(totalTunggakan) }}
                </p>
            </div>
        </div>

        <div class="rounded-xl border p-4 text-sm">
            <div class="mb-2 flex justify-between">
                <span class="font-semibold"
                    >Realisasi Pembayaran {{ tahun }}</span
                >
                <span
                    >{{ rupiah(totalDibayar) }} dari
                    {{ rupiah(totalTagihan) }} ({{ persen }}%)</span
                >
            </div>
            <div class="h-4 w-full overflow-hidden rounded-full bg-gray-500/20">
                <div
                    class="h-full rounded-full bg-green-600"
                    :style="{ width: persen + '%' }"
                ></div>
            </div>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
            <div class="rounded-xl border p-4 md:col-span-2">
                <h2 class="mb-2 text-sm font-semibold">
                    Uang Masuk per Bulan {{ tahun }}
                </h2>
                <svg
                    viewBox="0 0 600 230"
                    class="w-full"
                    role="img"
                    aria-label="Grafik uang masuk per bulan"
                >
                    <g font-size="11" fill="currentColor">
                        <line
                            x1="50"
                            x2="590"
                            y1="200"
                            y2="200"
                            stroke="currentColor"
                            opacity="0.3"
                        />
                        <line
                            x1="50"
                            x2="590"
                            y1="115"
                            y2="115"
                            stroke="currentColor"
                            opacity="0.12"
                        />
                        <line
                            x1="50"
                            x2="590"
                            y1="30"
                            y2="30"
                            stroke="currentColor"
                            opacity="0.12"
                        />
                        <text x="45" y="204" text-anchor="end">0</text>
                        <text x="45" y="119" text-anchor="end">
                            {{ ringkas(maks / 2) }}
                        </text>
                        <text x="45" y="34" text-anchor="end">
                            {{ ringkas(maks) }}
                        </text>

                        <g v-for="b in batang" :key="b.label">
                            <rect
                                :x="b.x"
                                :y="b.y"
                                width="28"
                                :height="b.h"
                                rx="3"
                                fill="#2563eb"
                            >
                                <title>{{ b.label }}: {{ rupiah(b.v) }}</title>
                            </rect>
                            <text :x="b.x + 14" y="218" text-anchor="middle">
                                {{ b.label }}
                            </text>
                        </g>
                    </g>
                </svg>
            </div>

            <div class="rounded-xl border p-4">
                <h2 class="mb-2 text-sm font-semibold">Status Siswa</h2>
                <svg
                    viewBox="0 0 120 120"
                    class="mx-auto w-40"
                    role="img"
                    aria-label="Grafik status siswa"
                >
                    <circle
                        cx="60"
                        cy="60"
                        :r="R"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="16"
                        opacity="0.1"
                    />
                    <g transform="rotate(-90 60 60)">
                        <circle
                            v-for="i in irisan"
                            :key="i.label"
                            cx="60"
                            cy="60"
                            :r="R"
                            fill="none"
                            :stroke="i.warna"
                            stroke-width="16"
                            :stroke-dasharray="i.dash"
                            :stroke-dashoffset="i.offset"
                        />
                    </g>
                    <text
                        x="60"
                        y="58"
                        text-anchor="middle"
                        font-size="18"
                        font-weight="bold"
                        fill="currentColor"
                    >
                        {{ totalSiswa }}
                    </text>
                    <text
                        x="60"
                        y="72"
                        text-anchor="middle"
                        font-size="8"
                        fill="currentColor"
                    >
                        siswa
                    </text>
                </svg>

                <div class="mt-3 space-y-1 text-sm">
                    <div
                        v-for="(jumlah, label) in statusSiswa"
                        :key="label"
                        class="flex items-center justify-between"
                    >
                        <span class="flex items-center gap-2">
                            <span
                                class="inline-block h-3 w-3 rounded-full"
                                :style="{ background: warnaStatus[label] }"
                            ></span>
                            {{ label }}
                        </span>
                        <span>{{ jumlah }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid gap-4 text-sm md:grid-cols-2">
            <div class="rounded-xl border p-4">
                <h2 class="mb-2 font-semibold">Tunggakan Terbesar</h2>
                <div
                    v-for="s in penunggak"
                    :key="s.id"
                    class="flex justify-between border-t py-2"
                >
                    <span>{{ s.nama }} ({{ s.kelas }})</span>
                    <span class="text-red-600">{{ rupiah(s.tunggakan) }}</span>
                </div>
                <p v-if="penunggak.length === 0">Tidak ada tunggakan.</p>
            </div>
            <div class="rounded-xl border p-4">
                <h2 class="mb-2 font-semibold">Pembayaran Terbaru</h2>
                <div
                    v-for="p in terbaru"
                    :key="p.id"
                    class="flex justify-between border-t py-2"
                >
                    <span>{{ p.siswa.nama }}, {{ p.tanggal_bayar }}</span>
                    <span class="text-green-600">{{ rupiah(p.jumlah) }}</span>
                </div>
                <p v-if="terbaru.length === 0">Belum ada pembayaran.</p>
            </div>
        </div>
    </div>
</template>
