<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    CalendarClock,
    FileText,
    History,
    LayoutGrid,
    Percent,
    UserCog,
    Users,
    Wallet,
} from '@lucide/vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import type { NavItem } from '@/types';

const page = usePage();

const dashboardUrl = computed(() =>
    page.props.currentTeam ? dashboard(page.props.currentTeam.slug).url : '/',
);

const isAdmin = computed(() => (page.props as any).auth.user.role === 'admin');

// Admin melihat semua menu. Pengurus keuangan tidak melihat Data Siswa, Keringanan, dan Manajemen User.
const mainNavItems = computed<NavItem[]>(() => [
    { title: 'Dashboard', href: dashboardUrl.value, icon: LayoutGrid },
    ...(isAdmin.value
        ? [{ title: 'Data Siswa', href: '/siswa', icon: Users }]
        : []),
    { title: 'Pembayaran SPP', href: '/pembayaran', icon: Wallet },
    { title: 'Cicilan SPP', href: '/cicilan', icon: CalendarClock },
    { title: 'Riwayat Transaksi', href: '/riwayat', icon: History },
    { title: 'Laporan', href: '/laporan', icon: FileText },
    ...(isAdmin.value
        ? [
              { title: 'Keringanan SPP', href: '/keringanan', icon: Percent },
              { title: 'Manajemen User', href: '/users', icon: UserCog },
          ]
        : []),
]);
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboardUrl">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
