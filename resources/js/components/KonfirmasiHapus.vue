<script setup lang="ts">
import { Trash2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';

const props = defineProps<{
    tampil: boolean;
    judul: string;
    memproses?: boolean;
    // kalau diisi, user harus mengetik kata ini dulu sebelum tombol hapus aktif
    kataKunci?: string;
    labelYa?: string;
}>();

const emit = defineEmits<{ (e: 'ya'): void; (e: 'batal'): void }>();

const ketik = ref('');

watch(
    () => props.tampil,
    () => (ketik.value = ''),
);

const boleh = computed(
    () => !props.kataKunci || ketik.value.trim() === props.kataKunci,
);
</script>

<template>
    <div
        v-if="tampil"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4"
        @click.self="emit('batal')"
    >
        <div
            class="w-full max-w-md rounded-xl border border-t-4 border-t-red-600 bg-background p-5 text-sm shadow-xl"
        >
            <div class="flex items-start gap-3">
                <span
                    class="flex size-10 shrink-0 items-center justify-center rounded-full bg-red-100 text-red-600 dark:bg-red-950"
                >
                    <Trash2 class="size-5" />
                </span>
                <div class="space-y-2">
                    <h2 class="text-base font-semibold">{{ judul }}</h2>
                    <div class="space-y-2 text-muted-foreground"><slot /></div>
                </div>
            </div>

            <label v-if="kataKunci" class="mt-4 block">
                Ketik <b class="text-red-600">{{ kataKunci }}</b> untuk
                melanjutkan
                <input
                    v-model="ketik"
                    class="mt-1 w-full rounded-md border bg-transparent px-3 py-2"
                    :placeholder="kataKunci"
                    @keyup.enter="boleh && emit('ya')"
                />
            </label>

            <div class="mt-5 flex justify-end gap-2">
                <button
                    class="rounded-md border px-4 py-2 hover:bg-accent"
                    :disabled="memproses"
                    @click="emit('batal')"
                >
                    Batal
                </button>
                <button
                    class="rounded-md bg-red-600 px-4 py-2 text-white disabled:opacity-40"
                    :disabled="!boleh || memproses"
                    @click="emit('ya')"
                >
                    {{ memproses ? 'Menghapus...' : (labelYa ?? 'Ya, hapus') }}
                </button>
            </div>
        </div>
    </div>
</template>
