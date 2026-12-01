<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    BookOpen,
    ExternalLink,
    FileText,
    LayoutGrid,
    Mail,
    MessageSquare,
    ShieldCheck,
    Tags,
    UserRound,
    Users,
} from '@lucide/vue';
import { computed } from 'vue';
import CommentController from '@/actions/App/Http/Controllers/Admin/CommentController';
import CreatorController from '@/actions/App/Http/Controllers/Admin/CreatorController';
import CurationController from '@/actions/App/Http/Controllers/Admin/CurationController';
import DashboardController from '@/actions/App/Http/Controllers/Admin/DashboardController';
import MessageController from '@/actions/App/Http/Controllers/Admin/MessageController';
import PageController from '@/actions/App/Http/Controllers/Admin/PageController';
import TaxonomyController from '@/actions/App/Http/Controllers/Admin/TaxonomyController';
import UserController from '@/actions/App/Http/Controllers/Admin/UserController';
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

    if (can.value.staff) {
        items.push(
            {
                title: 'Comentários',
                href: CommentController.index(),
                icon: MessageSquare,
                badge: Number(page.props.reportedComments ?? 0),
            },
            {
                title: 'Mensagens',
                href: MessageController.index(),
                icon: Mail,
                badge: Number(page.props.unreadMessages ?? 0),
            },
            {
                title: 'Produtores',
                href: CreatorController.index(),
                icon: UserRound,
            },
            {
                title: 'Gêneros, tags e estilos',
                href: TaxonomyController.index(),
                icon: Tags,
            },
            { title: 'Páginas', href: PageController.index(), icon: FileText },
        );
    }

    if (can.value.admin) {
        items.push({
            title: 'Usuários',
            href: UserController.index(),
            icon: Users,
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
                        <!-- Leitor não usa o painel: o logo leva ao site -->
                        <Link
                            :href="
                                can?.usePanel ? DashboardController() : home()
                            "
                        >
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
