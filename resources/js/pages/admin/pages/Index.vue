<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import DashboardController from '@/actions/App/Http/Controllers/Admin/DashboardController';
import PageController from '@/actions/App/Http/Controllers/Admin/PageController';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Painel', href: DashboardController() },
            { title: 'Páginas', href: PageController.index() },
        ],
    },
});

defineProps<{
    pages: {
        id: number;
        title: string;
        slug: string;
        published: boolean;
        url: string;
        updatedAt: string | null;
    }[];
}>();
</script>

<template>
    <Head title="Páginas" />

    <div class="max-w-4xl space-y-6 p-4 md:p-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <Heading
                title="Páginas institucionais"
                description="Sobre, Colabore, regulamentos... (o Contato tem formulário próprio)."
            />
            <Button as-child>
                <Link :href="PageController.create()">Nova página</Link>
            </Button>
        </div>

        <ul class="divide-y rounded-2xl border">
            <li v-for="p in pages" :key="p.id">
                <Link
                    :href="PageController.edit(p.id)"
                    class="flex items-center gap-4 p-4 hover:bg-muted/50"
                >
                    <span class="min-w-0 flex-1">
                        <span class="block font-bold">{{ p.title }}</span>
                        <span class="block text-sm text-muted-foreground"
                            >/{{ p.slug }}</span
                        >
                    </span>
                    <span
                        class="rounded-full px-2.5 py-0.5 text-xs font-bold"
                        :class="
                            p.published ? 'bg-yppy-roxo text-white' : 'bg-muted'
                        "
                    >
                        {{ p.published ? 'Publicada' : 'Rascunho' }}
                    </span>
                </Link>
            </li>
        </ul>
    </div>
</template>
