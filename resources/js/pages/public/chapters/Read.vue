<script setup lang="ts">
import { Form, Head, Link, router, usePage } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight, Heart, TriangleAlert } from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import AgeRatingBadge from '@/components/public/AgeRatingBadge.vue';
import CommentList from '@/components/public/CommentList.vue';
import type {
    CommentInteraction,
    PublicComment,
} from '@/components/public/CommentList.vue';
import ReviewBanner from '@/components/public/ReviewBanner.vue';
import ShareButton from '@/components/public/ShareButton.vue';
import { login } from '@/routes';

type ChapterLink = { title: string; url: string };

const props = defineProps<{
    work: { slug: string; title: string; url: string };
    chapter: {
        slug: string;
        title: string;
        warning: string | null;
        isPublished: boolean;
        reviewStatus: string;
    };
    rating: { value: string; label: string; reason: string | null } | null;
    ageGate: boolean;
    confirmAgeUrl: string;
    pages: {
        position: number;
        url: string | null;
        width: number | null;
        height: number | null;
    }[];
    chapters: { title: string; url: string; current: boolean }[];
    previous: ChapterLink | null;
    next: ChapterLink | null;
    comments: PublicComment[];
    interaction: CommentInteraction;
    like: { url: string; count: number; liked: boolean };
    shareUrl: string | null;
}>();

// Capítulo com aviso de conteúdo: o leitor confirma antes de ver as páginas.
const accepted = ref(!props.chapter.warning);
const kidsMode = computed(() => Boolean(usePage().props.kidsMode));

const goTo = (url: string) => router.visit(url);

// Setas do teclado trocam de capítulo (exceto digitando em campos).
const onKey = (event: KeyboardEvent) => {
    const target = event.target as HTMLElement | null;
    if (
        target?.closest('input, textarea, select, [contenteditable]') ||
        event.altKey ||
        event.ctrlKey ||
        event.metaKey
    ) {
        return;
    }
    if (event.key === 'ArrowLeft' && props.previous) {
        goTo(props.previous.url);
    } else if (event.key === 'ArrowRight' && props.next) {
        goTo(props.next.url);
    }
};

onMounted(() => window.addEventListener('keydown', onKey));
onBeforeUnmount(() => window.removeEventListener('keydown', onKey));
</script>

<template>
    <Head :title="`${chapter.title} - ${work.title}`" />

    <ReviewBanner v-if="!chapter.isPublished" :status="chapter.reviewStatus" />

    <div
        class="sticky top-0 z-20 border-b border-site-border bg-site-bg/95 backdrop-blur"
    >
        <nav
            class="mx-auto flex max-w-4xl flex-wrap items-center gap-3 px-4 py-3"
            aria-label="Navegação do capítulo"
        >
            <Link
                :href="work.url"
                class="min-w-0 flex-1 truncate font-bold hover:text-site-link"
            >
                {{ work.title }}
            </Link>

            <label class="sr-only" for="seletor-capitulo"
                >Escolher capítulo</label
            >
            <select
                id="seletor-capitulo"
                class="max-w-48 rounded-full border border-site-border bg-site-bg px-3 py-1.5 text-sm"
                @change="goTo(($event.target as HTMLSelectElement).value)"
            >
                <option
                    v-for="c in chapters"
                    :key="c.url"
                    :value="c.url"
                    :selected="c.current"
                >
                    {{ c.title }}
                </option>
            </select>

            <div class="flex gap-2">
                <Link
                    v-if="previous"
                    :href="previous.url"
                    class="rounded-full border border-site-border p-2 hover:border-site-link hover:text-site-link"
                    :aria-label="`Capítulo anterior: ${previous.title}`"
                >
                    <ChevronLeft class="size-5" />
                </Link>
                <Link
                    v-if="next"
                    :href="next.url"
                    class="rounded-full border border-site-border p-2 hover:border-site-link hover:text-site-link"
                    :aria-label="`Próximo capítulo: ${next.title}`"
                >
                    <ChevronRight class="size-5" />
                </Link>
            </div>
        </nav>
    </div>

    <h1
        class="mx-auto max-w-4xl px-4 pt-6 pb-4 text-center font-mono text-2xl text-site-link"
    >
        {{ chapter.title }}
    </h1>

    <!-- Classificação e justificativa sempre antes das páginas -->
    <div v-if="rating" class="mx-auto max-w-4xl px-4 pb-6">
        <div
            class="flex items-start gap-3 rounded-2xl border border-site-border p-3"
        >
            <AgeRatingBadge :rating="rating.value" />
            <div class="text-sm">
                <p class="font-bold">
                    {{
                        rating.value === 'L'
                            ? 'Classificação livre'
                            : `Não recomendado para menores de ${rating.label}`
                    }}
                </p>
                <p v-if="rating.reason" class="text-site-muted">
                    {{ rating.reason }}
                </p>
            </div>
        </div>
    </div>

    <!-- 18+: confirmação de idade antes de carregar as páginas -->
    <div v-if="ageGate" class="mx-auto max-w-xl px-4 py-12 text-center">
        <div class="rounded-3xl bg-site-band p-8">
            <AgeRatingBadge rating="18" class="mx-auto" />
            <h2 class="mt-3 font-mono text-xl">Conteúdo para maiores de 18</h2>
            <p class="mt-3">
                Esta obra não é recomendada para menores de 18 anos. Para
                continuar, confirme que você tem 18 anos ou mais.
            </p>
            <Form
                :action="confirmAgeUrl"
                method="post"
                class="mt-6 flex flex-wrap justify-center gap-3"
                #default="{ processing }"
            >
                <button
                    type="submit"
                    :disabled="processing"
                    class="rounded-full bg-yppy-roxo px-6 py-3 font-bold text-white hover:bg-site-fg hover:text-site-bg"
                >
                    Tenho 18 anos ou mais
                </button>
                <Link
                    href="/leronline"
                    class="rounded-full border-2 border-site-link px-6 py-3 font-bold text-site-link"
                >
                    Voltar ao catálogo
                </Link>
            </Form>
        </div>
    </div>

    <div v-else-if="!accepted" class="mx-auto max-w-xl px-4 py-12 text-center">
        <div class="rounded-3xl bg-site-band p-8">
            <TriangleAlert
                class="mx-auto size-10 text-yppy-laranja"
                aria-hidden="true"
            />
            <h2 class="mt-3 font-mono text-xl">Aviso de conteúdo</h2>
            <p class="mt-3 whitespace-pre-line">{{ chapter.warning }}</p>
            <button
                type="button"
                class="mt-6 rounded-full bg-yppy-roxo px-6 py-3 font-bold text-white hover:bg-site-fg hover:text-site-bg"
                @click="accepted = true"
            >
                Entendi, quero ler
            </button>
        </div>
    </div>

    <div v-else class="mx-auto max-w-4xl">
        <p v-if="!pages.length" class="px-4 py-12 text-center text-site-muted">
            Este capítulo ainda não tem páginas.
        </p>
        <template v-for="(page, index) in pages" :key="page.position">
            <img
                v-if="page.url"
                :src="page.url"
                :alt="`Página ${page.position}`"
                :width="page.width ?? undefined"
                :height="page.height ?? undefined"
                :loading="index < 2 ? 'eager' : 'lazy'"
                :fetchpriority="index === 0 ? 'high' : undefined"
                decoding="async"
                class="block h-auto w-full"
            />
            <div
                v-else
                class="flex aspect-[2/3] items-center justify-center bg-site-card text-site-muted"
            >
                Página {{ page.position }} indisponível
            </div>
        </template>
    </div>

    <!-- Curtir e compartilhar (geram Pólen) -->
    <div
        v-if="shareUrl && !kidsMode"
        class="mx-auto mt-10 flex max-w-4xl flex-wrap items-start gap-4 px-4"
    >
        <Form
            v-if="interaction.canInteract"
            :action="like.url"
            method="post"
            :options="{ preserveScroll: true }"
            #default="{ processing }"
        >
            <button
                type="submit"
                :disabled="processing"
                :aria-pressed="like.liked"
                :class="[
                    'inline-flex items-center gap-2 rounded-full border-2 px-5 py-2 font-bold',
                    like.liked
                        ? 'border-yppy-magenta bg-yppy-magenta text-white'
                        : 'border-yppy-magenta text-yppy-magenta hover:bg-yppy-magenta hover:text-white',
                ]"
            >
                <Heart
                    :class="['size-4', like.liked ? 'fill-current' : '']"
                    aria-hidden="true"
                />
                {{ like.liked ? 'Curtido' : 'Curtir' }}
                <span class="tabular-nums">{{ like.count }}</span>
            </button>
        </Form>
        <Link
            v-else-if="interaction.isGuest"
            :href="login()"
            class="inline-flex items-center gap-2 rounded-full border-2 border-yppy-magenta px-5 py-2 font-bold text-yppy-magenta"
        >
            <Heart class="size-4" aria-hidden="true" /> Curtir
            <span class="tabular-nums">{{ like.count }}</span>
        </Link>
        <ShareButton
            :url="shareUrl"
            :title="`${chapter.title} - ${work.title}`"
            :logged-in="!interaction.isGuest"
        />
    </div>

    <nav
        class="mx-auto mt-10 flex max-w-4xl flex-wrap justify-between gap-3 px-4"
        aria-label="Próximo capítulo"
    >
        <Link
            v-if="previous"
            :href="previous.url"
            class="rounded-full border-2 border-site-link px-5 py-3 font-bold text-site-link hover:bg-yppy-roxo hover:text-white"
        >
            ← {{ previous.title }}
        </Link>
        <span v-else />
        <Link
            v-if="next"
            :href="next.url"
            class="rounded-full bg-yppy-roxo px-5 py-3 font-bold text-white hover:bg-site-fg hover:text-site-bg"
        >
            {{ next.title }} →
        </Link>
        <Link
            v-else
            :href="work.url"
            class="rounded-full bg-yppy-roxo px-5 py-3 font-bold text-white hover:bg-site-fg hover:text-site-bg"
        >
            Voltar para a obra
        </Link>
    </nav>

    <div v-if="!kidsMode" class="mx-auto mt-14 max-w-4xl px-4">
        <CommentList :comments="comments" :interaction="interaction" />
    </div>
</template>
