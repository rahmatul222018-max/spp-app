<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps<{
    tahun: number;
    kelas: string;
    status: string;
    daftarKelas: string[];
    baris: any[];
    total: { tagihan: number; dibayar: number; sisa: number; tunggakan: number };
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
    router.get(`/laporan?${buatQuery(tahunPilih.value, kelasPilih.value, statusPilih.value)}`);
}

const urlPdf = computed(() => `/laporan/rekap?${buatQuery(props.tahun, props.kelas, props.status)}`);

const warna: Record<string, string> = {
    Lunas: 'text-green-600',
    Menunggak: 'text-red-600',
    Mencicil: 'text-blue-600',
};
</script>

<template>
    <Head title="Laporan SPP" />

    <div class="space-y-4 p-4 text-sm">
        <div class="flex flex-wrap items-end gap-2">
            <input v-model="tahunPilih" type="number" class="w-28 rounded-md border bg-transparent px-3 py-2" />
            <select v-model="kelasPilih" class="rounded-md border bg-background px-3 py-2">
                <option value="">Semua kelas</option>
                <option v-for="k in daftarKelas" :key="k" :value="k">{{ k }}</option>
            </select>
            <select v-model="statusPilih" class="rounded-md border bg-background px-3 py-2">
                <option value="">Semua status</option>
                <option value="Lunas">Lunas</option>
                <option value="Mencicil">Mencicil</option>
                <option value="Menunggak">Menunggak</option>
            </select>
            <button class="rounded-md bg-blue-600 px-4 py-2 text-white" @click="tampilkan">Tampilkan</button>
            <a :href="urlPdf" target="_blank" class="rounded-md border px-4 py-2">Cetak Rekap PDF</a>
        </div>

        <div class="grid gap-4 md:grid-cols-4">
            <div class="rounded-xl border p-4">
                <p>Total Tagihan</p>
                <p class="text-lg font-bold">{{ rupiah(total.tagihan) }}</p>
            </div>
            <div class="rounded-xl border p-4">
                <p>Sudah Dibayar</p>
                <p class="text-lg font-bold text-green-600">{{ rupiah(total.dibayar) }}</p>
            </div>
            <div class="rounded-xl border p-4">
                <p>Sisa</p>
                <p class="text-lg font-bold">{{ rupiah(total.sisa) }}</p>
            </div>
            <div class="rounded-xl border p-4">
                <p>Tunggakan</p>
                <p class="text-lg font-bold text-red-600">{{ rupiah(total.tunggakan) }}</p>
            </div>
        </div>

        <div class="overflow-x-auto rounded-xl border">
            <table class="w-full text-left">
                <thead class="border-b">
                    <tr>
                        <th class="p-3">NIS</th>
                        <th class="p-3">Nama</th>
                        <th class="p-3">Kelas</th>
                        <th class="p-3">Tagihan</th>
                        <th class="p-3">Dibayar</th>
                        <th class="p-3">Sisa</th>
                        <th class="p-3">Tunggakan</th>
                        <th class="p-3">Status</th>
                        <th class="p-3">Detail</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="b in baris" :key="b.id" class="border-b">
                        <td class="p-3">{{ b.nis }}</td>
                        <td class="p-3">{{ b.nama }}</td>
                        <td class="p-3">{{ b.kelas }}</td>
                        <td class="p-3">{{ rupiah(b.tagihan) }}</td>
                        <td class="p-3">{{ rupiah(b.dibayar) }}</td>
                        <td class="p-3">{{ rupiah(b.sisa) }}</td>
                        <td class="p-3">{{ rupiah(b.tunggakan) }}</td>
                        <td class="p-3" :class="warna[b.status]">{{ b.status }}</td>
                        <td class="p-3">
                            <a :href="`/laporan/${b.id}?tahun=${props.tahun}`" target="_blank" class="text-green-600">PDF</a>
                        </td>
                    </tr>
                    <tr v-if="baris.length === 0">
                        <td colspan="9" class="p-6 text-center">Tidak ada data.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>