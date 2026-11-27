<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Search } from '@lucide/vue';
import { computed, reactive, watch } from 'vue';
import WorkCard from '@/components/public/WorkCard.vue';
import type { WorkCardData } from '@/components/public/WorkCard.vue';

type Option = { value: string; label: string };

const props = defineProps<{
    works: WorkCardData[];
    pagination: {
        currentPage: number;
        lastPage: number;
        total: number;
        previousUrl: string | null;
        nextUrl: string | null;
    };
    filters: { q: string; genero: string; status: string; ordem: string };
    genres: { slug: string; name: string }[];
    statuses: Option[];
    sorts: Option[];
}>();

const form = reactive({ ...props.filters });

const hasFilters = computed(() => !!(form.q || form.genero || form.status));

let searchTimer: ReturnType<typeof setTimeout> | undefined;

const apply = () => {
    // Só manda na URL o que está preenchido (e a ordem, se não for a padrão).
    const query = Object.fromEntries(
        Object.entries(form).filter(
            ([key, value]) =>
                value !== '' && !(key === 'ordem' && value === 'atualizadas'),
        ),
    );

    router.get('/leronline', query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

watch(
    () => [form.genero, form.status, form.ordem],
    () => apply(),
);

watch(
    () => form.q,
    () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(apply, 350);
    },
);

const clear = () => {
    Object.assign(form, { q: '', genero: '', status: '' });
};
</script>

<template>
    <Head title="Ler online" />

    <div class="bg-site-band">
        <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6">
            <h1 class="font-display text-4xl text-site-link sm:text-5xl">
                Ler online
            </h1>
            <p class="mt-2 max-w-2xl text-lg">
                Histórias autorais de novos e experientes talentos, para ler de
                graça.
            </p>

            <form
                class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-[2fr_1fr_1fr_1fr]"
                role="search"
                @submit.prevent="apply"
            >
                <label class="relative block">
                    <span class="sr-only">Buscar por título</span>
                    <Search
                        class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-site-muted"
                        aria-hidden="true"
                    />
                    <input
                        v-model="form.q"
                        type="search"
                        placeholder="Buscar por título"
                        maxlength="100"
                        class="w-full rounded-full border border-site-border bg-site-bg py-2.5 pr-4 pl-11"
                    />
                </label>

                <label>
                    <span class="sr-only">Gênero</span>
                    <select
                        v-model="form.genero"
                        class="w-full rounded-full border border-site-border bg-site-bg px-4 py-2.5"
                    >
                        <option value="">Todos os gêneros</option>
                        <option
                            v-for="g in genres"
                            :key="g.slug"
                            :value="g.slug"
                        >
                            {{ g.name }}
                        </option>
                    </select>
                </label>

                <label>
                    <span class="sr-only">Situação</span>
                    <select
                        v-model="form.status"
                        class="w-full rounded-full border border-site-border bg-site-bg px-4 py-2.5"
                    >
                        <option value="">Qualquer situação</option>
                        <option
                            v-for="s in statuses"
                            :key="s.value"
                            :value="s.value"
                        >
                            {{ s.label }}
                        </option>
                    </select>
                </label>

                <label>
                    <span class="sr-only">Ordenar por</span>
                    <select
                        v-model="form.ordem"
                        class="w-full rounded-full border border-site-border bg-site-bg px-4 py-2.5"
                    >
                        <option
                            v-for="s in sorts"
                            :key="s.value"
                            :value="s.value"
                        >
                            {{ s.label }}
                        </option>
                    </select>
                </label>
            </form>
        </div>
    </div>

    <section class="mx-auto max-w-6xl px-4 py-10 sm:px-6" aria-live="polite">
        <p class="text-sm text-site-muted">
            {{ pagination.total }}
            {{
                pagination.total === 1 ? 'obra encontrada' : 'obras encontradas'
            }}
            <button
                v-if="hasFilters"
                type="button"
                class="ml-2 text-site-link underline underline-offset-4"
                @click="clear"
            >
                Limpar filtros
            </button>
        </p>

        <div
            v-if="!works.length"
            class="mt-10 rounded-3xl bg-site-card p-10 text-center"
        >
            <p class="text-lg">Nenhuma obra encontrada com esses filtros.</p>
        </div>

        <ul
            v-else
            class="mt-6 grid grid-cols-2 gap-x-5 gap-y-8 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5"
        >
            <li v-for="(work, i) in works" :key="work.slug">
                <WorkCard :work="work" :eager="i < 5" />
            </li>
        </ul>

        <nav
            v-if="pagination.lastPage > 1"
            class="mt-12 flex items-center justify-center gap-4"
            aria-label="Paginação"
        >
            <Link
                v-if="pagination.previousUrl"
                :href="pagination.previousUrl"
                preserve-scroll
                class="rounded-full border-2 border-site-link px-5 py-2 font-bold text-site-link hover:bg-yppy-roxo hover:text-white"
            >
                ← Anterior
            </Link>
            <span class="text-sm text-site-muted">
                Página {{ pagination.currentPage }} de {{ pagination.lastPage }}
            </span>
            <Link
                v-if="pagination.nextUrl"
                :href="pagination.nextUrl"
                class="rounded-full border-2 border-site-link px-5 py-2 font-bold text-site-link hover:bg-yppy-roxo hover:text-white"
            >
                Próxima →
            </Link>
        </nav>
    </section>
</template>
