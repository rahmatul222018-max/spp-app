<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    Banknote,
    Eye,
    FileDown,
    GraduationCap,
    Pencil,
    Search,
    Trash2,
    Upload,
    UserPlus,
    Users,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import KonfirmasiHapus from '@/components/KonfirmasiHapus.vue';
import Paginasi from '@/components/Paginasi.vue';
import RiwayatModal from '@/components/RiwayatModal.vue';
import StatTile from '@/components/StatTile.vue';
import { rupiah } from '@/lib/format';

const props = defineProps<{
    siswas: any;
    q: string;
    angkatan?: number | null;
    daftarAngkatan: number[];
    ringkasan: {
        tahun: number;
        total: number;
        ditagih: number;
        baru: number;
        spp: number;
    };
    hasil_import?: any;
    hasil_hapus?: string | null;
}>();

const tahun = new Date().getFullYear();

const fields = [
    { key: 'nis', label: 'NIS' },
    { key: 'nama', label: 'Nama Siswa' },
    { key: 'kelas', label: 'Kelas' },
    { key: 'angkatan', label: 'Angkatan (Tahun Masuk)' },
    { key: 'nama_ortu', label: 'Nama Orang Tua' },
    { key: 'no_wa_ortu', label: 'No. WA Orang Tua' },
    { key: 'nominal_spp', label: 'SPP per Bulan (Rp)' },
] as const;

const form = useForm({
    nis: '',
    nama: '',
    kelas: '',
    angkatan: '',
    nama_ortu: '',
    no_wa_ortu: '',
    nominal_spp: '',
});

const editId = ref<number | null>(null);
const riwayatId = ref<number | null>(null);

/* ---------- pencarian langsung + filter angkatan ---------- */
const cari = ref(props.q ?? '');
const angkatanPilih = ref<number | ''>(props.angkatan ?? '');
let timer: ReturnType<typeof setTimeout>;

function muat(halaman = 1) {
    router.get(
        '/siswa',
        {
            q: cari.value || undefined,
            angkatan: angkatanPilih.value || undefined,
            page: halaman,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

watch(cari, () => {
    clearTimeout(timer);
    timer = setTimeout(() => muat(1), 300);
});

watch(angkatanPilih, () => muat(1));

// PDF daftar siswa mengikuti pencarian dan filter angkatan yang sedang aktif
const urlPdf = computed(() => {
    const p = new URLSearchParams();
    if (cari.value) p.set('q', cari.value);
    if (angkatanPilih.value) p.set('angkatan', String(angkatanPilih.value));
    const qs = p.toString();

    return '/siswa/pdf' + (qs ? `?${qs}` : '');
});

function pindah(halaman: number) {
    muat(halaman);
}

/* ---------- tambah / ubah / hapus ---------- */
function batal() {
    editId.value = null;
    form.reset();
    form.clearErrors();
}

function simpan() {
    const options = { preserveScroll: true, onSuccess: batal };

    if (editId.value) {
        form.put(`/siswa/${editId.value}`, options);
    } else {
        form.post('/siswa', options);
    }
}

function edit(siswa: any) {
    editId.value = siswa.id;
    form.clearErrors();
    fields.forEach((f) => (form[f.key] = String(siswa[f.key] ?? '')));
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function hapus(siswa: any) {
    if (confirm(`Hapus ${siswa.nama}? Riwayat pembayarannya ikut terhapus.`)) {
        router.delete(`/siswa/${siswa.id}`, {
            preserveScroll: true,
            onSuccess: batal,
        });
    }
}

/* ---------- hapus massal ---------- */
// siswa yang dicentang (bertahan walau pindah halaman): id -> nama
const pilihan = ref<Record<number, string>>({});
const jumlahPilihan = computed(() => Object.keys(pilihan.value).length);
const namaPilihan = computed(() => Object.values(pilihan.value));

const semuaHalamanDipilih = computed(
    () =>
        props.siswas.data.length > 0 &&
        props.siswas.data.every((s: any) => s.id in pilihan.value),
);

function centang(s: any) {
    if (s.id in pilihan.value) {
        delete pilihan.value[s.id];
    } else {
        pilihan.value[s.id] = s.nama;
    }
}

function centangHalaman() {
    const nyalakan = !semuaHalamanDipilih.value;

    props.siswas.data.forEach((s: any) => {
        if (nyalakan) pilihan.value[s.id] = s.nama;
        else delete pilihan.value[s.id];
    });
}

const modal = ref<'terpilih' | 'semua' | null>(null);
const menghapus = ref(false);

const opsiHapus = {
    preserveScroll: true,
    onStart: () => (menghapus.value = true),
    onFinish: () => (menghapus.value = false),
    onSuccess: () => {
        modal.value = null;
        pilihan.value = {};
        batal();
    },
};

function hapusTerpilih() {
    router.post(
        '/siswa/hapus-terpilih',
        { ids: Object.keys(pilihan.value).map(Number) },
        opsiHapus,
    );
}

function hapusSemua() {
    router.post('/siswa/hapus-semua', { konfirmasi: 'HAPUS SEMUA' }, opsiHapus);
}

/* ---------- import Excel ---------- */
const importForm = useForm<{ file: File | null }>({ file: null });
const inputFile = ref<HTMLInputElement | null>(null);

function pilihFile(e: Event) {
    const file = (e.target as HTMLInputElement).files?.[0];
    if (!file) return;

    importForm.file = file;
    importForm.post('/siswa/import', {
        forceFormData: true,
        preserveScroll: true,
        onFinish: () => {
            importForm.reset();
            if (inputFile.value) inputFile.value.value = '';
        },
    });
}
</script>

<template>
    <Head title="Data Siswa" />

    <div class="space-y-6 p-4">
        <!-- petak ringkasan -->
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatTile
                label="Total Siswa"
                :value="ringkasan.total"
                sub="semua angkatan"
                color="cyan"
                :icon="Users"
            />
            <StatTile
                :label="`Ditagih SPP ${ringkasan.tahun}`"
                :value="ringkasan.ditagih"
                sub="masih dalam masa belajar"
                color="green"
                :icon="GraduationCap"
            />
            <StatTile
                :label="`Siswa Baru ${ringkasan.tahun}`"
                :value="ringkasan.baru"
                :sub="`angkatan ${ringkasan.tahun}`"
                color="amber"
                :icon="UserPlus"
            />
            <StatTile
                label="SPP per Bulan"
                :value="rupiah(ringkasan.spp)"
                sub="total semua yang ditagih"
                color="blue"
                :icon="Banknote"
            />
        </div>

        <!-- Form tambah / ubah -->
        <form
            class="grid gap-3 rounded-xl border p-4 md:grid-cols-3"
            @submit.prevent="simpan"
        >
            <label v-for="f in fields" :key="f.key" class="text-sm">
                {{ f.label }}
                <input
                    v-model="form[f.key]"
                    :placeholder="
                        f.key === 'angkatan'
                            ? 'Contoh: 2024 (kosong = otomatis dari kelas)'
                            : ''
                    "
                    class="mt-1 w-full rounded-md border bg-transparent px-3 py-2"
                />
                <span v-if="form.errors[f.key]" class="text-red-600">{{
                    form.errors[f.key]
                }}</span>
            </label>

            <div class="flex gap-2 md:col-span-3">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="rounded-md bg-blue-600 px-4 py-2 text-white"
                >
                    {{ editId ? 'Simpan Perubahan' : 'Tambah Siswa' }}
                </button>
                <button
                    v-if="editId"
                    type="button"
                    class="rounded-md border px-4 py-2"
                    @click="batal"
                >
                    Batal
                </button>
            </div>
        </form>

        <!-- Import Excel -->
        <div class="space-y-3 rounded-xl border p-4 text-sm">
            <div class="flex flex-wrap items-center gap-3">
                <b>Import data siswa dari Excel</b>
                <a
                    :href="urlPdf"
                    target="_blank"
                    class="inline-flex items-center gap-1 rounded-md border px-3 py-1.5 hover:bg-accent"
                >
                    <FileDown class="size-4" /> Unduh PDF
                </a>
                <button
                    type="button"
                    :disabled="importForm.processing"
                    class="inline-flex items-center gap-1 rounded-md bg-blue-600 px-3 py-1.5 text-white"
                    @click="inputFile?.click()"
                >
                    <Upload class="size-4" />
                    {{
                        importForm.processing
                            ? 'Mengimpor...'
                            : 'Pilih file Excel'
                    }}
                </button>
                <input
                    ref="inputFile"
                    type="file"
                    accept=".xlsx,.xls,.csv"
                    class="hidden"
                    @change="pilihFile"
                />
            </div>

            <p class="text-muted-foreground">
                Pakai file Excel dengan kolom berurutan: NIS, Nama, Kelas, Nama
                Orang Tua, No. WA, SPP per Bulan, Angkatan, lalu pilih filenya.
                Kolom Angkatan boleh dikosongkan, nanti ditebak dari kelas. NIS
                yang sudah ada akan diperbarui datanya.
            </p>

            <p v-if="importForm.errors.file" class="text-red-600">
                {{ importForm.errors.file }}
            </p>

            <div v-if="hasil_import" class="rounded-md border p-3">
                <p class="text-green-600">
                    {{ hasil_import.berhasil }} siswa berhasil diimpor.
                </p>
                <template v-if="hasil_import.jumlah_gagal > 0">
                    <p class="text-red-600">
                        {{ hasil_import.jumlah_gagal }} baris dilewati:
                    </p>
                    <ul class="list-disc pl-5 text-red-600">
                        <li v-for="g in hasil_import.gagal" :key="g">
                            {{ g }}
                        </li>
                    </ul>
                </template>
            </div>
        </div>

        <!-- Tabel -->
        <div class="space-y-3">
            <p
                v-if="hasil_hapus"
                class="rounded-xl border border-green-600 p-3 text-sm text-green-700 dark:text-green-400"
            >
                ✔ {{ hasil_hapus }}
            </p>

            <div class="flex flex-wrap items-center gap-3">
                <div class="relative w-full max-w-sm">
                    <Search
                        class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <input
                        v-model="cari"
                        placeholder="Cari nama, NIS, kelas, atau orang tua..."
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

                <button
                    class="ml-auto inline-flex items-center gap-1 rounded-md border border-red-600 px-3 py-2 text-sm text-red-600 hover:bg-red-600 hover:text-white"
                    :disabled="siswas.total === 0 && !cari && !angkatanPilih"
                    @click="modal = 'semua'"
                >
                    <Trash2 class="size-4" /> Hapus semua data siswa
                </button>
            </div>

            <!-- muncul saat ada siswa yang dicentang -->
            <div
                v-if="jumlahPilihan > 0"
                class="flex flex-wrap items-center gap-3 rounded-xl border border-red-600 bg-red-50 p-3 text-sm text-red-700 dark:bg-red-950 dark:text-red-300"
            >
                <b>{{ jumlahPilihan }} siswa dipilih</b>
                <button
                    class="inline-flex items-center gap-1 rounded-md bg-red-600 px-3 py-1.5 text-white"
                    @click="modal = 'terpilih'"
                >
                    <Trash2 class="size-4" /> Hapus yang dipilih
                </button>
                <button
                    class="rounded-md border px-3 py-1.5"
                    @click="pilihan = {}"
                >
                    Batalkan pilihan
                </button>
            </div>

            <div class="overflow-x-auto rounded-xl border">
                <table class="w-full text-left text-sm">
                    <thead class="border-b">
                        <tr>
                            <th class="w-10 p-3">
                                <input
                                    type="checkbox"
                                    class="size-4 accent-[#2e8b00]"
                                    :checked="semuaHalamanDipilih"
                                    title="Pilih semua siswa di halaman ini"
                                    @change="centangHalaman"
                                />
                            </th>
                            <th class="p-3">No</th>
                            <th v-for="f in fields" :key="f.key" class="p-3">
                                {{ f.label }}
                            </th>
                            <th class="p-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="(s, i) in siswas.data"
                            :key="s.id"
                            class="border-b"
                            :class="{
                                'bg-red-50 dark:bg-red-950/40': s.id in pilihan,
                            }"
                        >
                            <td class="p-3">
                                <input
                                    type="checkbox"
                                    class="size-4 accent-[#2e8b00]"
                                    :checked="s.id in pilihan"
                                    @change="centang(s)"
                                />
                            </td>
                            <td class="p-3">{{ (siswas.from ?? 1) + i }}</td>
                            <td v-for="f in fields" :key="f.key" class="p-3">
                                {{
                                    f.key === 'nominal_spp'
                                        ? rupiah(s[f.key])
                                        : (s[f.key] ?? '-')
                                }}
                            </td>
                            <td class="p-3 whitespace-nowrap">
                                <div class="flex gap-1.5">
                                    <button
                                        class="inline-flex size-8 items-center justify-center rounded-md border text-primary hover:bg-accent"
                                        title="Riwayat pembayaran"
                                        aria-label="Riwayat pembayaran"
                                        @click="riwayatId = s.id"
                                    >
                                        <Eye class="size-4" />
                                    </button>
                                    <button
                                        class="inline-flex size-8 items-center justify-center rounded-md border text-blue-600 hover:bg-accent"
                                        title="Edit"
                                        aria-label="Edit"
                                        @click="edit(s)"
                                    >
                                        <Pencil class="size-4" />
                                    </button>
                                    <button
                                        class="inline-flex size-8 items-center justify-center rounded-md border text-red-600 hover:bg-accent"
                                        title="Hapus"
                                        aria-label="Hapus"
                                        @click="hapus(s)"
                                    >
                                        <Trash2 class="size-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="siswas.data.length === 0">
                            <td
                                :colspan="fields.length + 3"
                                class="p-6 text-center"
                            >
                                {{
                                    cari
                                        ? 'Siswa tidak ditemukan.'
                                        : 'Belum ada data siswa.'
                                }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Paginasi
                :halaman="siswas.current_page"
                :terakhir="siswas.last_page"
                :dari="siswas.from"
                :sampai="siswas.to"
                :total="siswas.total"
                @pindah="pindah"
            />
        </div>

        <RiwayatModal
            :siswa-id="riwayatId"
            :tahun="tahun"
            @tutup="riwayatId = null"
        />

        <!-- konfirmasi: hapus yang dipilih -->
        <KonfirmasiHapus
            :tampil="modal === 'terpilih'"
            :judul="`Hapus ${jumlahPilihan} siswa?`"
            :memproses="menghapus"
            label-ya="Ya, hapus yang dipilih"
            @batal="modal = null"
            @ya="hapusTerpilih"
        >
            <p>Siswa berikut akan dihapus:</p>
            <ul class="list-disc pl-5">
                <li v-for="n in namaPilihan.slice(0, 5)" :key="n">{{ n }}</li>
            </ul>
            <p v-if="namaPilihan.length > 5">
                dan {{ namaPilihan.length - 5 }} siswa lainnya.
            </p>
            <p class="text-red-600">
                Riwayat pembayaran dan keringanan mereka ikut terhapus dan tidak
                bisa dikembalikan.
            </p>
        </KonfirmasiHapus>

        <!-- konfirmasi: hapus semua (harus mengetik kata kunci) -->
        <KonfirmasiHapus
            :tampil="modal === 'semua'"
            judul="Hapus SELURUH data siswa?"
            kata-kunci="HAPUS SEMUA"
            :memproses="menghapus"
            label-ya="Hapus semua"
            @batal="modal = null"
            @ya="hapusSemua"
        >
            <p>
                Semua siswa akan dihapus,
                <b
                    >termasuk yang ada di halaman lain dan di luar hasil
                    pencarian</b
                >.
            </p>
            <p class="text-red-600">
                Seluruh riwayat pembayaran dan keringanan ikut terhapus dan
                tidak bisa dikembalikan. Salin dulu file
                <code>database\database.sqlite</code> sebagai cadangan.
            </p>
        </KonfirmasiHapus>
    </div>
</template>
