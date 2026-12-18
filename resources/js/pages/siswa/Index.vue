<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Download, Eye, Pencil, Search, Trash2, Upload } from '@lucide/vue';
import { ref, watch } from 'vue';
import Paginasi from '@/components/Paginasi.vue';
import RiwayatModal from '@/components/RiwayatModal.vue';
import { rupiah } from '@/lib/format';

const props = defineProps<{ siswas: any; q: string; hasil_import?: any }>();

const tahun = new Date().getFullYear();

const fields = [
    { key: 'nis', label: 'NIS' },
    { key: 'nama', label: 'Nama Siswa' },
    { key: 'kelas', label: 'Kelas' },
    { key: 'nama_ortu', label: 'Nama Orang Tua' },
    { key: 'no_wa_ortu', label: 'No. WA Orang Tua' },
    { key: 'nominal_spp', label: 'SPP per Bulan (Rp)' },
] as const;

const form = useForm({
    nis: '',
    nama: '',
    kelas: '',
    nama_ortu: '',
    no_wa_ortu: '',
    nominal_spp: '',
});

const editId = ref<number | null>(null);
const riwayatId = ref<number | null>(null);

/* ---------- pencarian langsung ---------- */
const cari = ref(props.q ?? '');
let timer: ReturnType<typeof setTimeout>;

watch(cari, (nilai) => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        router.get('/siswa', { q: nilai }, { preserveState: true, preserveScroll: true, replace: true });
    }, 300);
});

function pindah(halaman: number) {
    router.get('/siswa', { q: cari.value, page: halaman }, { preserveState: true, preserveScroll: true });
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
    fields.forEach((f) => (form[f.key] = String(siswa[f.key])));
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function hapus(siswa: any) {
    if (confirm(`Hapus ${siswa.nama}? Riwayat pembayarannya ikut terhapus.`)) {
        router.delete(`/siswa/${siswa.id}`, { preserveScroll: true, onSuccess: batal });
    }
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
        <!-- Form tambah / ubah -->
        <form class="grid gap-3 rounded-xl border p-4 md:grid-cols-3" @submit.prevent="simpan">
            <label v-for="f in fields" :key="f.key" class="text-sm">
                {{ f.label }}
                <input v-model="form[f.key]" class="mt-1 w-full rounded-md border bg-transparent px-3 py-2" />
                <span v-if="form.errors[f.key]" class="text-red-600">{{ form.errors[f.key] }}</span>
            </label>

            <div class="flex gap-2 md:col-span-3">
                <button type="submit" :disabled="form.processing" class="rounded-md bg-blue-600 px-4 py-2 text-white">
                    {{ editId ? 'Simpan Perubahan' : 'Tambah Siswa' }}
                </button>
                <button v-if="editId" type="button" class="rounded-md border px-4 py-2" @click="batal">Batal</button>
            </div>
        </form>

        <!-- Import Excel -->
        <div class="space-y-3 rounded-xl border p-4 text-sm">
            <div class="flex flex-wrap items-center gap-3">
                <b>Import data siswa dari Excel</b>
                <a href="/siswa/template" class="inline-flex items-center gap-1 rounded-md border px-3 py-1.5 hover:bg-accent">
                    <Download class="size-4" /> Unduh template
                </a>
                <button
                    type="button"
                    :disabled="importForm.processing"
                    class="inline-flex items-center gap-1 rounded-md bg-blue-600 px-3 py-1.5 text-white"
                    @click="inputFile?.click()"
                >
                    <Upload class="size-4" /> {{ importForm.processing ? 'Mengimpor...' : 'Pilih file Excel' }}
                </button>
                <input ref="inputFile" type="file" accept=".xlsx,.xls,.csv" class="hidden" @change="pilihFile" />
            </div>

            <p class="text-muted-foreground">
                Isi template (kolom: NIS, Nama, Kelas, Nama Orang Tua, No. WA, SPP per Bulan), lalu pilih filenya.
                NIS yang sudah ada akan diperbarui datanya.
            </p>

            <p v-if="importForm.errors.file" class="text-red-600">{{ importForm.errors.file }}</p>

            <div v-if="hasil_import" class="rounded-md border p-3">
                <p class="text-green-600">{{ hasil_import.berhasil }} siswa berhasil diimpor.</p>
                <template v-if="hasil_import.jumlah_gagal > 0">
                    <p class="text-red-600">{{ hasil_import.jumlah_gagal }} baris dilewati:</p>
                    <ul class="list-disc pl-5 text-red-600">
                        <li v-for="g in hasil_import.gagal" :key="g">{{ g }}</li>
                    </ul>
                </template>
            </div>
        </div>

        <!-- Tabel -->
        <div class="space-y-3">
            <div class="relative max-w-sm">
                <Search class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                <input
                    v-model="cari"
                    placeholder="Cari nama, NIS, kelas, atau orang tua..."
                    class="w-full rounded-md border bg-transparent py-2 pr-3 pl-9 text-sm"
                />
            </div>

            <div class="overflow-x-auto rounded-xl border">
                <table class="w-full text-left text-sm">
                    <thead class="border-b">
                        <tr>
                            <th class="p-3">No</th>
                            <th v-for="f in fields" :key="f.key" class="p-3">{{ f.label }}</th>
                            <th class="p-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(s, i) in siswas.data" :key="s.id" class="border-b">
                            <td class="p-3">{{ (siswas.from ?? 1) + i }}</td>
                            <td v-for="f in fields" :key="f.key" class="p-3">
                                {{ f.key === 'nominal_spp' ? rupiah(s[f.key]) : s[f.key] }}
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
                            <td :colspan="fields.length + 2" class="p-6 text-center">
                                {{ cari ? 'Siswa tidak ditemukan.' : 'Belum ada data siswa.' }}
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

        <RiwayatModal :siswa-id="riwayatId" :tahun="tahun" @tutup="riwayatId = null" />
    </div>
</template>
