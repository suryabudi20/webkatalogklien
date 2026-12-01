<script setup lang="ts">
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type NavItem } from '@/types';
import { Link } from '@inertiajs/vue3';
import { Building2, LayoutGrid, Mail, Package, Palette, Tags } from 'lucide-vue-next';
import AppLogo from './AppLogo.vue';

const groups: { label: string; items: NavItem[] }[] = [
    { label: 'Ringkasan', items: [{ title: 'Dashboard', href: '/dashboard', icon: LayoutGrid }] },
    {
        label: 'Katalog',
        items: [
            { title: 'Produk', href: '/admin/products', icon: Package },
            { title: 'Kategori', href: '/admin/categories', icon: Tags },
        ],
    },
    { label: 'Komunikasi', items: [{ title: 'Pesan Masuk', href: '/admin/messages', icon: Mail }] },
    {
        label: 'Website',
        items: [
            { title: 'Tampilan Website', href: '/admin/website', icon: Palette },
            { title: 'Profil Perusahaan', href: '/admin/company', icon: Building2 },
        ],
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="route('dashboard')">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain v-for="group in groups" :key="group.label" :label="group.label" :items="group.items" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
