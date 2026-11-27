<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import CreatorController from '@/actions/App/Http/Controllers/Admin/CreatorController';
import DashboardController from '@/actions/App/Http/Controllers/Admin/DashboardController';
import Pagination from '@/components/admin/Pagination.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Painel', href: DashboardController() },
            { title: 'Produtores', href: CreatorController.index() },
        ],
    },
});

const props = defineProps<{
    creators: {
        data: {
            id: number;
            name: string;
            photo: string | null;
            works: number;
            account: string | null;
        }[];
        links: { url: string | null; label: string; active: boolean }[];
    };
    q: string;
}>();

const q = ref(props.q);
let timer: ReturnType<typeof setTimeout> | undefined;
watch(q, () => {
    clearTimeout(timer);
    timer = setTimeout(
        () =>
            router.get(
                CreatorController.index().url,
                q.value ? { q: q.value } : {},
                { preserveState: true, replace: true },
            ),
        350,
    );
});
</script>

<template>
    <Head title="Produtores" />

    <div class="max-w-4xl space-y-6 p-4 md:p-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <Heading
                title="Produtores"
                description="Autores, artistas e demais créditos das obras."
            />
            <Button as-child>
                <Link :href="CreatorController.create()">Novo produtor</Link>
            </Button>
        </div>

        <label class="block">
            <span class="sr-only">Buscar por nome</span>
            <Input v-model="q" type="search" placeholder="Buscar por nome" />
        </label>

        <ul class="divide-y rounded-2xl border">
            <li v-for="c in creators.data" :key="c.id">
                <Link
                    :href="CreatorController.edit(c.id)"
                    class="flex items-center gap-4 p-3 hover:bg-muted/50"
                >
                    <img
                        v-if="c.photo"
                        :src="c.photo"
                        alt=""
                        class="size-10 rounded-full object-cover"
                    />
                    <span
                        v-else
                        class="flex size-10 items-center justify-center rounded-full bg-muted text-sm font-bold"
                    >
                        {{ c.name.charAt(0) }}
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate font-bold">{{
                            c.name
                        }}</span>
                        <span class="block text-sm text-muted-foreground">
                            {{ c.works }} obra(s)<template v-if="c.account">
                                · conta: {{ c.account }}</template
                            >
                        </span>
                    </span>
                </Link>
            </li>
        </ul>

        <Pagination :links="creators.links" />
    </div>
</template>
