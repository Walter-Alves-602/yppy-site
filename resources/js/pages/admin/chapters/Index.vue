<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import ChapterController from '@/actions/App/Http/Controllers/Admin/ChapterController';
import DashboardController from '@/actions/App/Http/Controllers/Admin/DashboardController';
import WorkController from '@/actions/App/Http/Controllers/Admin/WorkController';
import ReviewStatusBadge from '@/components/admin/ReviewStatusBadge.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';

defineProps<{
    work: { id: number; title: string };
    chapters: {
        id: number;
        title: string;
        position: number;
        pages: number;
        reviewStatus: string;
        reviewStatusLabel: string;
        publishedAt: string | null;
        canEdit: boolean;
    }[];
    canCreate: boolean;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Painel', href: DashboardController() },
            { title: 'Obras', href: WorkController.index() },
            { title: 'Capítulos', href: '#' },
        ],
    },
});
</script>

<template>
    <Head :title="`Capítulos: ${work.title}`" />

    <div class="max-w-4xl space-y-6 p-4 md:p-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <Heading
                :title="`Capítulos de ${work.title}`"
                description="Todo capítulo novo passa pela curadoria antes de aparecer no site."
            />
            <div class="flex gap-2">
                <Button variant="outline" as-child>
                    <Link :href="WorkController.edit(work.id)"
                        >Dados da obra</Link
                    >
                </Button>
                <Button v-if="canCreate" as-child>
                    <Link :href="ChapterController.create(work.id)"
                        >Novo capítulo</Link
                    >
                </Button>
            </div>
        </div>

        <p
            v-if="!chapters.length"
            class="rounded-2xl border p-8 text-center text-muted-foreground"
        >
            Nenhum capítulo ainda.
        </p>

        <ol v-else class="divide-y rounded-2xl border">
            <li
                v-for="chapter in chapters"
                :key="chapter.id"
                class="flex flex-wrap items-center gap-4 p-4"
            >
                <span class="w-8 text-right text-sm text-muted-foreground">
                    {{ chapter.position }}
                </span>
                <div class="min-w-0 flex-1">
                    <p class="font-bold">{{ chapter.title }}</p>
                    <p class="text-sm text-muted-foreground">
                        {{ chapter.pages }} página(s)
                    </p>
                </div>
                <ReviewStatusBadge
                    :status="chapter.reviewStatus"
                    :label="chapter.reviewStatusLabel"
                />
                <Link
                    v-if="chapter.canEdit"
                    :href="ChapterController.edit(chapter.id)"
                    class="text-sm underline underline-offset-4"
                >
                    Editar
                </Link>
                <span v-else class="text-xs text-muted-foreground">
                    No ar (ajustes com a equipe)
                </span>
            </li>
        </ol>
    </div>
</template>
