<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { BookOpen, Eye, Star } from '@lucide/vue';
import CommentList from '@/components/public/CommentList.vue';
import type { PublicComment } from '@/components/public/CommentList.vue';
import ReviewBanner from '@/components/public/ReviewBanner.vue';

type Props = {
    work: {
        slug: string;
        title: string;
        alternativeTitle: string | null;
        synopsis: string | null;
        cover: string | null;
        coverFull: string | null;
        status: string;
        statusLabel: string;
        ageRating: string | null;
        isAdult: boolean;
        releaseYear: number | null;
        views: number;
        ratingAvg: number;
        ratingCount: number;
        isPublished: boolean;
        reviewStatus: string;
        creators: {
            slug: string;
            name: string;
            role: string;
            roleLabel: string;
        }[];
        genres: { slug: string; name: string }[];
        tags: { slug: string; name: string }[];
        links: { label: string; url: string }[];
    };
    chapters: {
        slug: string;
        title: string;
        url: string;
        publishedAt: string | null;
        views: number;
    }[];
    firstChapterUrl: string | null;
    continueReading: { title: string; url: string } | null;
    comments: PublicComment[];
};

const props = defineProps<Props>();

const number = new Intl.NumberFormat('pt-BR');
const formatDate = (iso: string | null) =>
    iso
        ? new Intl.DateTimeFormat('pt-BR', { dateStyle: 'medium' }).format(
              new Date(iso),
          )
        : '';

// Agrupa funções da mesma pessoa: "Roteiro e Arte".
const credits = Object.values(
    props.work.creators.reduce<
        Record<string, { name: string; roles: string[] }>
    >((acc, c) => {
        (acc[c.slug] ??= { name: c.name, roles: [] }).roles.push(c.roleLabel);

        return acc;
    }, {}),
);
</script>

<template>
    <Head :title="work.title" />

    <ReviewBanner v-if="!work.isPublished" :status="work.reviewStatus" />

    <article>
        <!-- Topo: faixa rosa clara, como o hero do manual -->
        <div class="bg-yppy-rosa-65/60">
            <div
                class="mx-auto grid max-w-6xl gap-8 px-4 py-10 sm:px-6 md:grid-cols-[280px_1fr] md:py-14"
            >
                <div class="mx-auto w-56 md:w-full">
                    <img
                        v-if="work.cover"
                        :src="work.cover"
                        :alt="`Capa de ${work.title}`"
                        class="aspect-[2/3] w-full rounded-3xl bg-white object-cover"
                        width="280"
                        height="420"
                    />
                    <div
                        v-else
                        class="flex aspect-[2/3] items-center justify-center rounded-3xl bg-white text-black/40"
                    >
                        Sem capa
                    </div>
                </div>

                <div class="flex flex-col justify-center">
                    <p class="font-mono text-sm text-black/70">
                        {{ work.statusLabel }}
                        <template v-if="work.releaseYear">
                            · {{ work.releaseYear }}</template
                        >
                        <template v-if="work.ageRating">
                            ·
                            {{
                                work.ageRating === 'L'
                                    ? 'Livre'
                                    : `${work.ageRating} anos`
                            }}</template
                        >
                    </p>

                    <h1
                        class="mt-2 font-display text-4xl leading-tight text-yppy-roxo sm:text-5xl"
                    >
                        {{ work.title }}
                    </h1>
                    <p v-if="work.alternativeTitle" class="mt-1 text-black/60">
                        {{ work.alternativeTitle }}
                    </p>

                    <p v-if="credits.length" class="mt-4 text-lg">
                        <span v-for="(credit, i) in credits" :key="credit.name">
                            <template v-if="i">, </template>
                            <strong>{{ credit.name }}</strong>
                            <span class="text-black/60">
                                ({{ credit.roles.join(' e ') }})</span
                            >
                        </span>
                    </p>

                    <ul
                        v-if="work.genres.length || work.tags.length"
                        class="mt-4 flex flex-wrap gap-2"
                        aria-label="Gêneros"
                    >
                        <li
                            v-for="genre in work.genres"
                            :key="genre.slug"
                            class="rounded-full bg-yppy-rosa px-3 py-1 text-sm"
                        >
                            {{ genre.name }}
                        </li>
                        <li
                            v-for="tag in work.tags"
                            :key="tag.slug"
                            class="rounded-full border border-yppy-magenta px-3 py-1 text-sm"
                        >
                            {{ tag.name }}
                        </li>
                    </ul>

                    <dl
                        class="mt-5 flex flex-wrap gap-x-6 gap-y-2 text-sm text-black/70"
                    >
                        <div
                            v-if="work.ratingCount"
                            class="flex items-center gap-1.5"
                        >
                            <dt class="sr-only">Nota</dt>
                            <Star
                                class="size-4 fill-yppy-amarelo text-yppy-amarelo"
                                aria-hidden="true"
                            />
                            <dd>
                                <strong class="text-black">{{
                                    work.ratingAvg.toFixed(1).replace('.', ',')
                                }}</strong>
                                ({{ work.ratingCount }}
                                {{ work.ratingCount === 1 ? 'voto' : 'votos' }})
                            </dd>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <dt class="sr-only">Leituras</dt>
                            <Eye class="size-4" aria-hidden="true" />
                            <dd>{{ number.format(work.views) }} leituras</dd>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <dt class="sr-only">Capítulos</dt>
                            <BookOpen class="size-4" aria-hidden="true" />
                            <dd>
                                {{ chapters.length }}
                                {{
                                    chapters.length === 1
                                        ? 'capítulo'
                                        : 'capítulos'
                                }}
                            </dd>
                        </div>
                    </dl>

                    <div class="mt-7 flex flex-wrap gap-3">
                        <Link
                            v-if="continueReading"
                            :href="continueReading.url"
                            class="rounded-full bg-yppy-roxo px-6 py-3 font-bold text-white transition-colors hover:bg-black"
                        >
                            Continuar: {{ continueReading.title }}
                        </Link>
                        <Link
                            v-if="firstChapterUrl"
                            :href="firstChapterUrl"
                            class="rounded-full px-6 py-3 font-bold transition-colors"
                            :class="
                                continueReading
                                    ? 'border-2 border-yppy-roxo text-yppy-roxo hover:bg-yppy-roxo hover:text-white'
                                    : 'bg-yppy-roxo text-white hover:bg-black'
                            "
                        >
                            Ler do início
                        </Link>
                    </div>
                </div>
            </div>
        </div>

        <div
            class="mx-auto grid max-w-6xl gap-12 px-4 py-12 sm:px-6 lg:grid-cols-[1fr_340px]"
        >
            <div class="space-y-12">
                <section v-if="work.synopsis" aria-labelledby="sinopse">
                    <h2 id="sinopse" class="font-mono text-2xl text-yppy-roxo">
                        Sinopse
                    </h2>
                    <p class="mt-4 text-lg leading-relaxed whitespace-pre-line">
                        {{ work.synopsis }}
                    </p>
                </section>

                <CommentList :comments="comments" />
            </div>

            <aside class="space-y-10">
                <section aria-labelledby="capitulos">
                    <h2
                        id="capitulos"
                        class="font-mono text-2xl text-yppy-roxo"
                    >
                        Capítulos
                    </h2>
                    <p v-if="!chapters.length" class="mt-4 text-black/60">
                        Nenhum capítulo publicado ainda.
                    </p>
                    <ol
                        v-else
                        class="mt-4 divide-y divide-black/5 overflow-hidden rounded-2xl border border-black/10"
                    >
                        <li v-for="chapter in chapters" :key="chapter.slug">
                            <Link
                                :href="chapter.url"
                                class="flex items-baseline justify-between gap-3 px-4 py-3 transition-colors hover:bg-yppy-rosa-65/50"
                            >
                                <span>{{ chapter.title }}</span>
                                <span class="shrink-0 text-xs text-black/50">{{
                                    formatDate(chapter.publishedAt)
                                }}</span>
                            </Link>
                        </li>
                    </ol>
                </section>

                <section
                    v-if="work.links.length"
                    aria-labelledby="onde-encontrar"
                >
                    <h2
                        id="onde-encontrar"
                        class="font-mono text-2xl text-yppy-roxo"
                    >
                        Onde encontrar
                    </h2>
                    <ul class="mt-4 space-y-2">
                        <li v-for="link in work.links" :key="link.url">
                            <a
                                :href="link.url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="text-yppy-roxo underline underline-offset-4 hover:text-yppy-magenta"
                            >
                                {{ link.label }}
                            </a>
                        </li>
                    </ul>
                </section>
            </aside>
        </div>
    </article>
</template>
