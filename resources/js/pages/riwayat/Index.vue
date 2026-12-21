<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Search } from '@lucide/vue';
import { ref, watch } from 'vue';
import Paginasi from '@/components/Paginasi.vue';
import { jam, rupiah, tanggal } from '@/lib/format';

const props = defineProps<{
    pembayarans: any;
    total: number;
    q: string;
    dari?: string | null;
    sampai?: string | null;
}>();

const cari = ref(props.q ?? '');
const dari = ref(props.dari ?? '');
const sampai = ref(props.sampai ?? '');
let timer: ReturnType<typeof setTimeout>;

function muat(halaman = 1) {
    router.get(
        '/riwayat',
        {
            q: cari.value,
            dari: dari.value || undefined,
            sampai: sampai.value || undefined,
            page: halaman,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

// ketik di kotak cari -> hasil langsung berubah
watch(cari, () => {
    clearTimeout(timer);
    timer = setTimeout(() => muat(1), 300);
});
watch([dari, sampai], () => muat(1));

function reset() {
    cari.value = '';
    dari.value = '';
    sampai.value = '';
}
</script>

<template>
    <Head title="Riwayat Transaksi" />

    <div class="space-y-4 p-4">
        <div class="flex flex-wrap items-end gap-3 text-sm">
            <div class="relative w-full max-w-sm">
                <Search
                    class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                />
                <input
                    v-model="cari"
                    placeholder="Cari siswa, kelas, petugas, atau keterangan..."
                    class="w-full rounded-md border bg-transparent py-2 pr-3 pl-9"
                />
            </div>

            <label class="flex flex-col gap-1">
                Dari tanggal
                <input
                    v-model="dari"
                    type="date"
                    class="rounded-md border bg-transparent px-3 py-2"
                />
            </label>
            <label class="flex flex-col gap-1">
                Sampai tanggal
                <input
                    v-model="sampai"
                    type="date"
                    class="rounded-md border bg-transparent px-3 py-2"
                />
            </label>

            <button
                class="rounded-md border px-3 py-2 hover:bg-accent"
                @click="reset"
            >
                Reset
            </button>
        </div>

        <div class="rounded-xl border p-3 text-sm">
            Total pembayaran pada daftar ini:
            <b class="text-green-600">{{ rupiah(total) }}</b>
        </div>

        <div class="overflow-x-auto rounded-xl border">
            <table class="w-full text-left text-sm">
                <thead class="border-b">
                    <tr>
                        <th class="p-3">No</th>
                        <th class="p-3">Tanggal</th>
                        <th class="p-3">Jam</th>
                        <th class="p-3">Siswa</th>
                        <th class="p-3">Kelas</th>
                        <th class="p-3">Jumlah</th>
                        <th class="p-3">Keterangan</th>
                        <th class="p-3">Dicatat oleh</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="(p, i) in pembayarans.data"
                        :key="p.id"
                        class="border-b"
                    >
                        <td class="p-3">{{ (pembayarans.from ?? 1) + i }}</td>
                        <td class="p-3 whitespace-nowrap">
                            {{ tanggal(p.tanggal_bayar) }}
                        </td>
                        <td class="p-3">{{ jam(p.created_at) }}</td>
                        <td class="p-3">{{ p.siswa?.nama ?? '-' }}</td>
                        <td class="p-3">{{ p.siswa?.kelas ?? '-' }}</td>
                        <td class="p-3 whitespace-nowrap">
                            {{ rupiah(p.jumlah) }}
                        </td>
                        <td class="p-3">{{ p.keterangan || '-' }}</td>
                        <td class="p-3">{{ p.user?.name ?? '-' }}</td>
                    </tr>
                    <tr v-if="pembayarans.data.length === 0">
                        <td colspan="8" class="p-6 text-center">
                            Belum ada transaksi.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Paginasi
            :halaman="pembayarans.current_page"
            :terakhir="pembayarans.last_page"
            :dari="pembayarans.from"
            :sampai="pembayarans.to"
            :total="pembayarans.total"
            @pindah="muat"
        />
    </div>
</template>
