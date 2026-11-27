<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { BookOpen, ExternalLink, LayoutGrid, ShieldCheck } from '@lucide/vue';
import { computed } from 'vue';
import CurationController from '@/actions/App/Http/Controllers/Admin/CurationController';
import DashboardController from '@/actions/App/Http/Controllers/Admin/DashboardController';
import WorkController from '@/actions/App/Http/Controllers/Admin/WorkController';
import AppLogo from '@/components/AppLogo.vue';
import NavFooter from '@/components/NavFooter.vue';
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
import { home } from '@/routes';
import type { NavItem } from '@/types';

const page = usePage();
const can = computed(() => page.props.auth.can);

// Itens conforme o perfil (o servidor também bloqueia o que não for permitido).
const mainNavItems = computed<NavItem[]>(() => {
    if (!can.value?.usePanel) {
        return [];
    }

    const items: NavItem[] = [
        { title: 'Início', href: DashboardController(), icon: LayoutGrid },
        {
            title: can.value.staff ? 'Obras' : 'Minhas obras',
            href: WorkController.index(),
            icon: BookOpen,
        },
    ];

    if (can.value.review) {
        items.push({
            title: 'Curadoria',
            href: CurationController.index(),
            icon: ShieldCheck,
            badge: Number(page.props.pendingReviews ?? 0),
        });
    }

    return items;
});

const footerNavItems: NavItem[] = [
    { title: 'Ver o site', href: home(), icon: ExternalLink },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="DashboardController()">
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
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
