<script setup lang="ts">
import { Search, X } from '@lucide/vue';
import { computed, nextTick, ref } from 'vue';

const props = defineProps<{ siswas: any[]; modelValue: number | string }>();
const emit = defineEmits<{
    (e: 'update:modelValue', nilai: number | ''): void;
}>();

const buka = ref(false);
const kata = ref('');
const kotak = ref<HTMLInputElement | null>(null);

const terpilih = computed(() =>
    props.siswas.find((s) => s.id == props.modelValue),
);

const cocok = computed(() => {
    const k = kata.value.trim().toLowerCase();
    if (!k) return props.siswas;

    return props.siswas.filter((s) =>
        [s.nama, s.kelas, s.nis, s.angkatan]
            .filter((v) => v != null)
            .join(' ')
            .toLowerCase()
            .includes(k),
    );
});

// supaya daftar tetap ringan, tampilkan 30 teratas dulu
const tampil = computed(() => cocok.value.slice(0, 30));

function pilih(s: any) {
    emit('update:modelValue', s.id);
    kata.value = '';
    buka.value = false;
}

function kosongkan() {
    emit('update:modelValue', '');
}

async function mulaiCari() {
    buka.value = true;
    await nextTick();
    kotak.value?.focus();
}

function tutupSebentar() {
    setTimeout(() => (buka.value = false), 150);
}
</script>

<template>
    <div class="relative mt-1">
        <!-- sudah memilih siswa -->
        <div
            v-if="terpilih && !buka"
            class="flex w-full items-center justify-between gap-2 rounded-md border px-3 py-2"
        >
            <button type="button" class="flex-1 text-left" @click="mulaiCari">
                <b>{{ terpilih.nama }}</b>
                <span class="text-muted-foreground">
                    ({{ terpilih.kelas
                    }}<template v-if="terpilih.angkatan"
                        >, angkatan {{ terpilih.angkatan }}</template
                    >)</span
                >
            </button>
            <button
                type="button"
                class="text-muted-foreground hover:text-red-600"
                title="Ganti siswa"
                @click="kosongkan"
            >
                <X class="size-4" />
            </button>
        </div>

        <!-- kotak pencarian -->
        <div v-else class="relative">
            <Search
                class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
            />
            <input
                ref="kotak"
                v-model="kata"
                placeholder="Ketik nama, kelas, atau NIS siswa..."
                class="w-full rounded-md border bg-transparent py-2 pr-3 pl-9"
                @focus="buka = true"
                @blur="tutupSebentar"
            />
        </div>

        <!-- daftar hasil -->
        <ul
            v-if="buka"
            class="absolute z-30 mt-1 max-h-64 w-full overflow-auto rounded-md border bg-background shadow-lg"
        >
            <li
                v-for="s in tampil"
                :key="s.id"
                class="cursor-pointer px-3 py-2 hover:bg-accent"
                @mousedown.prevent="pilih(s)"
            >
                <b>{{ s.nama }}</b>
                <span class="text-muted-foreground">
                    · {{ s.kelas
                    }}<template v-if="s.angkatan">
                        · angkatan {{ s.angkatan }}</template
                    ><template v-if="s.nis"> · {{ s.nis }}</template>
                </span>
            </li>
            <li
                v-if="tampil.length === 0"
                class="px-3 py-3 text-center text-muted-foreground"
            >
                Siswa tidak ditemukan.
            </li>
            <li
                v-else-if="cocok.length > tampil.length"
                class="px-3 py-2 text-center text-xs text-muted-foreground"
            >
                Menampilkan {{ tampil.length }} dari {{ cocok.length }} siswa.
                Ketik lebih spesifik untuk mempersempit.
            </li>
        </ul>
    </div>
</template>
