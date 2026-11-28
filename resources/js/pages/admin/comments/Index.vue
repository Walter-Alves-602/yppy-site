<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ExternalLink } from '@lucide/vue';
import { reactive, watch } from 'vue';
import CommentController from '@/actions/App/Http/Controllers/Admin/CommentController';
import DashboardController from '@/actions/App/Http/Controllers/Admin/DashboardController';
import Pagination from '@/components/admin/Pagination.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Painel', href: DashboardController() },
            { title: 'Comentários', href: CommentController.index() },
        ],
    },
});

const props = defineProps<{
    comments: {
        data: {
            id: number;
            author: string;
            email: string | null;
            body: string;
            status: string;
            createdAt: string | null;
            isReply: boolean;
            where: { label: string; url: string } | null;
            reports: number;
            reportReasons: string[];
        }[];
        links: { url: string | null; label: string; active: boolean }[];
        total: number;
    };
    filters: { status: string; q: string };
    statuses: { value: string; label: string }[];
}>();

const form = reactive({ ...props.filters });
let timer: ReturnType<typeof setTimeout> | undefined;
const apply = () =>
    router.get(
        CommentController.index().url,
        Object.fromEntries(Object.entries(form).filter(([, v]) => v !== '')),
        { preserveState: true, replace: true },
    );
watch(() => form.status, apply);
watch(
    () => form.q,
    () => {
        clearTimeout(timer);
        timer = setTimeout(apply, 350);
    },
);

const statusLabel = (value: string) =>
    props.statuses.find((s) => s.value === value)?.label ?? value;
const setStatus = (id: number, status: string) =>
    router.put(
        CommentController.update.url(id),
        { status },
        { preserveScroll: true },
    );
const remove = (id: number) => {
    if (confirm('Apagar este comentário?')) {
        router.delete(CommentController.destroy.url(id), {
            preserveScroll: true,
        });
    }
};
const when = (iso: string | null) =>
    iso
        ? new Intl.DateTimeFormat('pt-BR', {
              dateStyle: 'short',
              timeStyle: 'short',
          }).format(new Date(iso))
        : '';
</script>

<template>
    <Head title="Comentários" />

    <div class="max-w-4xl space-y-6 p-4 md:p-6">
        <Heading
            title="Comentários"
            :description="`${comments.total} comentário(s)`"
        />

        <div class="flex flex-wrap gap-3">
            <label class="min-w-60 flex-1">
                <span class="sr-only">Buscar no texto</span>
                <Input
                    v-model="form.q"
                    type="search"
                    placeholder="Buscar no texto"
                />
            </label>
            <label>
                <span class="sr-only">Situação</span>
                <select
                    v-model="form.status"
                    class="h-9 rounded-md border bg-background px-3 text-sm"
                >
                    <option value="">Todas as situações</option>
                    <option value="denunciados">Denunciados</option>
                    <option
                        v-for="s in statuses"
                        :key="s.value"
                        :value="s.value"
                    >
                        {{ s.label }}
                    </option>
                </select>
            </label>
        </div>

        <ul class="space-y-3">
            <li
                v-for="c in comments.data"
                :key="c.id"
                class="space-y-2 rounded-2xl border p-4"
            >
                <div class="flex flex-wrap items-center gap-2 text-sm">
                    <strong>{{ c.author }}</strong>
                    <span v-if="c.email" class="text-muted-foreground">{{
                        c.email
                    }}</span>
                    <span class="text-muted-foreground"
                        >· {{ when(c.createdAt) }}</span
                    >
                    <span v-if="c.isReply" class="text-muted-foreground"
                        >· resposta</span
                    >
                    <span
                        class="ml-auto rounded-full bg-muted px-2 py-0.5 text-xs"
                        >{{ statusLabel(c.status) }}</span
                    >
                </div>
                <p class="whitespace-pre-line">{{ c.body }}</p>
                <div
                    v-if="c.reports"
                    class="rounded-xl border border-destructive/40 bg-destructive/5 p-3 text-sm"
                >
                    <p class="font-bold">
                        {{ c.reports }}
                        {{ c.reports === 1 ? 'denúncia' : 'denúncias' }}
                        <span
                            v-if="c.status === 'pending'"
                            class="font-normal text-muted-foreground"
                            >· saiu do ar automaticamente</span
                        >
                    </p>
                    <ul class="mt-1 list-inside list-disc">
                        <li v-for="(r, i) in c.reportReasons" :key="i">
                            {{ r }}
                        </li>
                    </ul>
                    <p class="mt-1 text-muted-foreground">
                        "Publicar" mantém o comentário e encerra as denúncias.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a
                        v-if="c.where"
                        :href="c.where.url"
                        target="_blank"
                        rel="noopener"
                        class="mr-auto inline-flex items-center gap-1 text-sm underline underline-offset-4"
                    >
                        {{ c.where.label }} <ExternalLink class="size-3.5" />
                    </a>
                    <Button
                        v-if="c.status !== 'approved' || c.reports"
                        size="sm"
                        variant="outline"
                        @click="setStatus(c.id, 'approved')"
                        >{{
                            c.reports && c.status === 'approved'
                                ? 'Manter publicado'
                                : 'Publicar'
                        }}</Button
                    >
                    <Button
                        v-if="c.status !== 'spam'"
                        size="sm"
                        variant="outline"
                        @click="setStatus(c.id, 'spam')"
                        >Marcar como spam</Button
                    >
                    <Button size="sm" variant="ghost" @click="remove(c.id)"
                        >Apagar</Button
                    >
                </div>
            </li>
        </ul>

        <Pagination :links="comments.links" />
    </div>
</template>
