<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
    CircleCheck,
    FileText,
    Hourglass,
    Receipt,
    Search,
    TriangleAlert,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import Paginasi from '@/components/Paginasi.vue';
import StatTile from '@/components/StatTile.vue';

const props = defineProps<{
    tahun: number;
    kelas: string;
    status: string;
    daftarKelas: string[];
    baris: any[];
    total: {
        tagihan: number;
        dibayar: number;
        sisa: number;
        tunggakan: number;
    };
}>();

const tahunPilih = ref(props.tahun);
const kelasPilih = ref(props.kelas);
const statusPilih = ref(props.status);

const rupiah = (n: number) => 'Rp ' + n.toLocaleString('id-ID');

function buatQuery(tahun: number, kelas: string, status: string) {
    const p = new URLSearchParams({ tahun: String(tahun) });
    if (kelas) p.set('kelas', kelas);
    if (status) p.set('status', status);

    return p.toString();
}

function tampilkan() {
    router.get(
        `/laporan?${buatQuery(tahunPilih.value, kelasPilih.value, statusPilih.value)}`,
    );
}

const urlPdf = computed(
    () => `/laporan/rekap?${buatQuery(props.tahun, props.kelas, props.status)}`,
);

/* ---------- cari langsung + halaman (10 data per halaman) ---------- */
const cari = ref('');
const halaman = ref(1);
const perHalaman = 10;

const hasilCari = computed(() => {
    const k = cari.value.trim().toLowerCase();
    if (!k) return props.baris;

    return props.baris.filter((b) =>
        `${b.nama} ${b.nis} ${b.kelas} ${b.status}`.toLowerCase().includes(k),
    );
});

const terakhir = computed(() =>
    Math.max(1, Math.ceil(hasilCari.value.length / perHalaman)),
);
const halamanAman = computed(() => Math.min(halaman.value, terakhir.value));
const tampil = computed(() =>
    hasilCari.value.slice(
        (halamanAman.value - 1) * perHalaman,
        halamanAman.value * perHalaman,
    ),
);
const dari = computed(() =>
    hasilCari.value.length ? (halamanAman.value - 1) * perHalaman + 1 : null,
);
const sampai = computed(() =>
    Math.min(halamanAman.value * perHalaman, hasilCari.value.length),
);

watch(cari, () => (halaman.value = 1));

const warna: Record<string, string> = {
    Lunas: 'text-green-600',
    Menunggak: 'text-red-600',
    Mencicil: 'text-amber-600',
};
</script>

<template>
    <Head title="Laporan SPP" />

    <div class="space-y-4 p-4 text-sm">
        <div class="flex flex-wrap items-end gap-2">
            <input
                v-model="tahunPilih"
                type="number"
                class="w-28 rounded-md border bg-transparent px-3 py-2"
            />
            <select
                v-model="kelasPilih"
                class="rounded-md border bg-background px-3 py-2"
            >
                <option value="">Semua kelas</option>
                <option v-for="k in daftarKelas" :key="k" :value="k">
                    {{ k }}
                </option>
            </select>
            <select
                v-model="statusPilih"
                class="rounded-md border bg-background px-3 py-2"
            >
                <option value="">Semua status</option>
                <option value="Lunas">Lunas</option>
                <option value="Mencicil">Mencicil</option>
                <option value="Menunggak">Menunggak</option>
            </select>
            <button
                class="rounded-md bg-blue-600 px-4 py-2 text-white"
                @click="tampilkan"
            >
                Tampilkan
            </button>
            <a
                :href="urlPdf"
                target="_blank"
                class="rounded-md border px-4 py-2"
                >Cetak Rekap PDF</a
            >
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <StatTile
                label="Total Tagihan"
                :value="rupiah(total.tagihan)"
                color="cyan"
                :icon="Receipt"
            />
            <StatTile
                label="Sudah Dibayar"
                :value="rupiah(total.dibayar)"
                color="green"
                :icon="CircleCheck"
            />
            <StatTile
                label="Sisa"
                :value="rupiah(total.sisa)"
                color="amber"
                :icon="Hourglass"
            />
            <StatTile
                label="Tunggakan"
                :value="rupiah(total.tunggakan)"
                color="red"
                :icon="TriangleAlert"
            />
        </div>

        <div class="relative max-w-sm">
            <Search
                class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
            />
            <input
                v-model="cari"
                placeholder="Cari nama, NIS, kelas, atau status..."
                class="w-full rounded-md border bg-transparent py-2 pr-3 pl-9"
            />
        </div>

        <div class="overflow-x-auto rounded-xl border">
            <table class="w-full text-left">
                <thead class="border-b">
                    <tr>
                        <th class="p-3">No</th>
                        <th class="p-3">NIS</th>
                        <th class="p-3">Nama</th>
                        <th class="p-3">Kelas</th>
                        <th class="p-3">Tagihan</th>
                        <th class="p-3">Dibayar</th>
                        <th class="p-3">Sisa</th>
                        <th class="p-3">Tunggakan</th>
                        <th class="p-3">Status</th>
                        <th class="p-3">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(b, i) in tampil" :key="b.id" class="border-b">
                        <td class="p-3">
                            {{ (halamanAman - 1) * perHalaman + i + 1 }}
                        </td>
                        <td class="p-3">{{ b.nis }}</td>
                        <td class="p-3">{{ b.nama }}</td>
                        <td class="p-3">{{ b.kelas }}</td>
                        <td class="p-3">{{ rupiah(b.tagihan) }}</td>
                        <td class="p-3">{{ rupiah(b.dibayar) }}</td>
                        <td class="p-3">{{ rupiah(b.sisa) }}</td>
                        <td class="p-3">{{ rupiah(b.tunggakan) }}</td>
                        <td class="p-3" :class="warna[b.status]">
                            {{ b.status }}
                        </td>
                        <td class="p-3">
                            <a
                                :href="`/laporan/${b.id}?tahun=${props.tahun}`"
                                target="_blank"
                                class="inline-flex size-8 items-center justify-center rounded-md border text-green-600 hover:bg-accent"
                                title="Buka laporan PDF"
                                aria-label="Buka laporan PDF"
                            >
                                <FileText class="size-4" />
                            </a>
                        </td>
                    </tr>
                    <tr v-if="tampil.length === 0">
                        <td colspan="10" class="p-6 text-center">
                            {{
                                cari
                                    ? 'Data tidak ditemukan.'
                                    : 'Tidak ada data.'
                            }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Paginasi
            :halaman="halamanAman"
            :terakhir="terakhir"
            :dari="dari"
            :sampai="sampai"
            :total="hasilCari.length"
            @pindah="(n) => (halaman = n)"
        />
    </div>
</template>
