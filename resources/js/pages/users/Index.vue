<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Pencil, Search, Trash2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import KonfirmasiHapus from '@/components/KonfirmasiHapus.vue';
import Paginasi from '@/components/Paginasi.vue';

const props = defineProps<{ users: any[] }>();

const form = useForm({
    name: '',
    email: '',
    role: 'petugas',
    password: '',
    password_confirmation: '',
});
const editId = ref<number | null>(null);

const namaRole: Record<string, string> = {
    admin: 'Admin',
    petugas: 'Petugas Keuangan',
};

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
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

/* ---------- hapus user (dengan konfirmasi) ---------- */
const akanDihapus = ref<any | null>(null);
const menghapus = ref(false);

function hapus() {
    if (!akanDihapus.value) return;

    router.delete(`/users/${akanDihapus.value.id}`, {
        preserveScroll: true,
        onStart: () => (menghapus.value = true),
        onFinish: () => {
            menghapus.value = false;
            akanDihapus.value = null;
        },
    });
}

/* ---------- cari langsung + halaman (10 data per halaman) ---------- */
const cari = ref('');
const halaman = ref(1);
const perHalaman = 10;

const hasilCari = computed(() => {
    const k = cari.value.trim().toLowerCase();
    if (!k) return props.users;

    return props.users.filter((u) =>
        `${u.name} ${u.email} ${namaRole[u.role] ?? u.role}`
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
</script>

<template>
    <Head title="Manajemen User" />

    <div class="space-y-4 p-4 text-sm">
        <form
            class="grid gap-3 rounded-xl border p-4 md:grid-cols-3"
            @submit.prevent="simpan"
        >
            <input
                v-model="form.name"
                placeholder="Nama"
                class="rounded-md border bg-transparent px-3 py-2"
            />
            <input
                v-model="form.email"
                type="email"
                placeholder="Email"
                class="rounded-md border bg-transparent px-3 py-2"
            />
            <select
                v-model="form.role"
                class="rounded-md border bg-background px-3 py-2"
            >
                <option value="petugas">Petugas Keuangan</option>
                <option value="admin">Admin</option>
            </select>
            <input
                v-model="form.password"
                type="password"
                :placeholder="editId ? 'Password baru (opsional)' : 'Password'"
                class="rounded-md border bg-transparent px-3 py-2"
            />
            <input
                v-model="form.password_confirmation"
                type="password"
                placeholder="Ulangi password"
                class="rounded-md border bg-transparent px-3 py-2"
            />
            <div class="flex gap-2">
                <button
                    :disabled="form.processing"
                    class="rounded-md bg-blue-600 px-4 py-2 text-white"
                >
                    {{ editId ? 'Simpan' : 'Tambah User' }}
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
            <p
                v-for="(pesan, kunci) in form.errors"
                :key="kunci"
                class="text-red-600 md:col-span-3"
            >
                {{ pesan }}
            </p>
        </form>

        <div class="relative max-w-sm">
            <Search
                class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
            />
            <input
                v-model="cari"
                placeholder="Cari nama, email, atau peran..."
                class="w-full rounded-md border bg-transparent py-2 pr-3 pl-9"
            />
        </div>

        <div class="overflow-x-auto rounded-xl border">
            <table class="w-full text-left">
                <thead class="border-b">
                    <tr>
                        <th class="p-3">No</th>
                        <th class="p-3">Nama</th>
                        <th class="p-3">Email</th>
                        <th class="p-3">Peran</th>
                        <th class="p-3">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(u, i) in tampil" :key="u.id" class="border-b">
                        <td class="p-3">
                            {{ (halamanAman - 1) * perHalaman + i + 1 }}
                        </td>
                        <td class="p-3">{{ u.name }}</td>
                        <td class="p-3">{{ u.email }}</td>
                        <td class="p-3">
                            <span
                                class="rounded-full px-2.5 py-0.5 text-xs font-medium"
                                :class="
                                    u.role === 'admin'
                                        ? 'bg-primary/15 text-primary'
                                        : 'bg-muted text-muted-foreground'
                                "
                            >
                                {{ namaRole[u.role] ?? u.role }}
                            </span>
                        </td>
                        <td class="p-3 whitespace-nowrap">
                            <div class="flex gap-1.5">
                                <button
                                    class="inline-flex size-8 items-center justify-center rounded-md border text-blue-600 hover:bg-accent"
                                    title="Edit"
                                    aria-label="Edit"
                                    @click="edit(u)"
                                >
                                    <Pencil class="size-4" />
                                </button>
                                <button
                                    class="inline-flex size-8 items-center justify-center rounded-md border text-red-600 hover:bg-accent"
                                    title="Hapus"
                                    aria-label="Hapus"
                                    @click="akanDihapus = u"
                                >
                                    <Trash2 class="size-4" />
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="tampil.length === 0">
                        <td colspan="5" class="p-6 text-center">
                            {{
                                cari
                                    ? 'User tidak ditemukan.'
                                    : 'Belum ada user.'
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

        <KonfirmasiHapus
            :tampil="akanDihapus !== null"
            :judul="`Hapus user ${akanDihapus?.name ?? ''}?`"
            :memproses="menghapus"
            @batal="akanDihapus = null"
            @ya="hapus"
        >
            <p>
                Akun <b>{{ akanDihapus?.email }}</b> tidak akan bisa login lagi.
                Transaksi yang pernah dicatat akun ini tetap ada, tetapi kolom
                "Dicatat oleh" pada transaksi itu menjadi kosong.
            </p>
        </KonfirmasiHapus>
    </div>
</template>
