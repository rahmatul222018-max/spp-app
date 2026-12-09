<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps<{ siswas: any[]; tahun: number }>();

const isAdmin = (usePage().props as any).auth.user.role === 'admin';

const tahunPilih = ref(props.tahun);
const idPilih = ref<number | null>(null);
const editId = ref<number | null>(null);
const dipilih = computed(() => props.siswas.find((s) => s.id === idPilih.value));
const hariIni = new Date().toLocaleDateString('en-CA');
const form = useForm({ siswa_id: 0, tahun: props.tahun, jumlah: '', tanggal_bayar: hariIni, keterangan: '' });

const rupiah = (n: number) => 'Rp ' + n.toLocaleString('id-ID');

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
    form.tanggal_bayar = p.tanggal_bayar;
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
</script>

<template>
    <Head title="Pembayaran SPP" />

    <div class="space-y-4 p-4">
        <div class="flex gap-2">
            <input v-model="tahunPilih" type="number" class="w-28 rounded-md border bg-transparent px-3 py-2" />
            <button class="rounded-md bg-blue-600 px-4 py-2 text-white"
                @click="router.get('/pembayaran', { tahun: tahunPilih })">Tampilkan</button>
        </div>

        <div v-if="dipilih" class="space-y-3 rounded-xl border p-4 text-sm">
            <div class="flex justify-between">
                <b>{{ dipilih.nama }}, sisa {{ rupiah(dipilih.ringkasan.sisa) }}</b>
                <button @click="idPilih = null">Tutup</button>
            </div>

            <p v-if="editId" class="text-amber-600">Mengubah catatan pembayaran</p>

            <form class="flex flex-wrap gap-2" @submit.prevent="simpan">
                <input v-model="form.jumlah" type="number" placeholder="Jumlah bayar" class="rounded-md border bg-transparent px-3 py-2" />
                <input v-model="form.tanggal_bayar" type="date" class="rounded-md border bg-transparent px-3 py-2" />
                <input v-model="form.keterangan" placeholder="Keterangan (opsional)" class="rounded-md border bg-transparent px-3 py-2" />
                <button :disabled="form.processing" class="rounded-md bg-blue-600 px-4 py-2 text-white">
                    {{ editId ? 'Simpan Perubahan' : 'Simpan' }}
                </button>
                <button v-if="editId" type="button" class="rounded-md border px-4 py-2" @click="batal">Batal</button>
            </form>
            <p v-for="(pesan, kunci) in form.errors" :key="kunci" class="text-red-600">{{ pesan }}</p>

            <div v-for="p in dipilih.pembayarans" :key="p.id" class="flex gap-4 border-t pt-2">
                <span>{{ p.tanggal_bayar }}</span>
                <span>{{ rupiah(p.jumlah) }}</span>
                <span>{{ p.keterangan }}</span>
                <button v-if="isAdmin" class="text-blue-600" @click="edit(p)">Edit</button>
                <button v-if="isAdmin" class="text-red-600" @click="hapus(p.id)">Hapus</button>
            </div>
        </div>

        <div class="overflow-x-auto rounded-xl border">
            <table class="w-full text-left text-sm">
                <thead class="border-b">
                    <tr>
                        <th class="p-3">Nama</th>
                        <th class="p-3">Kelas</th>
                        <th class="p-3">Tagihan {{ props.tahun }}</th>
                        <th class="p-3">Dibayar</th>
                        <th class="p-3">Sisa</th>
                        <th class="p-3">Status</th>
                        <th class="p-3">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="s in siswas" :key="s.id" class="border-b">
                        <td class="p-3">{{ s.nama }}</td>
                        <td class="p-3">{{ s.kelas }}</td>
                        <td class="p-3">
    {{ rupiah(s.ringkasan.tagihan) }}
    <span v-if="s.ringkasan.potongan > 0" class="block text-xs text-green-600">
        Keringanan {{ rupiah(s.ringkasan.potongan) }}
    </span>
</td>
                        <td class="p-3">{{ rupiah(s.ringkasan.dibayar) }}</td>
                        <td class="p-3">{{ rupiah(s.ringkasan.sisa) }}</td>
                        <td class="p-3">
                            <span v-if="s.ringkasan.sisa === 0" class="text-green-600">Lunas</span>
                            <span v-else-if="s.ringkasan.tunggakan > 0" class="text-red-600">Menunggak {{ rupiah(s.ringkasan.tunggakan) }}</span>
                            <span v-else class="text-blue-600">Mencicil, tidak menunggak</span>
                        </td>
                        <td class="space-x-3 p-3 whitespace-nowrap">
                            <button class="text-blue-600" @click="pilih(s)">Bayar / Riwayat</button>
                            <a :href="`/laporan/${s.id}?tahun=${props.tahun}`" target="_blank" class="text-green-600">PDF</a>
                            <a :href="s.link_wa" target="_blank" class="text-emerald-600">Kirim WA</a>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>