<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { BookOpen, Eye, Star } from '@lucide/vue';
import { computed } from 'vue';
import AgeRatingBadge from '@/components/public/AgeRatingBadge.vue';
import CommentList from '@/components/public/CommentList.vue';
import type {
    CommentInteraction,
    PublicComment,
} from '@/components/public/CommentList.vue';
import RatingInput from '@/components/public/RatingInput.vue';
import ReviewBanner from '@/components/public/ReviewBanner.vue';
import ShareButton from '@/components/public/ShareButton.vue';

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
        ageRatingReason: string | null;
        isKids: boolean;
        isAdult: boolean;
        style: { slug: string; name: string } | null;
        licensing: { value: string; label: string } | null;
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
    interaction: CommentInteraction & {
        rateUrl: string;
        myRating: number | null;
    };
    shareUrl: string | null;
    claimableCreators: { name: string; url: string }[];
};

const props = defineProps<Props>();
const kidsMode = computed(() => Boolean(usePage().props.kidsMode));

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
        Record<string, { slug: string; name: string; roles: string[] }>
    >((acc, c) => {
        (acc[c.slug] ??= { slug: c.slug, name: c.name, roles: [] }).roles.push(
            c.roleLabel,
        );

        return acc;
    }, {}),
);
</script>

<template>
    <Head :title="work.title" />

    <ReviewBanner v-if="!work.isPublished" :status="work.reviewStatus" />

    <article>
        <!-- Topo: faixa rosa clara, como o hero do manual -->
        <div class="bg-site-band">
            <div
                class="mx-auto grid max-w-6xl gap-8 px-4 py-10 sm:px-6 md:grid-cols-[280px_1fr] md:py-14"
            >
                <div class="mx-auto w-56 md:w-full">
                    <img
                        v-if="work.cover"
                        :src="work.cover"
                        :alt="`Capa de ${work.title}`"
                        class="aspect-[2/3] w-full rounded-3xl bg-site-bg object-cover"
                        width="280"
                        height="420"
                    />
                    <div
                        v-else
                        class="flex aspect-[2/3] items-center justify-center rounded-3xl bg-site-bg text-site-muted"
                    >
                        Sem capa
                    </div>
                </div>

                <div class="flex flex-col justify-center">
                    <p class="font-mono text-sm text-site-muted">
                        <template v-if="work.style"
                            >{{ work.style.name }} ·
                        </template>
                        {{ work.statusLabel }}
                        <template v-if="work.releaseYear">
                            · {{ work.releaseYear }}</template
                        >
                        <template v-if="work.licensing">
                            · {{ work.licensing.label }}</template
                        >
                    </p>

                    <h1
                        class="mt-2 font-display text-4xl leading-tight text-site-link sm:text-5xl"
                    >
                        {{ work.title }}
                    </h1>
                    <p
                        v-if="work.alternativeTitle"
                        class="mt-1 text-site-muted"
                    >
                        {{ work.alternativeTitle }}
                    </p>

                    <p v-if="credits.length" class="mt-4 text-lg">
                        <span v-for="(credit, i) in credits" :key="credit.name">
                            <template v-if="i">, </template>
                            <strong v-if="kidsMode">{{ credit.name }}</strong>
                            <Link
                                v-else
                                :href="`/autores/${credit.slug}`"
                                class="font-bold underline-offset-4 hover:text-site-link hover:underline"
                                >{{ credit.name }}</Link
                            >
                            <span class="text-site-muted">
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
                            class="rounded-full bg-yppy-rosa px-3 py-1 text-sm text-black"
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

                    <div
                        v-if="work.ageRating"
                        class="mt-5 flex items-start gap-3 rounded-2xl border border-site-border p-3"
                    >
                        <AgeRatingBadge :rating="work.ageRating" />
                        <div class="text-sm">
                            <p class="font-bold">
                                {{
                                    work.ageRating === 'L'
                                        ? 'Classificação livre'
                                        : `Não recomendado para menores de ${work.ageRating} anos`
                                }}
                                <template v-if="work.isKids">
                                    · Área infantil</template
                                >
                            </p>
                            <p
                                v-if="work.ageRatingReason"
                                class="text-site-muted"
                            >
                                {{ work.ageRatingReason }}
                            </p>
                        </div>
                    </div>

                    <dl
                        class="mt-5 flex flex-wrap gap-x-6 gap-y-2 text-sm text-site-muted"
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
                                <strong class="text-site-fg">{{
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

                    <RatingInput
                        v-if="interaction.canInteract && !kidsMode"
                        class="mt-4"
                        :rate-url="interaction.rateUrl"
                        :current="interaction.myRating"
                    />

                    <div class="mt-7 flex flex-wrap gap-3">
                        <Link
                            v-if="continueReading"
                            :href="continueReading.url"
                            class="rounded-full bg-yppy-roxo px-6 py-3 font-bold text-white transition-colors hover:bg-site-fg hover:text-site-bg"
                        >
                            Continuar: {{ continueReading.title }}
                        </Link>
                        <Link
                            v-if="firstChapterUrl"
                            :href="firstChapterUrl"
                            class="rounded-full px-6 py-3 font-bold transition-colors"
                            :class="
                                continueReading
                                    ? 'border-2 border-site-link text-site-link hover:bg-yppy-roxo hover:text-white'
                                    : 'bg-yppy-roxo text-white hover:bg-site-fg hover:text-site-bg'
                            "
                        >
                            Ler do início
                        </Link>
                    </div>

                    <div v-if="shareUrl && !kidsMode" class="mt-5">
                        <ShareButton
                            :url="shareUrl"
                            :title="work.title"
                            :logged-in="!interaction.isGuest"
                        />
                    </div>

                    <p
                        v-if="claimableCreators.length && !kidsMode"
                        class="mt-5 text-sm text-site-muted"
                    >
                        É autor desta obra? Reivindique a autoria:
                        <template
                            v-for="(c, i) in claimableCreators"
                            :key="c.url"
                            ><template v-if="i">, </template
                            ><Link
                                :href="c.url"
                                class="text-site-link underline underline-offset-4"
                                >{{ c.name }}</Link
                            ></template
                        >
                    </p>
                </div>
            </div>
        </div>

        <div
            class="mx-auto grid max-w-6xl gap-12 px-4 py-12 sm:px-6 lg:grid-cols-[1fr_340px]"
        >
            <div class="space-y-12">
                <section v-if="work.synopsis" aria-labelledby="sinopse">
                    <h2 id="sinopse" class="font-mono text-2xl text-site-link">
                        Sinopse
                    </h2>
                    <p class="mt-4 text-lg leading-relaxed whitespace-pre-line">
                        {{ work.synopsis }}
                    </p>
                </section>

                <CommentList
                    v-if="!kidsMode"
                    :comments="comments"
                    :interaction="interaction"
                />
            </div>

            <aside class="space-y-10">
                <section aria-labelledby="capitulos">
                    <h2
                        id="capitulos"
                        class="font-mono text-2xl text-site-link"
                    >
                        Capítulos
                    </h2>
                    <p v-if="!chapters.length" class="mt-4 text-site-muted">
                        Nenhum capítulo publicado ainda.
                    </p>
                    <ol
                        v-else
                        class="mt-4 divide-y divide-site-border overflow-hidden rounded-2xl border border-site-border"
                    >
                        <li v-for="chapter in chapters" :key="chapter.slug">
                            <Link
                                :href="chapter.url"
                                class="flex items-baseline justify-between gap-3 px-4 py-3 transition-colors hover:bg-site-card"
                            >
                                <span>{{ chapter.title }}</span>
                                <span
                                    class="shrink-0 text-xs text-site-muted"
                                    >{{ formatDate(chapter.publishedAt) }}</span
                                >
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
                        class="font-mono text-2xl text-site-link"
                    >
                        Onde encontrar
                    </h2>
                    <ul class="mt-4 space-y-2">
                        <li v-for="link in work.links" :key="link.url">
                            <a
                                :href="link.url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="text-site-link underline underline-offset-4 hover:text-yppy-magenta"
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
