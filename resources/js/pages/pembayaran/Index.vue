<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import {
    CircleCheck,
    Eye,
    FileText,
    Hourglass,
    MessageCircle,
    Pencil,
    Receipt,
    Search,
    Send,
    Trash2,
    TriangleAlert,
    Wallet,
    X,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import Paginasi from '@/components/Paginasi.vue';
import RiwayatModal from '@/components/RiwayatModal.vue';
import StatTile from '@/components/StatTile.vue';
import { jam, rupiah, tanggal } from '@/lib/format';

const props = defineProps<{
    siswas: any[];
    tahun: number;
    wa_hasil?: { ok: boolean; pesan: string } | null;
}>();

const isAdmin = (usePage().props as any).auth.user.role === 'admin';

const tahunPilih = ref(props.tahun);
const idPilih = ref<number | null>(null);
const editId = ref<number | null>(null);
const riwayatId = ref<number | null>(null);
const kirimId = ref<number | null>(null);
const dipilih = computed(() =>
    props.siswas.find((s) => s.id === idPilih.value),
);
const hariIni = new Date().toLocaleDateString('en-CA');
const form = useForm({
    siswa_id: 0,
    tahun: props.tahun,
    jumlah: '',
    tanggal_bayar: hariIni,
    keterangan: '',
});

/* ---------- notifikasi hasil kirim WA ---------- */
const notif = ref<{ ok: boolean; pesan: string } | null>(null);
watch(
    () => props.wa_hasil,
    (nilai) => {
        if (nilai) notif.value = nilai;
    },
    { immediate: true },
);

/* ---------- cari + halaman (di browser, data sudah lengkap) ---------- */
const cari = ref('');
const angkatanPilih = ref<number | ''>('');
const halaman = ref(1);

const daftarAngkatan = computed(() =>
    [...new Set(props.siswas.map((s) => s.angkatan).filter((a) => a))].sort(
        (a, b) => b - a,
    ),
);
const perHalaman = 10;

// jumlah untuk petak warna (mengikuti pencarian dan filter angkatan)
const jumlah = computed(() => ({
    tagihan: hasilCari.value.reduce((a, s) => a + s.ringkasan.tagihan, 0),
    dibayar: hasilCari.value.reduce((a, s) => a + s.ringkasan.dibayar, 0),
    sisa: hasilCari.value.reduce((a, s) => a + s.ringkasan.sisa, 0),
    tunggakan: hasilCari.value.reduce((a, s) => a + s.ringkasan.tunggakan, 0),
}));

const hasilCari = computed(() => {
    const k = cari.value.trim().toLowerCase();

    return props.siswas.filter(
        (s) =>
            (!angkatanPilih.value || s.angkatan === angkatanPilih.value) &&
            (!k || `${s.nama} ${s.kelas} ${s.nis}`.toLowerCase().includes(k)),
    );
});

const terakhir = computed(() =>
    Math.max(1, Math.ceil(hasilCari.value.length / perHalaman)),
);
const tampil = computed(() =>
    hasilCari.value.slice(
        (halaman.value - 1) * perHalaman,
        halaman.value * perHalaman,
    ),
);
const dari = computed(() =>
    hasilCari.value.length ? (halaman.value - 1) * perHalaman + 1 : null,
);
const sampai = computed(() =>
    Math.min(halaman.value * perHalaman, hasilCari.value.length),
);

watch([cari, angkatanPilih], () => (halaman.value = 1));

/* ---------- form pembayaran ---------- */
function pilih(s: any) {
    idPilih.value = s.id;
    editId.value = null;
    form.reset();
    form.clearErrors();
}

function batal() {
    editId.value = null;
    form.reset();
    form.clearErrors();
}

function edit(p: any) {
    editId.value = p.id;
    form.clearErrors();
    form.jumlah = String(p.jumlah);
    form.tanggal_bayar = String(p.tanggal_bayar).slice(0, 10);
    form.keterangan = p.keterangan ?? '';
}

function simpan() {
    const opsi = { preserveScroll: true, onSuccess: batal };

    if (editId.value) {
        form.put(`/pembayaran/${editId.value}`, opsi);
        return;
    }

    form.siswa_id = idPilih.value!;
    form.tahun = props.tahun;
    form.post('/pembayaran', opsi);
}

function hapus(id: number) {
    if (confirm('Hapus catatan pembayaran ini?')) {
        router.delete(`/pembayaran/${id}`, { preserveScroll: true });
    }
}

/* ---------- kirim WA sekali klik (Fonnte) ---------- */
function kirimWa(s: any) {
    if (
        !confirm(
            `Kirim laporan SPP ${s.nama} ke WA ${s.nama_ortu} (${s.no_wa_ortu})?`,
        )
    )
        return;

    router.post(
        `/pembayaran/${s.id}/kirim-wa`,
        { tahun: props.tahun },
        {
            preserveScroll: true,
            onStart: () => (kirimId.value = s.id),
            onFinish: () => (kirimId.value = null),
        },
    );
}
</script>

<template>
    <Head title="Pembayaran SPP" />

    <div class="space-y-4 p-4">
        <div class="flex flex-wrap gap-2">
            <input
                v-model="tahunPilih"
                type="number"
                class="w-28 rounded-md border bg-transparent px-3 py-2"
            />
            <button
                class="rounded-md bg-blue-600 px-4 py-2 text-white"
                @click="router.get('/pembayaran', { tahun: tahunPilih })"
            >
                Tampilkan
            </button>
        </div>

        <p class="text-sm text-muted-foreground">
            Tahun {{ props.tahun }}: menampilkan siswa angkatan
            {{ props.tahun - 2 }} sampai {{ props.tahun }}
            (masa belajar 3 tahun). Siswa angkatan lain tidak ditagih SPP di
            tahun ini.
        </p>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatTile
                :label="`Total Tagihan ${props.tahun}`"
                :value="rupiah(jumlah.tagihan)"
                color="cyan"
                :icon="Receipt"
            />
            <StatTile
                label="Sudah Dibayar"
                :value="rupiah(jumlah.dibayar)"
                color="green"
                :icon="CircleCheck"
            />
            <StatTile
                label="Sisa Tagihan"
                :value="rupiah(jumlah.sisa)"
                color="amber"
                :icon="Hourglass"
            />
            <StatTile
                label="Tunggakan"
                :value="rupiah(jumlah.tunggakan)"
                color="red"
                :icon="TriangleAlert"
            />
        </div>

        <!-- hasil kirim WA -->
        <div
            v-if="notif"
            class="flex items-start justify-between gap-3 rounded-xl border p-3 text-sm"
            :class="
                notif.ok
                    ? 'border-green-600 text-green-700 dark:text-green-400'
                    : 'border-red-600 text-red-600'
            "
        >
            <span>{{ notif.ok ? '✔' : '✖' }} {{ notif.pesan }}</span>
            <button title="Tutup" @click="notif = null">
                <X class="size-4" />
            </button>
        </div>

        <!-- panel catat pembayaran -->
        <div v-if="dipilih" class="space-y-3 rounded-xl border p-4 text-sm">
            <div class="flex justify-between">
                <b
                    >{{ dipilih.nama }}, sisa
                    {{ rupiah(dipilih.ringkasan.sisa) }}</b
                >
                <button @click="idPilih = null">Tutup</button>
            </div>

            <p v-if="editId" class="text-amber-600">
                Mengubah catatan pembayaran
            </p>

            <form class="flex flex-wrap gap-2" @submit.prevent="simpan">
                <input
                    v-model="form.jumlah"
                    type="number"
                    placeholder="Jumlah bayar"
                    class="rounded-md border bg-transparent px-3 py-2"
                />
                <input
                    v-model="form.tanggal_bayar"
                    type="date"
                    class="rounded-md border bg-transparent px-3 py-2"
                />
                <input
                    v-model="form.keterangan"
                    placeholder="Keterangan (opsional)"
                    class="rounded-md border bg-transparent px-3 py-2"
                />
                <button
                    :disabled="form.processing"
                    class="rounded-md bg-blue-600 px-4 py-2 text-white"
                >
                    {{ editId ? 'Simpan Perubahan' : 'Simpan' }}
                </button>
                <button
                    v-if="editId"
                    type="button"
                    class="rounded-md border px-4 py-2"
                    @click="batal"
                >
                    Batal
                </button>
            </form>
            <p
                v-for="(pesan, kunci) in form.errors"
                :key="kunci"
                class="text-red-600"
            >
                {{ pesan }}
            </p>

            <div
                v-for="p in dipilih.pembayarans"
                :key="p.id"
                class="flex flex-wrap items-center gap-x-4 gap-y-1 border-t pt-2"
            >
                <span
                    >{{ tanggal(p.tanggal_bayar) }},
                    {{ jam(p.created_at) }}</span
                >
                <span>{{ rupiah(p.jumlah) }}</span>
                <span>{{ p.keterangan }}</span>
                <span class="text-muted-foreground"
                    >oleh {{ p.user?.name ?? '-' }}</span
                >
                <button
                    v-if="isAdmin"
                    class="inline-flex size-7 items-center justify-center rounded-md border text-blue-600 hover:bg-accent"
                    title="Edit"
                    @click="edit(p)"
                >
                    <Pencil class="size-3.5" />
                </button>
                <button
                    v-if="isAdmin"
                    class="inline-flex size-7 items-center justify-center rounded-md border text-red-600 hover:bg-accent"
                    title="Hapus"
                    @click="hapus(p.id)"
                >
                    <Trash2 class="size-3.5" />
                </button>
            </div>
        </div>

        <!-- cari -->
        <div class="flex flex-wrap items-center gap-3">
            <div class="relative w-full max-w-sm">
                <Search
                    class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                />
                <input
                    v-model="cari"
                    placeholder="Cari nama, NIS, atau kelas..."
                    class="w-full rounded-md border bg-transparent py-2 pr-3 pl-9 text-sm"
                />
            </div>

            <select
                v-model="angkatanPilih"
                class="rounded-md border bg-background px-3 py-2 text-sm"
            >
                <option value="">Semua angkatan</option>
                <option v-for="a in daftarAngkatan" :key="a" :value="a">
                    Angkatan {{ a }}
                </option>
            </select>
        </div>

        <!-- tabel -->
        <div class="overflow-x-auto rounded-xl border">
            <table class="w-full text-left text-sm">
                <thead class="border-b">
                    <tr>
                        <th class="p-3">Nama</th>
                        <th class="p-3">Kelas</th>
                        <th class="p-3">Angkatan</th>
                        <th class="p-3">Tagihan {{ props.tahun }}</th>
                        <th class="p-3">Dibayar</th>
                        <th class="p-3">Sisa</th>
                        <th class="p-3">Status</th>
                        <th class="p-3">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="s in tampil" :key="s.id" class="border-b">
                        <td class="p-3">{{ s.nama }}</td>
                        <td class="p-3">{{ s.kelas }}</td>
                        <td class="p-3">{{ s.angkatan ?? '-' }}</td>
                        <td class="p-3">
                            {{ rupiah(s.ringkasan.tagihan) }}
                            <span
                                v-if="s.ringkasan.potongan > 0"
                                class="block text-xs text-green-600"
                            >
                                Keringanan {{ rupiah(s.ringkasan.potongan) }}
                            </span>
                        </td>
                        <td class="p-3">{{ rupiah(s.ringkasan.dibayar) }}</td>
                        <td class="p-3">{{ rupiah(s.ringkasan.sisa) }}</td>
                        <td class="p-3">
                            <span
                                v-if="s.ringkasan.sisa === 0"
                                class="text-green-600"
                                >Lunas</span
                            >
                            <span
                                v-else-if="s.ringkasan.tunggakan > 0"
                                class="text-red-600"
                                >Menunggak
                                {{ rupiah(s.ringkasan.tunggakan) }}</span
                            >
                            <span
                                v-else-if="s.ringkasan.cicilan"
                                class="text-amber-600"
                            >
                                Mencicil, termin
                                {{ s.ringkasan.cicilan.lunas }}/{{
                                    s.ringkasan.cicilan.termin
                                }}
                            </span>
                            <span v-else class="text-amber-600"
                                >Mencicil, tidak menunggak</span
                            >
                        </td>
                        <td class="p-3 whitespace-nowrap">
                            <div class="flex gap-1.5">
                                <button
                                    class="inline-flex size-8 items-center justify-center rounded-md border text-primary hover:bg-accent"
                                    title="Catat pembayaran"
                                    aria-label="Catat pembayaran"
                                    @click="pilih(s)"
                                >
                                    <Wallet class="size-4" />
                                </button>
                                <button
                                    class="inline-flex size-8 items-center justify-center rounded-md border hover:bg-accent"
                                    title="Riwayat pembayaran"
                                    aria-label="Riwayat pembayaran"
                                    @click="riwayatId = s.id"
                                >
                                    <Eye class="size-4" />
                                </button>
                                <a
                                    :href="`/laporan/${s.id}?tahun=${props.tahun}`"
                                    target="_blank"
                                    class="inline-flex size-8 items-center justify-center rounded-md border text-green-600 hover:bg-accent"
                                    title="Buka laporan PDF"
                                    aria-label="Buka laporan PDF"
                                >
                                    <FileText class="size-4" />
                                </a>
                                <button
                                    :disabled="kirimId === s.id"
                                    class="inline-flex size-8 items-center justify-center rounded-md border text-emerald-600 hover:bg-accent disabled:opacity-50"
                                    title="Kirim laporan ke WA orang tua"
                                    aria-label="Kirim WA"
                                    @click="kirimWa(s)"
                                >
                                    <Send
                                        class="size-4"
                                        :class="{
                                            'animate-pulse': kirimId === s.id,
                                        }"
                                    />
                                </button>
                                <a
                                    :href="s.link_wa"
                                    target="_blank"
                                    class="inline-flex size-8 items-center justify-center rounded-md border text-muted-foreground hover:bg-accent"
                                    title="Cadangan: buka lewat WhatsApp Web (manual)"
                                    aria-label="Kirim manual lewat WhatsApp Web"
                                >
                                    <MessageCircle class="size-4" />
                                </a>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="tampil.length === 0">
                        <td colspan="8" class="p-6 text-center">
                            Siswa tidak ditemukan.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Paginasi
            :halaman="halaman"
            :terakhir="terakhir"
            :dari="dari"
            :sampai="sampai"
            :total="hasilCari.length"
            @pindah="(n) => (halaman = n)"
        />

        <RiwayatModal
            :siswa-id="riwayatId"
            :tahun="props.tahun"
            @tutup="riwayatId = null"
        />
    </div>
</template>
