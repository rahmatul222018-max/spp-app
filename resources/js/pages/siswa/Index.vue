<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps<{ siswas: any[] }>();

const isAdmin = (usePage().props as any).auth.user.role === 'admin';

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
}

function hapus(siswa: any) {
    if (confirm(`Hapus ${siswa.nama}? Riwayat pembayarannya ikut terhapus.`)) {
        router.delete(`/siswa/${siswa.id}`, { preserveScroll: true, onSuccess: batal });
    }
}
</script>

<template>
    <Head title="Data Siswa" />

    <div class="space-y-6 p-4">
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

        <div class="overflow-x-auto rounded-xl border">
            <table class="w-full text-left text-sm">
                <thead class="border-b">
                    <tr>
                        <th v-for="f in fields" :key="f.key" class="p-3">{{ f.label }}</th>
                        <th class="p-3">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="s in siswas" :key="s.id" class="border-b">
                        <td v-for="f in fields" :key="f.key" class="p-3">{{ s[f.key] }}</td>
                        <td class="space-x-3 p-3 whitespace-nowrap">
                            <button class="text-blue-600" @click="edit(s)">Edit</button>
                            <button v-if="isAdmin" class="text-red-600" @click="hapus(s)">Hapus</button>
                        </td>
                    </tr>
                    <tr v-if="siswas.length === 0">
                        <td colspan="7" class="p-6 text-center">Belum ada data siswa.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>