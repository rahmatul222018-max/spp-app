<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { CalendarClock, Search, Trash2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import KonfirmasiHapus from '@/components/KonfirmasiHapus.vue';
import Paginasi from '@/components/Paginasi.vue';
import SiswaPicker from '@/components/SiswaPicker.vue';
import StatTile from '@/components/StatTile.vue';
import { rupiah, tanggal } from '@/lib/format';

const props = defineProps<{ tahun: number; rencana: any[]; calon: any[] }>();

const tahunPilih = ref(props.tahun);

const hariIni = new Date().toISOString().slice(0, 10);

const form = useForm({
    siswa_id: '' as number | '',
    tahun: props.tahun,
    jumlah_termin: 3,
    mulai: hariIni,
    catatan: '',
});

const siswaPilih = computed(() =>
    props.calon.find((s) => s.id == form.siswa_id),
);

// pratinjau: nominal tiap termin (sama dengan hitungan di server)
const pratinjau = computed(() => {
    const s = siswaPilih.value;
    if (!s || !form.jumlah_termin) return null;

    let dasar = Math.floor(s.sisa / form.jumlah_termin);
    if (dasar >= 1000) dasar = Math.floor(dasar / 1000) * 1000;

    return { dasar, terakhir: s.sisa - dasar * (form.jumlah_termin - 1) };
});

function simpan() {
    form.tahun = props.tahun;
    form.post('/cicilan', {
        preserveScroll: true,
        onSuccess: () => form.reset('siswa_id', 'catatan'),
    });
}

function tampilkan() {
    router.get(`/cicilan?tahun=${tahunPilih.value}`);
}

/* ---------- ringkasan ---------- */
const jumlah = computed(() => ({
    berjalan: props.rencana.filter((r) => r.status === 'Berjalan').length,
    terlambat: props.rencana.filter((r) => r.status === 'Terlambat').length,
    selesai: props.rencana.filter((r) => r.status === 'Selesai').length,
    sisa: props.rencana.reduce((a, r) => a + r.sisa, 0),
}));

/* ---------- cari langsung + halaman (10 data per halaman) ---------- */
const cari = ref('');
const halaman = ref(1);
const perHalaman = 10;

const hasilCari = computed(() => {
    const k = cari.value.trim().toLowerCase();
    if (!k) return props.rencana;

    return props.rencana.filter((r) =>
        `${r.siswa.nama} ${r.siswa.nis} ${r.siswa.kelas} ${r.status}`
            .toLowerCase()
            .includes(k),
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

const warnaStatus: Record<string, string> = {
    Selesai: 'bg-green-100 text-green-700',
    Berjalan: 'bg-amber-100 text-amber-700',
    Terlambat: 'bg-red-100 text-red-700',
};

const warnaTermin: Record<string, string> = {
    Lunas: 'border-green-600 bg-green-600 text-white',
    Terlambat: 'border-red-600 bg-red-50 text-red-700',
    Belum: 'border-border bg-muted/40 text-muted-foreground',
};

/* ---------- hapus ---------- */
const hapus = ref<any | null>(null);
const menghapus = ref(false);

function konfirmasiHapus() {
    if (!hapus.value) return;
    menghapus.value = true;
    router.delete(`/cicilan/${hapus.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            menghapus.value = false;
            hapus.value = null;
        },
    });
}
</script>

<template>
    <Head title="Cicilan SPP" />

    <div class="space-y-4 p-4 text-sm">
        <div class="flex flex-wrap gap-2">
            <input
                v-model="tahunPilih"
                type="number"
                class="w-28 rounded-md border bg-transparent px-3 py-2"
            />
            <button class="rounded-md border px-4 py-2" @click="tampilkan">
                Tampilkan
            </button>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <StatTile
                label="Cicilan Berjalan"
                :value="jumlah.berjalan"
                color="amber"
                :icon="CalendarClock"
            />
            <StatTile
                label="Cicilan Terlambat"
                :value="jumlah.terlambat"
                color="red"
                :icon="CalendarClock"
            />
            <StatTile
                label="Cicilan Selesai"
                :value="jumlah.selesai"
                color="green"
                :icon="CalendarClock"
            />
            <StatTile
                label="Sisa yang Dicicil"
                :value="rupiah(jumlah.sisa)"
                color="cyan"
                :icon="CalendarClock"
            />
        </div>

        <form
            class="space-y-3 rounded-xl border border-t-4 border-t-primary p-4"
            @submit.prevent="simpan"
        >
            <b>Buat rencana cicilan (tahun {{ tahun }})</b>
            <div class="grid gap-3 md:grid-cols-3">
                <div>
                    <label>Siswa</label>
                    <SiswaPicker v-model="form.siswa_id" :siswas="calon" />
                </div>
                <div>
                    <label>Jumlah termin (2 - 12)</label>
                    <input
                        v-model.number="form.jumlah_termin"
                        type="number"
                        min="2"
                        max="12"
                        class="mt-1 w-full rounded-md border bg-transparent px-3 py-2"
                    />
                </div>
                <div>
                    <label>Jatuh tempo termin pertama</label>
                    <input
                        v-model="form.mulai"
                        type="date"
                        class="mt-1 w-full rounded-md border bg-transparent px-3 py-2"
                    />
                </div>
                <div class="md:col-span-3">
                    <label>Catatan (opsional)</label>
                    <input
                        v-model="form.catatan"
                        placeholder="Contoh: kesepakatan dengan orang tua"
                        class="mt-1 w-full rounded-md border bg-transparent px-3 py-2"
                    />
                </div>
            </div>

            <p
                v-if="siswaPilih && pratinjau"
                class="rounded-md bg-amber-50 p-3 text-amber-800"
            >
                Sisa tagihan <b>{{ rupiah(siswaPilih.sisa) }}</b> dibagi
                <b>{{ form.jumlah_termin }}</b> termin:
                <b>{{ rupiah(pratinjau.dasar) }}</b> per termin<template
                    v-if="pratinjau.terakhir !== pratinjau.dasar"
                    >, termin terakhir
                    {{ rupiah(pratinjau.terakhir) }}</template
                >. Jatuh tempo berikutnya tiap bulan pada tanggal yang sama.
            </p>
            <p v-else-if="!calon.length" class="text-muted-foreground">
                Tidak ada siswa yang bisa dibuatkan cicilan (semua sudah lunas
                atau sudah punya rencana).
            </p>

            <p
                v-for="(pesan, kunci) in form.errors"
                :key="kunci"
                class="text-red-600"
            >
                {{ pesan }}
            </p>

            <button
                :disabled="form.processing || !form.siswa_id"
                class="rounded-md bg-primary px-4 py-2 text-primary-foreground disabled:opacity-50"
            >
                Simpan Rencana Cicilan
            </button>
        </form>

        <div class="relative max-w-sm">
            <Search
                class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
            />
            <input
                v-model="cari"
                placeholder="Cari siswa, kelas, atau status..."
                class="w-full rounded-md border bg-transparent py-2 pr-3 pl-9"
            />
        </div>

        <div class="space-y-3">
            <p
                v-if="!tampil.length"
                class="rounded-xl border p-6 text-center text-muted-foreground"
            >
                Belum ada rencana cicilan untuk tahun {{ tahun }}.
            </p>

            <div
                v-for="r in tampil"
                :key="r.id"
                class="rounded-xl border border-t-4 p-4"
                :class="
                    r.status === 'Terlambat'
                        ? 'border-t-red-600'
                        : r.status === 'Selesai'
                          ? 'border-t-green-600'
                          : 'border-t-amber-500'
                "
            >
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <p class="text-base font-semibold">
                            {{ r.siswa.nama }}
                            <span class="font-normal text-muted-foreground"
                                >· {{ r.siswa.kelas }} · NIS
                                {{ r.siswa.nis }}</span
                            >
                        </p>
                        <p class="text-muted-foreground">
                            {{ r.jumlah_termin }} termin mulai
                            {{ tanggal(r.mulai)
                            }}<template v-if="r.dicatat_oleh">
                                · dibuat oleh {{ r.dicatat_oleh }}</template
                            >
                        </p>
                        <p v-if="r.catatan" class="text-muted-foreground">
                            Catatan: {{ r.catatan }}
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span
                            class="rounded-full px-2.5 py-0.5 text-xs font-medium"
                            :class="warnaStatus[r.status]"
                            >{{ r.status }}</span
                        >
                        <button
                            class="inline-flex size-8 items-center justify-center rounded-md border text-red-600 hover:bg-accent"
                            title="Hapus rencana"
                            @click="hapus = r"
                        >
                            <Trash2 class="size-4" />
                        </button>
                    </div>
                </div>

                <div class="mt-3 h-2.5 overflow-hidden rounded-full bg-muted">
                    <div
                        class="h-full rounded-full bg-green-600"
                        :style="{
                            width:
                                Math.round((r.terbayar / r.total) * 100) + '%',
                        }"
                    />
                </div>
                <p class="mt-1 text-muted-foreground">
                    Terbayar {{ rupiah(r.terbayar) }} dari
                    {{ rupiah(r.total) }} · sisa {{ rupiah(r.sisa) }}
                </p>

                <div
                    class="mt-3 grid gap-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6"
                >
                    <div
                        v-for="t in r.jadwal"
                        :key="t.ke"
                        class="rounded-lg border p-2 text-xs"
                        :class="warnaTermin[t.status]"
                    >
                        <p class="font-semibold">
                            Termin {{ t.ke }} · {{ t.status }}
                        </p>
                        <p>{{ rupiah(t.nominal) }}</p>
                        <p class="opacity-80">{{ tanggal(t.jatuh_tempo) }}</p>
                    </div>
                </div>
            </div>
        </div>

        <Paginasi
            :halaman="halamanAman"
            :terakhir="terakhir"
            :dari="dari"
            :sampai="sampai"
            :total="hasilCari.length"
            @pindah="(n) => (halaman = n)"
        />

        <KonfirmasiHapus
            :tampil="hapus !== null"
            judul="Hapus rencana cicilan?"
            :memproses="menghapus"
            @batal="hapus = null"
            @ya="konfirmasiHapus"
        >
            <p>
                Rencana cicilan <b>{{ hapus?.siswa.nama }}</b> akan dihapus.
                Pembayaran yang sudah dicatat tidak ikut terhapus.
            </p>
        </KonfirmasiHapus>
    </div>
</template>
