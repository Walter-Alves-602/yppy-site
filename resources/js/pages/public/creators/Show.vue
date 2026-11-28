<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ExternalLink } from '@lucide/vue';
import WorkCard from '@/components/public/WorkCard.vue';
import type { WorkCardData } from '@/components/public/WorkCard.vue';

const props = defineProps<{
    creator: {
        name: string;
        bio: string | null;
        affiliation: string | null;
        photo: string | null;
        links: { label: string; url: string }[];
    };
    works: (WorkCardData & { roles: string[] })[];
}>();

const initials = props.creator.name
    .split(/\s+/)
    .slice(0, 2)
    .map((part) => part[0])
    .join('')
    .toUpperCase();
</script>

<template>
    <Head :title="creator.name" />

    <div class="bg-site-band">
        <div
            class="mx-auto flex max-w-6xl flex-col gap-8 px-4 py-10 sm:flex-row sm:items-center sm:px-6"
        >
            <img
                v-if="creator.photo"
                :src="creator.photo"
                :alt="`Foto de ${creator.name}`"
                width="200"
                height="200"
                class="size-40 shrink-0 rounded-full object-cover sm:size-48"
            />
            <span
                v-else
                class="flex size-40 shrink-0 items-center justify-center rounded-full bg-site-bg font-display text-5xl text-site-link sm:size-48"
                aria-hidden="true"
                >{{ initials }}</span
            >

            <div>
                <p class="font-mono text-sm text-site-muted">
                    <Link href="/autores" class="hover:underline">Autores</Link>
                    <template v-if="creator.affiliation">
                        · {{ creator.affiliation }}</template
                    >
                </p>
                <h1
                    class="mt-2 font-display text-4xl leading-tight text-site-link sm:text-5xl"
                >
                    {{ creator.name }}
                </h1>
                <p
                    v-if="creator.bio"
                    class="mt-4 max-w-2xl text-lg whitespace-pre-line"
                >
                    {{ creator.bio }}
                </p>
                <ul
                    v-if="creator.links.length"
                    class="mt-4 flex flex-wrap gap-4"
                >
                    <li v-for="link in creator.links" :key="link.url">
                        <a
                            :href="link.url"
                            target="_blank"
                            rel="noopener nofollow"
                            class="inline-flex items-center gap-1.5 font-bold text-site-link underline underline-offset-4"
                        >
                            {{ link.label }}
                            <ExternalLink class="size-4" aria-hidden="true" />
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <section
        class="mx-auto max-w-6xl px-4 py-10 sm:px-6"
        aria-labelledby="obras"
    >
        <h2 id="obras" class="font-display text-3xl text-site-heading">
            Obras
        </h2>
        <ul
            class="mt-6 grid grid-cols-2 gap-x-5 gap-y-8 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5"
        >
            <li v-for="(work, i) in works" :key="work.slug">
                <WorkCard :work="work" :eager="i < 5" />
                <p class="mt-1 text-sm text-site-muted">
                    {{ work.roles.join(' e ') }}
                </p>
            </li>
        </ul>
    </section>
</template>
