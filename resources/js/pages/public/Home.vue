<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import BrandY from '@/components/public/BrandY.vue';
import WorkCard from '@/components/public/WorkCard.vue';
import type { WorkCardData } from '@/components/public/WorkCard.vue';

defineProps<{
    forYou: WorkCardData[];
    featured: WorkCardData[];
    popular: WorkCardData[];
    popularPeriod: 'month' | 'all';
    latestChapters: {
        title: string;
        url: string;
        publishedAt: string | null;
        work: { title: string; url: string; cover: string | null };
    }[];
}>();

const formatDate = (iso: string | null) =>
    iso
        ? new Intl.DateTimeFormat('pt-BR', { dateStyle: 'medium' }).format(
              new Date(iso),
          )
        : '';

const areas = [
    {
        title: 'Obras licenciadas',
        text: 'Histórias publicadas em parceria com a Yppy.',
        href: '/leronline?vinculo=licenciadas',
    },
    {
        title: 'Produção independente',
        text: 'Novos talentos selecionados pela curadoria da Yppy.',
        href: '/leronline?vinculo=independentes',
    },
    {
        title: 'Área infantil',
        text: 'Quadrinhos com classificação livre para crianças.',
        href: '/infantil',
    },
];
</script>

<template>
    <Head title="Início" />

    <!-- Hero conforme a aplicação "Site" do manual de marca (pág. 42) -->
    <section class="relative overflow-hidden bg-site-band">
        <BrandY
            class="absolute -top-6 right-[8%] hidden h-48 rotate-12 text-site-band-strong md:block"
        />
        <BrandY
            class="absolute right-[24%] -bottom-10 hidden h-32 -rotate-12 text-site-band-strong lg:block"
        />
        <BrandY
            class="absolute top-10 right-[40%] hidden h-16 rotate-6 text-site-band-strong xl:block"
        />

        <div
            class="relative mx-auto grid max-w-6xl gap-6 px-4 py-14 sm:px-6 md:grid-cols-2 md:items-center md:py-20"
        >
            <div>
                <h1
                    class="font-display text-5xl leading-[1.05] text-site-link sm:text-6xl"
                >
                    Criamos histórias que transformam
                </h1>
                <div class="mt-8 flex flex-wrap gap-3">
                    <Link
                        href="/sobre"
                        class="rounded-full bg-yppy-roxo px-6 py-3 font-bold text-white hover:bg-site-fg hover:text-site-bg"
                    >
                        Conheça a Yppy
                    </Link>
                    <Link
                        href="/leronline"
                        class="rounded-full border-2 border-site-link bg-site-bg px-6 py-3 font-bold text-site-link hover:bg-yppy-roxo hover:text-white"
                    >
                        Ler online
                    </Link>
                </div>
            </div>
            <p class="text-xl leading-relaxed md:text-2xl">
                Desenvolvendo talentos, projetos e experiências criativas com
                <mark class="rounded-md bg-site-bg px-1.5 text-site-fg">
                    impacto positivo e propósito.
                </mark>
            </p>
        </div>
    </section>

    <div class="mx-auto max-w-6xl space-y-16 px-4 py-14 sm:px-6">
        <!-- Acesso direto às áreas do catálogo -->
        <nav aria-label="Áreas do catálogo">
            <ul class="grid gap-4 sm:grid-cols-3">
                <li v-for="area in areas" :key="area.href">
                    <Link
                        :href="area.href"
                        class="block h-full rounded-3xl border-2 border-site-border p-5 hover:border-site-link"
                    >
                        <span class="font-display text-2xl text-site-link">{{
                            area.title
                        }}</span>
                        <span class="mt-1 block text-site-muted">{{
                            area.text
                        }}</span>
                    </Link>
                </li>
            </ul>
        </nav>

        <section v-if="latestChapters.length" aria-labelledby="novos-capitulos">
            <div class="flex items-baseline justify-between gap-4">
                <h2
                    id="novos-capitulos"
                    class="font-mono text-2xl text-site-link sm:text-3xl"
                >
                    Capítulos novos
                </h2>
                <Link
                    href="/leronline"
                    class="text-sm text-site-link underline underline-offset-4"
                >
                    Ver todas as obras
                </Link>
            </div>
            <ul class="mt-6 grid gap-3 sm:grid-cols-2">
                <li v-for="chapter in latestChapters" :key="chapter.url">
                    <Link
                        :href="chapter.url"
                        class="flex items-center gap-4 rounded-2xl border border-site-border p-3 transition-colors hover:border-site-link hover:bg-site-card"
                    >
                        <img
                            v-if="chapter.work.cover"
                            :src="chapter.work.cover"
                            alt=""
                            width="56"
                            height="84"
                            loading="lazy"
                            class="h-21 w-14 shrink-0 rounded-lg object-cover"
                        />
                        <span class="min-w-0">
                            <span class="block truncate font-bold">{{
                                chapter.work.title
                            }}</span>
                            <span class="block text-site-muted">{{
                                chapter.title
                            }}</span>
                            <span class="block text-xs text-site-muted">{{
                                formatDate(chapter.publishedAt)
                            }}</span>
                        </span>
                    </Link>
                </li>
            </ul>
        </section>

        <section v-if="forYou.length" aria-labelledby="para-voce">
            <h2
                id="para-voce"
                class="font-mono text-2xl text-site-link sm:text-3xl"
            >
                Recomendadas para você
            </h2>
            <p class="mt-1 text-sm text-site-muted">
                Com base nos gêneros e estilos do que você leu.
            </p>
            <ul
                class="mt-6 grid grid-cols-2 gap-x-5 gap-y-8 sm:grid-cols-3 lg:grid-cols-6"
            >
                <li v-for="work in forYou" :key="work.slug">
                    <WorkCard :work="work" />
                </li>
            </ul>
        </section>

        <section v-if="featured.length" aria-labelledby="destaques">
            <h2
                id="destaques"
                class="font-mono text-2xl text-site-link sm:text-3xl"
            >
                Destaques
            </h2>
            <ul
                class="mt-6 grid grid-cols-2 gap-x-5 gap-y-8 sm:grid-cols-3 lg:grid-cols-6"
            >
                <li v-for="work in featured" :key="work.slug">
                    <WorkCard :work="work" />
                </li>
            </ul>
        </section>

        <section v-if="popular.length" aria-labelledby="mais-lidas">
            <h2
                id="mais-lidas"
                class="font-mono text-2xl text-site-link sm:text-3xl"
            >
                {{
                    popularPeriod === 'month'
                        ? 'Mais lidas do mês'
                        : 'Mais lidas'
                }}
            </h2>
            <ul
                class="mt-6 grid grid-cols-2 gap-x-5 gap-y-8 sm:grid-cols-3 lg:grid-cols-6"
            >
                <li v-for="work in popular" :key="work.slug">
                    <WorkCard :work="work" />
                </li>
            </ul>
        </section>

        <section
            class="relative overflow-hidden rounded-3xl bg-yppy-roxo px-6 py-10 text-white sm:px-10"
            aria-labelledby="publique"
        >
            <BrandY
                class="absolute -right-4 -bottom-8 h-40 rotate-12 text-white/15"
            />
            <h2 id="publique" class="font-display text-3xl sm:text-4xl">
                Tem uma história para contar?
            </h2>
            <p class="mt-3 max-w-xl text-lg">
                A Yppy acolhe obras autorais e ajuda novos talentos a crescer.
                Conheça as formas de publicar com a gente.
            </p>
            <div class="mt-6 flex flex-wrap gap-3">
                <Link
                    href="/quero-ser-autor"
                    class="inline-block rounded-full bg-white px-6 py-3 font-bold text-yppy-roxo hover:bg-black hover:text-white"
                >
                    Quero publicar minha HQ
                </Link>
                <Link
                    href="/colabore-com-a-yppy"
                    class="inline-block rounded-full border-2 border-white px-6 py-3 font-bold text-white hover:bg-white hover:text-yppy-roxo"
                >
                    Outras formas de colaborar
                </Link>
            </div>
        </section>
    </div>
</template>
