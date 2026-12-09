<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps<{ users: any[] }>();

const form = useForm({ name: '', email: '', role: 'petugas', password: '', password_confirmation: '' });
const editId = ref<number | null>(null);

function batal() {
    editId.value = null;
    form.reset();
    form.clearErrors();
}

function simpan() {
    const opsi = { preserveScroll: true, onSuccess: batal };
    if (editId.value) form.put(`/users/${editId.value}`, opsi);
    else form.post('/users', opsi);
}

function edit(u: any) {
    batal();
    editId.value = u.id;
    form.name = u.name;
    form.email = u.email;
    form.role = u.role;
}

function hapus(u: any) {
    if (confirm(`Hapus user ${u.name}?`)) router.delete(`/users/${u.id}`);
}
</script>

<template>
    <Head title="Manajemen User" />

    <div class="space-y-4 p-4 text-sm">
        <form class="grid gap-3 rounded-xl border p-4 md:grid-cols-3" @submit.prevent="simpan">
            <input v-model="form.name" placeholder="Nama" class="rounded-md border bg-transparent px-3 py-2" />
            <input v-model="form.email" type="email" placeholder="Email" class="rounded-md border bg-transparent px-3 py-2" />
            <select v-model="form.role" class="rounded-md border bg-background px-3 py-2">
                <option value="petugas">Petugas Keuangan</option>
                <option value="admin">Admin</option>
            </select>
            <input v-model="form.password" type="password" :placeholder="editId ? 'Password baru (opsional)' : 'Password'" class="rounded-md border bg-transparent px-3 py-2" />
            <input v-model="form.password_confirmation" type="password" placeholder="Ulangi password" class="rounded-md border bg-transparent px-3 py-2" />
            <div class="flex gap-2">
                <button :disabled="form.processing" class="rounded-md bg-blue-600 px-4 py-2 text-white">{{ editId ? 'Simpan' : 'Tambah User' }}</button>
                <button v-if="editId" type="button" class="rounded-md border px-4 py-2" @click="batal">Batal</button>
            </div>
            <p v-for="(pesan, kunci) in form.errors" :key="kunci" class="text-red-600 md:col-span-3">{{ pesan }}</p>
        </form>

        <table class="w-full rounded-xl border text-left">
            <tbody>
                <tr v-for="u in users" :key="u.id" class="border-b">
                    <td class="p-3">{{ u.name }}</td>
                    <td class="p-3">{{ u.email }}</td>
                    <td class="p-3">{{ u.role }}</td>
                    <td class="space-x-3 p-3">
                        <button class="text-blue-600" @click="edit(u)">Edit</button>
                        <button class="text-red-600" @click="hapus(u)">Hapus</button>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>