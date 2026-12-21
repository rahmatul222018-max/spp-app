<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';

defineProps<{ title?: string; description?: string }>();
</script>

<template>
    <div class="grid min-h-svh lg:grid-cols-2">
        <div
            class="hidden flex-col justify-between bg-gradient-to-br from-[#1a4d00] via-[#2e8b00] to-[#5af303] p-10 text-white lg:flex"
        >
            <div class="flex items-center gap-3 text-lg font-semibold">
                <span class="rounded-2xl bg-white p-2 shadow">
                    <AppLogoIcon class="size-12" />
                </span>
                SMAN 2 Batusangkar
            </div>

            <div class="space-y-3">
                <h1 class="text-4xl leading-tight font-bold">
                    Sistem Notifikasi<br />Pembayaran SPP
                </h1>
                <p class="max-w-md text-[#d4f7b0]">
                    Pencatatan SPP yang rapi untuk bagian keuangan, dan laporan
                    yang langsung sampai ke orang tua.
                </p>
            </div>

            <p class="text-sm text-[#d4f7b0]">
                &copy; {{ new Date().getFullYear() }} SMAN 2 Batusangkar
            </p>
        </div>

        <div class="flex items-center justify-center bg-background p-6 md:p-10">
            <div class="w-full max-w-sm">
                <div class="mb-8 flex flex-col items-center gap-3 text-center">
                    <AppLogoIcon class="size-20 lg:hidden" />
                    <h1 class="text-xl font-semibold">{{ title }}</h1>
                    <p class="text-sm text-muted-foreground">
                        {{ description }}
                    </p>
                </div>
                <slot />
            </div>
        </div>
    </div>
</template>
