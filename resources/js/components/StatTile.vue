<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight } from '@lucide/vue';
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        label: string;
        value: string | number;
        color?: 'green' | 'cyan' | 'amber' | 'red' | 'blue';
        icon?: any;
        href?: string;
        footer?: string;
        sub?: string;
    }>(),
    { color: 'green', footer: 'Info lengkap' },
);

// nama kelas ditulis utuh supaya terbaca Tailwind
const warna = computed(
    () =>
        ({
            green: 'bg-green-600',
            cyan: 'bg-cyan-600',
            amber: 'bg-amber-500',
            red: 'bg-red-600',
            blue: 'bg-blue-600',
        })[props.color],
);
</script>

<template>
    <div
        :class="[
            'relative overflow-hidden rounded-xl text-white shadow-sm',
            warna,
        ]"
    >
        <component
            :is="icon"
            v-if="icon"
            class="pointer-events-none absolute top-3 right-3 size-16 text-black/15"
        />

        <div class="p-4">
            <p class="text-2xl leading-tight font-bold break-words sm:text-3xl">
                {{ value }}
            </p>
            <p class="mt-1 text-sm font-medium text-white/95">{{ label }}</p>
            <p v-if="sub" class="text-xs text-white/80">{{ sub }}</p>
        </div>

        <Link
            v-if="href"
            :href="href"
            class="flex items-center justify-center gap-1.5 bg-black/15 py-1.5 text-xs font-medium hover:bg-black/25"
        >
            {{ footer }} <ArrowRight class="size-3.5" />
        </Link>
    </div>
</template>
