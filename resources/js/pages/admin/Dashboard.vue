<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import CurationController from '@/actions/App/Http/Controllers/Admin/CurationController';
import DashboardController from '@/actions/App/Http/Controllers/Admin/DashboardController';
import MessageController from '@/actions/App/Http/Controllers/Admin/MessageController';
import WorkController from '@/actions/App/Http/Controllers/Admin/WorkController';
import ReviewStatusBadge from '@/components/admin/ReviewStatusBadge.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Painel', href: DashboardController() }],
    },
});

const props = defineProps<{
    works: { status: string; label: string; total: number }[];
    pending: {
        works: number;
        chapters: number;
        revisions: number;
        applications: number;
    } | null;
    unreadMessages: number | null;
    canCreate: boolean;
}>();

const page = usePage();
const can = computed(() => page.props.auth.can);
const totalPending = computed(() =>
    props.pending ? Object.values(props.pending).reduce((a, b) => a + b, 0) : 0,
);
</script>

<template>
    <Head title="Painel" />

    <div class="space-y-8 p-4 md:p-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <Heading
                :title="`Olá, ${page.props.auth.user.name.split(' ')[0]}!`"
                :description="
                    can.staff
                        ? 'Painel da equipe Yppy'
                        : 'Aqui você cadastra suas obras e acompanha a curadoria.'
                "
            />
            <Button v-if="canCreate" as-child>
                <Link :href="WorkController.create()">Nova obra</Link>
            </Button>
        </div>

        <section v-if="pending" aria-labelledby="curadoria-titulo">
            <h2 id="curadoria-titulo" class="mb-3 font-bold">
                Aguardando curadoria
            </h2>
            <Link
                :href="CurationController.index()"
                class="block rounded-2xl border p-5 transition-colors hover:border-primary"
            >
                <p class="text-3xl font-bold">{{ totalPending }}</p>
                <p class="mt-1 text-sm text-muted-foreground">
                    {{ pending.works }} obra(s) ·
                    {{ pending.chapters }} capítulo(s) ·
                    {{ pending.revisions }} alteração(ões) ·
                    {{ pending.applications }} pedido(s) de autor
                </p>
            </Link>
        </section>

        <section aria-labelledby="obras-titulo">
            <h2 id="obras-titulo" class="mb-3 font-bold">
                {{ can.staff ? 'Obras' : 'Minhas obras' }}
            </h2>
            <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <li v-for="item in works" :key="item.status">
                    <Link
                        :href="
                            WorkController.index({
                                query: { curadoria: item.status },
                            })
                        "
                        class="block rounded-2xl border p-5 transition-colors hover:border-primary"
                    >
                        <ReviewStatusBadge
                            :status="item.status"
                            :label="item.label"
                        />
                        <p class="mt-3 text-3xl font-bold">{{ item.total }}</p>
                    </Link>
                </li>
            </ul>
        </section>

        <section v-if="unreadMessages !== null" aria-labelledby="msg-titulo">
            <h2 id="msg-titulo" class="mb-3 font-bold">Contato</h2>
            <Link
                :href="MessageController.index()"
                class="block rounded-2xl border p-5 transition-colors hover:border-primary"
            >
                <p class="text-3xl font-bold">{{ unreadMessages }}</p>
                <p class="mt-1 text-sm text-muted-foreground">
                    mensagem(ns) não lida(s) pelo formulário de contato
                </p>
            </Link>
        </section>
    </div>
</template>
