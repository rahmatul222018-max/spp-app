<script setup lang="ts">
import { X } from '@lucide/vue';
import { ref, watch } from 'vue';
import { jam, rupiah, tanggal } from '@/lib/format';

const props = defineProps<{ siswaId: number | null; tahun: number }>();
const emit = defineEmits<{ (e: 'tutup'): void }>();

const tahunLokal = ref(props.tahun);
const data = ref<any>(null);
const memuat = ref(false);
const gagal = ref(false);

async function muat() {
    if (!props.siswaId) return;

    memuat.value = true;
    gagal.value = false;

    try {
        const res = await fetch(
            `/riwayat-siswa/${props.siswaId}?tahun=${tahunLokal.value}`,
            {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            },
        );

        if (!res.ok) throw new Error();

        data.value = await res.json();
    } catch {
        gagal.value = true;
    } finally {
        memuat.value = false;
    }
}

watch(
    () => props.siswaId,
    (id) => {
        if (id) {
            tahunLokal.value = props.tahun;
            data.value = null;
            muat();
        }
    },
    { immediate: true },
);
</script>

<template>
    <div
        v-if="siswaId"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4"
        @click.self="emit('tutup')"
    >
        <div
            class="max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-xl border bg-background p-5 text-sm shadow-xl"
        >
            <div class="mb-4 flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold">
                        Riwayat Pembayaran SPP
                    </h2>
                    <p v-if="data" class="text-muted-foreground">
                        {{ data.siswa.nama }} · Kelas {{ data.siswa.kelas }} ·
                        NIS {{ data.siswa.nis }}
                    </p>
                </div>
                <button
                    class="rounded-md border p-1.5 hover:bg-accent"
                    title="Tutup"
                    @click="emit('tutup')"
                >
                    <X class="size-4" />
                </button>
            </div>

            <label class="mb-4 flex items-center gap-2">
                Tahun
                <input
                    v-model.number="tahunLokal"
                    type="number"
                    class="w-24 rounded-md border bg-transparent px-2 py-1"
                    @change="muat"
                />
            </label>

            <p v-if="memuat" class="py-6 text-center text-muted-foreground">
                Memuat riwayat...
            </p>
            <p v-else-if="gagal" class="py-6 text-center text-red-600">
                Riwayat gagal dimuat. Coba tutup lalu buka lagi.
            </p>

            <template v-else-if="data">
                <div class="mb-4 grid gap-3 sm:grid-cols-3">
                    <div class="rounded-lg border p-3">
                        <div class="text-muted-foreground">Tagihan</div>
                        <div class="font-semibold">
                            {{ rupiah(data.ringkasan.tagihan) }}
                        </div>
                    </div>
                    <div class="rounded-lg border p-3">
                        <div class="text-muted-foreground">Dibayar</div>
                        <div class="font-semibold text-green-600">
                            {{ rupiah(data.ringkasan.dibayar) }}
                        </div>
                    </div>
                    <div class="rounded-lg border p-3">
                        <div class="text-muted-foreground">Sisa</div>
                        <div
                            class="font-semibold"
                            :class="
                                data.ringkasan.sisa > 0
                                    ? 'text-red-600'
                                    : 'text-green-600'
                            "
                        >
                            {{
                                data.ringkasan.sisa > 0
                                    ? rupiah(data.ringkasan.sisa)
                                    : 'Lunas'
                            }}
                        </div>
                    </div>
                </div>

                <div class="overflow-x-auto rounded-lg border">
                    <table class="w-full text-left">
                        <thead class="border-b">
                            <tr>
                                <th class="p-2">Tanggal</th>
                                <th class="p-2">Jam</th>
                                <th class="p-2">Jumlah</th>
                                <th class="p-2">Keterangan</th>
                                <th class="p-2">Dicatat oleh</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="p in data.pembayarans"
                                :key="p.id"
                                class="border-b last:border-0"
                            >
                                <td class="p-2 whitespace-nowrap">
                                    {{ tanggal(p.tanggal_bayar) }}
                                </td>
                                <td class="p-2">{{ jam(p.created_at) }}</td>
                                <td class="p-2 whitespace-nowrap">
                                    {{ rupiah(p.jumlah) }}
                                </td>
                                <td class="p-2">{{ p.keterangan || '-' }}</td>
                                <td class="p-2">{{ p.petugas || '-' }}</td>
                            </tr>
                            <tr v-if="data.pembayarans.length === 0">
                                <td
                                    colspan="5"
                                    class="p-6 text-center text-muted-foreground"
                                >
                                    Belum ada pembayaran di tahun
                                    {{ data.tahun }}.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </template>
        </div>
    </div>
</template>
