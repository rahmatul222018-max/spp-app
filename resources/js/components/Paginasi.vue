<script setup lang="ts">
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { computed } from 'vue';

const props = defineProps<{
    halaman: number;
    terakhir: number;
    dari: number | null;
    sampai: number | null;
    total: number;
}>();

const emit = defineEmits<{ (e: 'pindah', halaman: number): void }>();

const nomor = computed(() => {
    const awal = Math.max(1, props.halaman - 2);
    const akhir = Math.min(props.terakhir, props.halaman + 2);
    const hasil: number[] = [];

    for (let i = awal; i <= akhir; i++) hasil.push(i);

    return hasil;
});
</script>

<template>
    <div class="flex flex-wrap items-center justify-between gap-3 px-1 text-sm">
        <span class="text-muted-foreground">
            <template v-if="total > 0"
                >Menampilkan {{ dari }}–{{ sampai }} dari
                {{ total }} data</template
            >
            <template v-else>Tidak ada data</template>
        </span>

        <div v-if="terakhir > 1" class="flex items-center gap-1">
            <button
                class="inline-flex size-8 items-center justify-center rounded-md border disabled:opacity-40"
                :disabled="halaman <= 1"
                title="Halaman sebelumnya"
                @click="emit('pindah', halaman - 1)"
            >
                <ChevronLeft class="size-4" />
            </button>

            <button
                v-for="n in nomor"
                :key="n"
                class="inline-flex size-8 items-center justify-center rounded-md border"
                :class="
                    n === halaman
                        ? 'bg-primary text-primary-foreground'
                        : 'hover:bg-accent'
                "
                @click="emit('pindah', n)"
            >
                {{ n }}
            </button>

            <button
                class="inline-flex size-8 items-center justify-center rounded-md border disabled:opacity-40"
                :disabled="halaman >= terakhir"
                title="Halaman berikutnya"
                @click="emit('pindah', halaman + 1)"
            >
                <ChevronRight class="size-4" />
            </button>
        </div>
    </div>
</template>
