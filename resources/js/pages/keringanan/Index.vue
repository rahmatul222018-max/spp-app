<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    Building2,
    Landmark,
    Pencil,
    Search,
    Trash2,
    TrendingDown,
    Users,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import Paginasi from '@/components/Paginasi.vue';
import SiswaPicker from '@/components/SiswaPicker.vue';
import StatTile from '@/components/StatTile.vue';

const props = defineProps<{
    tahun: number;
    keringanans: any[];
    siswas: any[];
}>();

const tahunPilih = ref(props.tahun);
const editId = ref<number | null>(null);

const form = useForm<Record<string, any>>({
    siswa_id: '',
    tahun: props.tahun,
    kategori: 'beasiswa_pemerintah',
    nama: '',
    sumber: 'pemerintah',
    tipe: 'persen',
    nilai: '',
    desil: '',
    keterangan: '',
});

const namaKategori: Record<string, string> = {
    beasiswa_pemerintah: 'Beasiswa Pemerintah',
    prestasi: 'Prestasi',
    tidak_mampu: 'Siswa Tidak Mampu',
    lainnya: 'Lainnya',
};

const contohNama: Record<string, string> = {
    beasiswa_pemerintah: 'Contoh: PIP / KIP / beasiswa daerah',
    prestasi: 'Contoh: Juara 1 kelas, Juara umum, Lomba internasional',
    tidak_mampu: 'Contoh: Keringanan siswa tidak mampu',
    lainnya: 'Nama keringanan',
};

const rupiah = (n: number) => 'Rp ' + n.toLocaleString('id-ID');

// sumber otomatis menyesuaikan kategori (tetap bisa diubah manual)
watch(
    () => form.kategori,
    (k) => {
        if (editId.value) return;
        form.sumber =
            k === 'prestasi' || k === 'lainnya' ? 'sekolah' : 'pemerintah';
    },
);

const siswaPilih = computed(() =>
    props.siswas.find((s) => s.id == form.siswa_id),
);

const preview = computed(() => {
    const s = siswaPilih.value;
    const n = Number(form.nilai);
    if (!s || !n) return null;

    const potong = Math.min(
        form.tipe === 'persen' ? Math.floor((s.nominal_spp * n) / 100) : n,
        s.nominal_spp,
    );

    return { potong, bayar: s.nominal_spp - potong };
});

/* ---------- petak ringkasan ---------- */
const ringkasan = computed(() => ({
    penerima: new Set(props.keringanans.map((k) => k.siswa_id ?? k.siswa?.id))
        .size,
    pemerintah: props.keringanans.filter((k) => k.sumber === 'pemerintah')
        .length,
    sekolah: props.keringanans.filter((k) => k.sumber !== 'pemerintah').length,
    potongan: props.keringanans.reduce(
        (a, k) => a + Number(k.potongan_bulan ?? 0),
        0,
    ),
}));

/* ---------- cari langsung + halaman (10 data per halaman) ---------- */
const cari = ref('');
const halaman = ref(1);
const perHalaman = 10;

const hasilCari = computed(() => {
    const kata = cari.value.trim().toLowerCase();
    if (!kata) return props.keringanans;

    return props.keringanans.filter((k) =>
        [
            k.siswa?.nama,
            k.siswa?.kelas,
            namaKategori[k.kategori],
            k.nama,
            k.sumber === 'pemerintah' ? 'pemerintah' : 'sekolah',
            k.keterangan,
        ]
            .join(' ')
            .toLowerCase()
            .includes(kata),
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

function batal() {
    editId.value = null;
    form.reset();
    form.clearErrors();
}

function simpan() {
    const opsi = { preserveScroll: true, onSuccess: batal };

    if (editId.value) {
        form.put(`/keringanan/${editId.value}`, opsi);
        return;
    }

    form.tahun = props.tahun;
    form.post('/keringanan', opsi);
}

function edit(k: any) {
    editId.value = k.id;
    form.clearErrors();
    form.siswa_id = k.siswa_id;
    form.tahun = k.tahun;
    form.kategori = k.kategori;
    form.nama = k.nama;
    form.sumber = k.sumber;
    form.tipe = k.tipe;
    form.nilai = String(k.nilai);
    form.desil = k.desil ?? '';
    form.keterangan = k.keterangan ?? '';
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function hapus(k: any) {
    if (confirm(`Hapus keringanan "${k.nama}" milik ${k.siswa.nama}?`)) {
        router.delete(`/keringanan/${k.id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Keringanan SPP" />

    <div class="space-y-4 p-4 text-sm">
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatTile
                label="Siswa Penerima"
                :value="ringkasan.penerima"
                :sub="`keringanan tahun ${tahun}`"
                color="cyan"
                :icon="Users"
            />
            <StatTile
                label="Ditanggung Pemerintah"
                :value="ringkasan.pemerintah"
                sub="KIP, PIP, beasiswa daerah"
                color="green"
                :icon="Landmark"
            />
            <StatTile
                label="Ditanggung Sekolah"
                :value="ringkasan.sekolah"
                sub="prestasi dan lainnya"
                color="amber"
                :icon="Building2"
            />
            <StatTile
                label="Total Potongan / Bulan"
                :value="rupiah(ringkasan.potongan)"
                color="red"
                :icon="TrendingDown"
            />
        </div>

        <div class="flex gap-2">
            <input
                v-model="tahunPilih"
                type="number"
                class="w-28 rounded-md border bg-transparent px-3 py-2"
            />
            <button
                class="rounded-md border px-4 py-2"
                @click="router.get('/keringanan', { tahun: tahunPilih })"
            >
                Tampilkan
            </button>
        </div>

        <form
            class="grid gap-3 rounded-xl border p-4 md:grid-cols-3"
            @submit.prevent="simpan"
        >
            <p class="font-semibold md:col-span-3">
                {{ editId ? 'Ubah keringanan' : 'Tambah keringanan' }} (tahun
                {{ editId ? form.tahun : props.tahun }})
            </p>

            <div>
                Siswa
                <SiswaPicker v-model="form.siswa_id" :siswas="siswas" />
            </div>

            <label>
                Kategori
                <select
                    v-model="form.kategori"
                    class="mt-1 w-full rounded-md border bg-background px-3 py-2"
                >
                    <option
                        v-for="(label, kunci) in namaKategori"
                        :key="kunci"
                        :value="kunci"
                    >
                        {{ label }}
                    </option>
                </select>
            </label>

            <label>
                Nama keringanan
                <input
                    v-model="form.nama"
                    :placeholder="contohNama[form.kategori]"
                    class="mt-1 w-full rounded-md border bg-transparent px-3 py-2"
                />
            </label>

            <label>
                Sumber dana
                <select
                    v-model="form.sumber"
                    class="mt-1 w-full rounded-md border bg-background px-3 py-2"
                >
                    <option value="pemerintah">Ditanggung pemerintah</option>
                    <option value="sekolah">Potongan sekolah</option>
                </select>
            </label>

            <label>
                Tipe potongan
                <select
                    v-model="form.tipe"
                    class="mt-1 w-full rounded-md border bg-background px-3 py-2"
                >
                    <option value="persen">Persen (%) dari SPP</option>
                    <option value="nominal">Nominal (Rp) per bulan</option>
                </select>
            </label>

            <label>
                {{
                    form.tipe === 'persen'
                        ? 'Persen (1-100)'
                        : 'Nominal per bulan (Rp)'
                }}
                <input
                    v-model="form.nilai"
                    type="number"
                    class="mt-1 w-full rounded-md border bg-transparent px-3 py-2"
                />
            </label>

            <label v-if="form.kategori === 'tidak_mampu'">
                Desil (1-10)
                <input
                    v-model="form.desil"
                    type="number"
                    min="1"
                    max="10"
                    class="mt-1 w-full rounded-md border bg-transparent px-3 py-2"
                />
            </label>

            <label
                :class="
                    form.kategori === 'tidak_mampu'
                        ? 'md:col-span-2'
                        : 'md:col-span-3'
                "
            >
                Keterangan / No. SK (opsional)
                <input
                    v-model="form.keterangan"
                    class="mt-1 w-full rounded-md border bg-transparent px-3 py-2"
                />
            </label>

            <p v-if="preview && siswaPilih" class="md:col-span-3">
                SPP {{ siswaPilih.nama }}:
                {{ rupiah(siswaPilih.nominal_spp) }} per bulan, potongan
                <b class="text-green-600">{{ rupiah(preview.potong) }}</b>, jadi
                <b>{{ rupiah(preview.bayar) }}</b> per bulan (sebelum keringanan
                lain).
            </p>

            <p
                v-for="(pesan, kunci) in form.errors"
                :key="kunci"
                class="text-red-600 md:col-span-3"
            >
                {{ pesan }}
            </p>

            <div class="flex gap-2 md:col-span-3">
                <button
                    :disabled="form.processing"
                    class="rounded-md bg-blue-600 px-4 py-2 text-white"
                >
                    {{ editId ? 'Simpan Perubahan' : 'Tambah Keringanan' }}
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

        <div class="relative max-w-sm">
            <Search
                class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
            />
            <input
                v-model="cari"
                placeholder="Cari siswa, kelas, kategori, atau nama keringanan..."
                class="w-full rounded-md border bg-transparent py-2 pr-3 pl-9"
            />
        </div>

        <div class="overflow-x-auto rounded-xl border">
            <table class="w-full text-left">
                <thead class="border-b">
                    <tr>
                        <th class="p-3">Siswa</th>
                        <th class="p-3">Kategori</th>
                        <th class="p-3">Nama</th>
                        <th class="p-3">Sumber</th>
                        <th class="p-3">Potongan</th>
                        <th class="p-3">Desil</th>
                        <th class="p-3">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="k in tampil" :key="k.id" class="border-b">
                        <td class="p-3">
                            {{ k.siswa.nama }} ({{ k.siswa.kelas }})
                        </td>
                        <td class="p-3">{{ namaKategori[k.kategori] }}</td>
                        <td class="p-3">{{ k.nama }}</td>
                        <td class="p-3">
                            {{
                                k.sumber === 'pemerintah'
                                    ? 'Pemerintah'
                                    : 'Sekolah'
                            }}
                        </td>
                        <td class="p-3">
                            {{
                                k.tipe === 'persen'
                                    ? k.nilai + '%'
                                    : rupiah(k.nilai)
                            }}
                            <span class="block text-xs text-green-600"
                                >{{ rupiah(k.potongan_bulan) }} / bulan</span
                            >
                        </td>
                        <td class="p-3">{{ k.desil ?? '-' }}</td>
                        <td class="p-3 whitespace-nowrap">
                            <div class="flex gap-1.5">
                                <button
                                    class="inline-flex size-8 items-center justify-center rounded-md border text-blue-600 hover:bg-accent"
                                    title="Edit"
                                    aria-label="Edit"
                                    @click="edit(k)"
                                >
                                    <Pencil class="size-4" />
                                </button>
                                <button
                                    class="inline-flex size-8 items-center justify-center rounded-md border text-red-600 hover:bg-accent"
                                    title="Hapus"
                                    aria-label="Hapus"
                                    @click="hapus(k)"
                                >
                                    <Trash2 class="size-4" />
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="tampil.length === 0">
                        <td colspan="7" class="p-6 text-center">
                            {{
                                cari
                                    ? 'Keringanan tidak ditemukan.'
                                    : `Belum ada keringanan di tahun ${props.tahun}.`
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
