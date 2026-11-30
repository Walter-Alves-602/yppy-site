<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import Pagination from '@/components/admin/Pagination.vue';
import Heading from '@/components/Heading.vue';
import { show } from '@/routes/wallet';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Carteira de Pólen', href: show() }],
    },
});

defineProps<{
    balance: number;
    earnedToday: number;
    rules: {
        like: number;
        comment: number;
        share: number;
        dailyLimit: number;
        shareDailyLimit: number;
    };
    entries: {
        data: {
            id: number;
            amount: number;
            reason: string;
            asAuthor: boolean;
            reversed: boolean;
            work: { title: string; url: string } | null;
            createdAt: string | null;
        }[];
        links: { url: string | null; label: string; active: boolean }[];
    };
}>();

const when = (iso: string | null) =>
    iso
        ? new Intl.DateTimeFormat('pt-BR', {
              dateStyle: 'short',
              timeStyle: 'short',
          }).format(new Date(iso))
        : '';
</script>

<template>
    <Head title="Carteira de Pólen" />

    <div class="space-y-6">
        <Heading
            variant="small"
            title="Carteira de Pólen"
            description="Só você vê o seu saldo e o seu histórico."
        />

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="rounded-2xl border p-5">
                <p class="text-sm text-muted-foreground">Saldo</p>
                <p class="mt-1 text-4xl font-bold">
                    {{ balance }}
                    <span class="text-lg font-normal">Pólen</span>
                </p>
            </div>
            <div class="rounded-2xl border p-5">
                <p class="text-sm text-muted-foreground">Ganho hoje</p>
                <p class="mt-1 text-4xl font-bold">
                    {{ earnedToday }}
                    <span class="text-lg font-normal text-muted-foreground"
                        >/ {{ rules.dailyLimit }}</span
                    >
                </p>
            </div>
        </div>

        <section class="rounded-2xl border p-5 text-sm">
            <h2 class="font-bold">Como ganhar Pólen</h2>
            <ul class="mt-2 list-inside list-disc space-y-1">
                <li>
                    Curtir um capítulo: +{{ rules.like }} (uma vez por capítulo)
                </li>
                <li>
                    Comentar: +{{ rules.comment }} (uma vez por capítulo ou obra
                    por dia)
                </li>
                <li>
                    Compartilhar: +{{ rules.share }} quando alguém abrir o seu
                    link (até {{ rules.shareDailyLimit }} por dia)
                </li>
            </ul>
            <p class="mt-2 text-muted-foreground">
                O autor da HQ também ganha a cada ação. Limite de
                {{ rules.dailyLimit }} Pólen por dia. Comentários removidos pela
                moderação têm o Pólen estornado. Obras da área infantil não
                geram Pólen.
            </p>
        </section>

        <section>
            <h2 class="mb-3 font-bold">Histórico</h2>
            <p
                v-if="!entries.data.length"
                class="rounded-2xl border p-5 text-sm text-muted-foreground"
            >
                Nada por aqui ainda. Curta, comente e compartilhe as HQs para
                começar a juntar Pólen!
            </p>
            <ul v-else class="divide-y rounded-2xl border">
                <li
                    v-for="e in entries.data"
                    :key="e.id"
                    class="flex items-center gap-3 p-3 text-sm"
                >
                    <div class="min-w-0 flex-1">
                        <p :class="{ 'line-through': e.reversed }">
                            {{ e.reason }}
                            <span
                                v-if="e.asAuthor"
                                class="ml-1 rounded-full bg-muted px-2 py-0.5 text-xs"
                                >como autor</span
                            >
                        </p>
                        <p class="truncate text-muted-foreground">
                            <a
                                v-if="e.work"
                                :href="e.work.url"
                                class="underline underline-offset-4"
                                >{{ e.work.title }}</a
                            >
                            · {{ when(e.createdAt) }}
                        </p>
                    </div>
                    <span
                        :class="[
                            'font-bold tabular-nums',
                            e.amount < 0 ? 'text-destructive' : '',
                        ]"
                        >{{ e.amount > 0 ? '+' : '' }}{{ e.amount }}</span
                    >
                </li>
            </ul>
            <div class="mt-3">
                <Pagination :links="entries.links" />
            </div>
        </section>
    </div>
</template>
