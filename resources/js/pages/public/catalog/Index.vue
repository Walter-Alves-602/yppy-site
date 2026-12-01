<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Lock, Search } from '@lucide/vue';
import { computed, reactive, ref, watch } from 'vue';
import WorkCard from '@/components/public/WorkCard.vue';
import type { WorkCardData } from '@/components/public/WorkCard.vue';

type Option = { value: string; label: string };
type Named = { slug: string; name: string };
type Filters = {
    q: string;
    vinculo: string;
    estilo: string;
    genero: string;
    tag: string;
    classificacao: string;
    autor: string;
    status: string;
    ordem: string;
};

const props = defineProps<{
    area: 'catalog' | 'kids';
    baseUrl: string;
    works: WorkCardData[];
    pagination: {
        currentPage: number;
        lastPage: number;
        total: number;
        previousUrl: string | null;
        nextUrl: string | null;
    };
    filters: Filters;
    askBirthDate: boolean;
    options: {
        licensings: Option[];
        styles: Named[];
        genres: Named[];
        tags: Named[];
        creators: Named[];
        ratings: Option[];
        statuses: Option[];
        sorts: Option[];
    };
}>();

const isKids = computed(() => props.area === 'kids');
const kidsMode = computed(() => Boolean(usePage().props.kidsMode));
const form = reactive<Filters>({ ...props.filters });

const named = (items: Named[]): Option[] =>
    items.map((o) => ({ value: o.slug, label: o.name }));

// Filtros em selects (a busca e o vínculo têm controles próprios).
const selects = computed(() => {
    const all: {
        key: keyof Filters;
        label: string;
        empty: string;
        items: Option[];
    }[] = [
        {
            key: 'estilo',
            label: 'Estilo',
            empty: 'Todos os estilos',
            items: named(props.options.styles),
        },
        {
            key: 'genero',
            label: 'Gênero',
            empty: 'Todos os gêneros',
            items: named(props.options.genres),
        },
        {
            key: 'tag',
            label: 'Tag',
            empty: 'Todas as tags',
            items: named(props.options.tags),
        },
        {
            key: 'classificacao',
            label: 'Classificação',
            empty: 'Qualquer classificação',
            items: props.options.ratings,
        },
        {
            key: 'autor',
            label: 'Autoria',
            empty: 'Todos os autores',
            items: named(props.options.creators),
        },
        {
            key: 'status',
            label: 'Situação',
            empty: 'Qualquer situação',
            items: props.options.statuses,
        },
    ];

    return all.filter((f) => f.items.length);
});

// Celular: filtros recolhidos atrás de um botão (no computador ficam sempre à mostra).
const filtersOpen = ref(false);
const activeSelects = computed(
    () => selects.value.filter((f) => form[f.key] !== '').length,
);

const hasFilters = computed(() =>
    Object.entries(form).some(
        ([key, value]) => key !== 'ordem' && value !== '',
    ),
);

let searchTimer: ReturnType<typeof setTimeout> | undefined;

const apply = () => {
    // Só manda na URL o que está preenchido (e a ordem, se não for a padrão).
    const query = Object.fromEntries(
        Object.entries(form).filter(
            ([key, value]) =>
                value !== '' && !(key === 'ordem' && value === 'atualizadas'),
        ),
    );

    router.get(props.baseUrl, query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

watch(
    () =>
        Object.entries(form)
            .filter(([key]) => key !== 'q')
            .map(([, value]) => value),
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
    for (const key of Object.keys(form) as (keyof Filters)[]) {
        if (key !== 'ordem') {
            form[key] = '';
        }
    }
};

const sections = computed(() => [
    { value: '', label: 'Todas' },
    ...props.options.licensings,
]);
</script>

<template>
    <Head :title="isKids ? 'Área infantil' : 'Ler online'" />

    <div class="bg-site-band">
        <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6">
            <h1 class="font-display text-4xl text-site-link sm:text-5xl">
                {{ isKids ? 'Área infantil' : 'Ler online' }}
            </h1>
            <p class="mt-2 max-w-2xl text-lg">
                {{
                    isKids
                        ? 'Quadrinhos com classificação livre, pensados para crianças.'
                        : 'Histórias autorais de novos e experientes talentos, para ler de graça.'
                }}
            </p>

            <!-- Convite aos pais (só fora do Modo Infantil) -->
            <Link
                v-if="isKids && !kidsMode"
                href="/infantil/ativar"
                class="mt-5 inline-flex items-center gap-2 rounded-full bg-black px-5 py-2.5 font-bold text-yppy-amarelo hover:bg-yppy-roxo hover:text-white"
            >
                <Lock class="size-4" aria-hidden="true" />
                Pais: ativar o Modo Infantil neste aparelho
            </Link>

            <!-- Seções pelo vínculo com a Yppy -->
            <div
                v-if="!isKids"
                class="mt-6 flex flex-wrap gap-2"
                role="radiogroup"
                aria-label="Seção do catálogo"
            >
                <button
                    v-for="section in sections"
                    :key="section.value"
                    type="button"
                    role="radio"
                    :aria-checked="form.vinculo === section.value"
                    :class="[
                        'rounded-full border-2 px-5 py-2 font-bold',
                        form.vinculo === section.value
                            ? 'border-yppy-roxo bg-yppy-roxo text-white'
                            : 'border-site-link text-site-link hover:bg-site-bg',
                    ]"
                    @click="form.vinculo = section.value"
                >
                    {{ section.label }}
                </button>
            </div>

            <form
                id="filtros-catalogo"
                class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4"
                role="search"
                @submit.prevent="apply"
            >
                <label class="relative block sm:col-span-2">
                    <span class="sr-only">Buscar por título ou autor</span>
                    <Search
                        class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-site-muted"
                        aria-hidden="true"
                    />
                    <input
                        v-model="form.q"
                        type="search"
                        placeholder="Buscar por título ou autor"
                        maxlength="100"
                        class="w-full rounded-full border border-site-border bg-site-bg py-2.5 pr-4 pl-11"
                    />
                </label>

                <button
                    type="button"
                    class="rounded-full border border-site-border bg-site-bg px-4 py-2.5 text-left font-bold sm:hidden"
                    :aria-expanded="filtersOpen"
                    aria-controls="filtros-catalogo"
                    @click="filtersOpen = !filtersOpen"
                >
                    {{ filtersOpen ? 'Esconder filtros' : 'Filtros' }}
                    <template v-if="activeSelects">
                        ({{ activeSelects }})</template
                    >
                </button>

                <label
                    v-for="f in selects"
                    :key="f.key"
                    :class="filtersOpen ? '' : 'hidden sm:block'"
                >
                    <span class="sr-only">{{ f.label }}</span>
                    <select
                        v-model="form[f.key]"
                        class="w-full rounded-full border border-site-border bg-site-bg px-4 py-2.5"
                    >
                        <option value="">{{ f.empty }}</option>
                        <option
                            v-for="item in f.items"
                            :key="item.value"
                            :value="item.value"
                        >
                            {{ item.label }}
                        </option>
                    </select>
                </label>

                <label :class="filtersOpen ? '' : 'hidden sm:block'">
                    <span class="sr-only">Ordenar por</span>
                    <select
                        v-model="form.ordem"
                        class="w-full rounded-full border border-site-border bg-site-bg px-4 py-2.5"
                    >
                        <option
                            v-for="o in options.sorts"
                            :key="o.value"
                            :value="o.value"
                        >
                            {{ o.label }}
                        </option>
                    </select>
                </label>
            </form>
        </div>
    </div>

    <section class="mx-auto max-w-6xl px-4 py-10 sm:px-6" aria-live="polite">
        <p
            v-if="askBirthDate"
            class="mb-4 rounded-2xl bg-site-card p-3 text-sm"
        >
            Quer recomendações com base no que você lê?
            <Link
                href="/settings/profile"
                class="font-bold text-site-link underline underline-offset-4"
                >Informe sua data de nascimento no perfil.</Link
            >
        </p>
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
            <p class="text-lg">
                {{
                    hasFilters
                        ? 'Nenhuma obra encontrada com esses filtros.'
                        : 'Ainda não há obras nesta área.'
                }}
            </p>
            <p v-if="hasFilters" class="mt-2 text-site-muted">
                Tente tirar algum filtro ou buscar por outro termo.
            </p>
            <button
                v-if="hasFilters"
                type="button"
                class="mt-5 rounded-full bg-yppy-roxo px-6 py-2.5 font-bold text-white hover:bg-site-fg hover:text-site-bg"
                @click="clear"
            >
                Limpar filtros
            </button>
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
