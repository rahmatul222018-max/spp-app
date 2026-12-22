<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
    Banknote,
    CalendarCheck,
    ReceiptText,
    Search,
    TrendingUp,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import Paginasi from '@/components/Paginasi.vue';
import StatTile from '@/components/StatTile.vue';
import { jam, rupiah, tanggal } from '@/lib/format';

const props = defineProps<{
    pembayarans: any;
    total: number;
    jumlahTransaksi: number;
    hariIni: { jumlah: number; total: number };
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

const rataRata = computed(() =>
    props.jumlahTransaksi ? Math.round(props.total / props.jumlahTransaksi) : 0,
);

const inisial = (nama?: string | null) =>
    nama ? nama.trim().charAt(0).toUpperCase() : '?';

// catatan cicilan siswa (kalau keterangan pembayaran kosong), untuk tahun pembayaran itu
function catatanCicilan(p: any): string | null {
    return (
        p.siswa?.cicilans?.find((c: any) => c.tahun === p.tahun)?.catatan ??
        null
    );
}

const adaCicilan = (p: any) =>
    !!p.siswa?.cicilans?.some((c: any) => c.tahun === p.tahun);

const lunas = (p: any) =>
    /lunas/i.test(p.keterangan ?? '') && !/cicilan/i.test(p.keterangan ?? '');

function reset() {
    cari.value = '';
    dari.value = '';
    sampai.value = '';
}
</script>

<template>
    <Head title="Riwayat Transaksi" />

    <div class="space-y-4 p-4 text-sm">
        <!-- petak ringkasan -->
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatTile
                label="Total Pembayaran"
                :value="rupiah(total)"
                sub="sesuai pencarian dan tanggal"
                color="green"
                :icon="Banknote"
            />
            <StatTile
                label="Jumlah Transaksi"
                :value="jumlahTransaksi"
                color="cyan"
                :icon="ReceiptText"
            />
            <StatTile
                label="Masuk Hari Ini"
                :value="rupiah(hariIni.total)"
                :sub="`${hariIni.jumlah} transaksi`"
                color="amber"
                :icon="CalendarCheck"
            />
            <StatTile
                label="Rata-rata per Transaksi"
                :value="rupiah(rataRata)"
                color="blue"
                :icon="TrendingUp"
            />
        </div>

        <!-- pencarian dan filter -->
        <div
            class="flex flex-wrap items-end gap-3 rounded-xl border border-t-4 border-t-primary p-4"
        >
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

        <!-- daftar transaksi -->
        <div
            class="overflow-hidden rounded-xl border border-t-4 border-t-primary"
        >
            <div
                v-if="pembayarans.data.length === 0"
                class="p-8 text-center text-muted-foreground"
            >
                Belum ada transaksi.
            </div>

            <ul v-else class="divide-y">
                <li
                    v-for="(p, i) in pembayarans.data"
                    :key="p.id"
                    class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3 transition-colors hover:bg-primary/5"
                >
                    <span
                        class="w-6 shrink-0 text-center text-xs text-muted-foreground"
                        >{{ (pembayarans.from ?? 1) + i }}</span
                    >

                    <!-- siswa -->
                    <div class="flex min-w-48 flex-1 items-center gap-3">
                        <span
                            class="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary/15 font-semibold text-primary"
                        >
                            {{ inisial(p.siswa?.nama) }}
                        </span>
                        <div class="min-w-0">
                            <p class="truncate font-semibold">
                                {{ p.siswa?.nama ?? '-' }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                <span class="rounded bg-muted px-1.5 py-0.5">{{
                                    p.siswa?.kelas ?? '-'
                                }}</span>
                                · NIS {{ p.siswa?.nis ?? '-' }}
                            </p>
                        </div>
                    </div>

                    <!-- waktu -->
                    <div class="w-28 shrink-0">
                        <p class="font-medium whitespace-nowrap">
                            {{ tanggal(p.tanggal_bayar) }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {{ jam(p.created_at) }} WIB
                        </p>
                    </div>

                    <!-- keterangan -->
                    <div class="min-w-40 flex-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span
                                v-if="adaCicilan(p)"
                                class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-700"
                                >Cicilan</span
                            >
                            <span
                                v-if="lunas(p)"
                                class="rounded-full bg-green-100 px-2 py-0.5 text-xs font-medium text-green-700"
                                >Lunas</span
                            >
                            <span v-if="p.keterangan">{{ p.keterangan }}</span>
                            <span
                                v-else-if="catatanCicilan(p)"
                                class="text-muted-foreground italic"
                                >{{ catatanCicilan(p) }}</span
                            >
                            <span
                                v-else-if="!adaCicilan(p)"
                                class="text-muted-foreground"
                                >-</span
                            >
                        </div>
                    </div>

                    <!-- petugas -->
                    <div class="flex w-36 shrink-0 items-center gap-2">
                        <span
                            class="flex size-6 shrink-0 items-center justify-center rounded-full bg-muted text-xs font-semibold"
                            >{{ inisial(p.user?.name) }}</span
                        >
                        <span class="truncate text-xs text-muted-foreground">{{
                            p.user?.name ?? '-'
                        }}</span>
                    </div>

                    <!-- jumlah -->
                    <p
                        class="w-32 shrink-0 text-right text-base font-bold whitespace-nowrap text-green-600"
                    >
                        + {{ rupiah(p.jumlah) }}
                    </p>
                </li>
            </ul>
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
