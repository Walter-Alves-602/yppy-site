<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { reactive, watch } from 'vue';
import DashboardController from '@/actions/App/Http/Controllers/Admin/DashboardController';
import WorkController from '@/actions/App/Http/Controllers/Admin/WorkController';
import Pagination from '@/components/admin/Pagination.vue';
import ReviewStatusBadge from '@/components/admin/ReviewStatusBadge.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Painel', href: DashboardController() },
            { title: 'Obras', href: WorkController.index() },
        ],
    },
});

const props = defineProps<{
    works: {
        data: {
            id: number;
            title: string;
            cover: string | null;
            status: string;
            reviewStatus: string;
            reviewStatusLabel: string;
            chapters: number;
            updatedAt: string | null;
        }[];
        links: { url: string | null; label: string; active: boolean }[];
        total: number;
    };
    filters: { q: string; curadoria: string };
    reviewStatuses: { value: string; label: string }[];
    canCreate: boolean;
    removed: { id: number; title: string; deletedAt: string | null }[];
}>();

const restore = (work: { id: number; title: string }) => {
    if (confirm(`Restaurar "${work.title}"? Ela volta ao site como estava.`)) {
        router.post(WorkController.restore.url(work.id));
    }
};

const form = reactive({ ...props.filters });
let timer: ReturnType<typeof setTimeout> | undefined;

const apply = () =>
    router.get(
        WorkController.index().url,
        Object.fromEntries(Object.entries(form).filter(([, v]) => v !== '')),
        { preserveState: true, replace: true },
    );

watch(() => form.curadoria, apply);
watch(
    () => form.q,
    () => {
        clearTimeout(timer);
        timer = setTimeout(apply, 350);
    },
);

const formatDate = (iso: string | null) =>
    iso
        ? new Intl.DateTimeFormat('pt-BR', { dateStyle: 'short' }).format(
              new Date(iso),
          )
        : '';
</script>

<template>
    <Head title="Obras" />

    <div class="space-y-6 p-4 md:p-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <Heading
                title="Obras"
                :description="`${works.total} obra(s) encontrada(s)`"
            />
            <Button v-if="canCreate" as-child>
                <Link :href="WorkController.create()">Nova obra</Link>
            </Button>
        </div>

        <div class="flex flex-wrap gap-3">
            <label class="min-w-60 flex-1">
                <span class="sr-only">Buscar por título</span>
                <Input
                    v-model="form.q"
                    type="search"
                    placeholder="Buscar por título"
                />
            </label>
            <label>
                <span class="sr-only">Situação na curadoria</span>
                <select
                    v-model="form.curadoria"
                    class="h-9 rounded-md border bg-background px-3 text-sm"
                >
                    <option value="">Todas as situações</option>
                    <option
                        v-for="s in reviewStatuses"
                        :key="s.value"
                        :value="s.value"
                    >
                        {{ s.label }}
                    </option>
                </select>
            </label>
        </div>

        <p
            v-if="!works.data.length"
            class="rounded-2xl border p-8 text-center text-muted-foreground"
        >
            Nenhuma obra encontrada.
        </p>

        <ul v-else class="divide-y rounded-2xl border">
            <li v-for="work in works.data" :key="work.id">
                <Link
                    :href="WorkController.edit(work.id)"
                    class="flex items-center gap-4 p-3 transition-colors hover:bg-muted/50"
                >
                    <img
                        v-if="work.cover"
                        :src="work.cover"
                        alt=""
                        class="h-16 w-11 shrink-0 rounded-md object-cover"
                        loading="lazy"
                    />
                    <div
                        v-else
                        class="h-16 w-11 shrink-0 rounded-md bg-muted"
                    />
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-bold">{{ work.title }}</p>
                        <p class="text-sm text-muted-foreground">
                            {{ work.status }} · {{ work.chapters }} capítulo(s)
                            · atualizada em {{ formatDate(work.updatedAt) }}
                        </p>
                    </div>
                    <ReviewStatusBadge
                        :status="work.reviewStatus"
                        :label="work.reviewStatusLabel"
                    />
                </Link>
            </li>
        </ul>

        <Pagination :links="works.links" />

        <!-- Lixeira (só administradores) -->
        <details v-if="removed.length" class="rounded-2xl border p-4">
            <summary class="cursor-pointer font-bold">
                Obras removidas ({{ removed.length }})
            </summary>
            <p class="mt-2 text-sm text-muted-foreground">
                Obras removidas não aparecem no site. Restaurar traz de volta a
                obra com todos os capítulos.
            </p>
            <ul class="mt-3 divide-y">
                <li
                    v-for="work in removed"
                    :key="work.id"
                    class="flex flex-wrap items-center justify-between gap-3 py-2"
                >
                    <div class="min-w-0">
                        <p class="truncate font-medium">{{ work.title }}</p>
                        <p class="text-sm text-muted-foreground">
                            Removida em {{ formatDate(work.deletedAt) }}
                        </p>
                    </div>
                    <Button variant="outline" size="sm" @click="restore(work)"
                        >Restaurar</Button
                    >
                </li>
            </ul>
        </details>
    </div>
</template>
