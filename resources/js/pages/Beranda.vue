<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { BellRing, ClipboardList, History, MapPin, Phone } from '@lucide/vue';
import { ref } from 'vue';

const fotoAda = ref(true);

const fitur = [
    {
        ikon: ClipboardList,
        judul: 'Pencatatan SPP yang rapi',
        isi: 'Pembayaran SPP, termasuk cicilan dan keringanan, tercatat terstruktur di sistem. Tidak lagi bergantung pada buku manual.',
    },
    {
        ikon: History,
        judul: 'Riwayat transparan',
        isi: 'Setiap transaksi menyimpan tanggal, jam, dan nama petugas yang mencatatnya, sehingga mudah diperiksa kapan saja.',
    },
    {
        ikon: BellRing,
        judul: 'Notifikasi ke orang tua',
        isi: 'Status SPP dan riwayat pembayaran dikirim langsung ke WhatsApp orang tua, sehingga informasinya sampai apa adanya.',
    },
];

const sejarah = [
    {
        tahun: '1996',
        judul: 'Berdiri',
        isi: 'SMA Negeri 2 Batusangkar berdiri sebagai lokal jauh SMA Negeri 1 Batusangkar. Kegiatan belajar pertama berlangsung di bekas gedung MTs Silambiak Saruaso.',
    },
    {
        tahun: '1998',
        judul: 'Pindah ke gedung baru',
        isi: 'Sekolah pindah ke gedung baru di Jalan Pintu Rayo, Saruaso, bersebelahan dengan kantor Bupati Tanah Datar.',
    },
    {
        tahun: 'Kini',
        judul: 'Dua pohon beringin',
        isi: 'Dua pohon beringin di halaman sekolah menjadi lambang SMAN 2 Batusangkar.',
    },
];
</script>

<template>
    <Head title="SPP Sekolah | SMAN 2 Batusangkar" />

    <div class="min-h-screen bg-[#fbfffa] text-[#10260a]">
        <!-- Bagian atas -->
        <header
            class="bg-gradient-to-br from-[#1a4d00] via-[#2e8b00] to-[#5af303] text-white"
        >
            <div
                class="mx-auto flex max-w-6xl items-center justify-between px-5 py-4"
            >
                <div class="flex items-center gap-3">
                    <span
                        class="flex size-11 items-center justify-center rounded-full bg-white p-1"
                    >
                        <img
                            src="/logo-sman2.png"
                            alt="Logo SMAN 2 Batusangkar"
                            class="size-full object-contain"
                        />
                    </span>
                    <div class="leading-tight">
                        <div class="font-semibold">SPP Sekolah</div>
                        <div class="text-xs text-white/85">
                            SMAN 2 Batusangkar
                        </div>
                    </div>
                </div>
                <Link
                    href="/login"
                    class="rounded-md bg-white px-4 py-2 text-sm font-semibold text-[#1a4d00] hover:bg-[#f0fff0]"
                >
                    Masuk
                </Link>
            </div>

            <div class="mx-auto max-w-6xl px-5 pt-12 pb-20 md:pt-20 md:pb-28">
                <h1
                    class="max-w-3xl text-3xl leading-tight font-bold md:text-5xl"
                >
                    Sistem Notifikasi Pembayaran SPP
                </h1>
                <p class="mt-4 max-w-2xl text-base text-white/90 md:text-lg">
                    Pencatatan SPP SMA Negeri 2 Batusangkar yang rapi untuk
                    bagian keuangan, dengan laporan yang langsung sampai ke
                    WhatsApp orang tua.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <Link
                        href="/login"
                        class="rounded-md bg-white px-6 py-3 font-semibold text-[#1a4d00] hover:bg-[#f0fff0]"
                    >
                        Masuk ke Aplikasi
                    </Link>
                    <a
                        href="#sejarah"
                        class="rounded-md border border-white/70 px-6 py-3 font-semibold hover:bg-white/10"
                    >
                        Sejarah Sekolah
                    </a>
                </div>
            </div>
        </header>

        <!-- Tentang aplikasi -->
        <section class="mx-auto max-w-6xl px-5 py-14">
            <h2 class="text-2xl font-bold text-[#2e8b00]">Tentang Aplikasi</h2>
            <p class="mt-2 max-w-3xl text-[#4b6b3a]">
                Aplikasi ini membantu petugas keuangan mencatat pembayaran SPP
                secara terstruktur, dan membuat orang tua mengetahui status SPP
                anaknya tanpa harus datang ke sekolah.
            </p>

            <div class="mt-8 grid gap-5 md:grid-cols-3">
                <div
                    v-for="f in fitur"
                    :key="f.judul"
                    class="rounded-xl border border-t-4 border-[#cfe8bd] border-t-[#5af303] bg-white p-5"
                >
                    <span
                        class="flex size-10 items-center justify-center rounded-lg bg-[#f0fff0] text-[#2e8b00]"
                    >
                        <component :is="f.ikon" class="size-5" />
                    </span>
                    <h3 class="mt-3 font-semibold text-[#1a4d00]">
                        {{ f.judul }}
                    </h3>
                    <p class="mt-1 text-sm text-[#4b6b3a]">{{ f.isi }}</p>
                </div>
            </div>
        </section>

        <!-- Sejarah -->
        <section id="sejarah" class="bg-[#f0fff0] py-14">
            <div class="mx-auto grid max-w-6xl gap-10 px-5 md:grid-cols-2">
                <div>
                    <h2 class="text-2xl font-bold text-[#2e8b00]">
                        Sejarah SMAN 2 Batusangkar
                    </h2>

                    <ol class="mt-6 space-y-6 border-l-4 border-[#5af303] pl-6">
                        <li
                            v-for="s in sejarah"
                            :key="s.tahun"
                            class="relative"
                        >
                            <span
                                class="absolute top-1.5 -left-[34px] size-3 rounded-full bg-[#2e8b00] ring-4 ring-[#f0fff0]"
                            ></span>
                            <div class="text-sm font-semibold text-[#2e8b00]">
                                {{ s.tahun }}
                            </div>
                            <div class="font-semibold text-[#1a4d00]">
                                {{ s.judul }}
                            </div>
                            <p class="text-sm text-[#4b6b3a]">{{ s.isi }}</p>
                        </li>
                    </ol>
                </div>

                <div class="space-y-4">
                    <!-- Taruh foto gedung sekolah di public/foto-sekolah.jpg, otomatis tampil di sini -->
                    <img
                        v-if="fotoAda"
                        src="/foto-sekolah.jpg"
                        alt="Gedung SMAN 2 Batusangkar"
                        class="h-64 w-full rounded-xl border-4 border-white object-cover shadow md:h-80"
                        @error="fotoAda = false"
                    />
                    <div
                        v-else
                        class="flex h-64 flex-col items-center justify-center gap-3 rounded-xl border-4 border-white bg-white shadow md:h-80"
                    >
                        <img
                            src="/logo-sman2.png"
                            alt="Logo SMAN 2 Batusangkar"
                            class="h-32 object-contain"
                        />
                        <span class="text-sm text-[#4b6b3a]"
                            >SMA Negeri 2 Batusangkar</span
                        >
                    </div>

                    <div
                        class="rounded-xl border-l-4 border-[#5af303] bg-white p-4 text-sm"
                    >
                        <div class="flex items-start gap-2">
                            <MapPin
                                class="mt-0.5 size-4 shrink-0 text-[#2e8b00]"
                            />
                            <span
                                >Jl. Raya Pintu Rayo, Saruaso Barat,
                                Batusangkar, Sumatera Barat</span
                            >
                        </div>
                        <div class="mt-2 flex items-center gap-2">
                            <Phone class="size-4 shrink-0 text-[#2e8b00]" />
                            <span>0752 574 775</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <footer
            class="bg-gradient-to-r from-[#1a4d00] to-[#2e8b00] py-6 text-center text-sm text-[#d4f7b0]"
        >
            © 2026 SMAN 2 Batusangkar · Sistem Notifikasi Pembayaran SPP ·
            Proyek PBWEB II Kelompok 1
        </footer>
    </div>
</template>
