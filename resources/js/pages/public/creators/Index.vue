<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';

defineProps<{
    creators: {
        name: string;
        url: string;
        photo: string | null;
        affiliation: string | null;
        works: number;
    }[];
}>();

const initials = (name: string) =>
    name
        .split(/\s+/)
        .slice(0, 2)
        .map((part) => part[0])
        .join('')
        .toUpperCase();
</script>

<template>
    <Head title="Autores" />

    <div class="bg-site-band">
        <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6">
            <h1 class="font-display text-4xl text-site-link sm:text-5xl">
                Autores
            </h1>
            <p class="mt-2 max-w-2xl text-lg">
                As pessoas por trás das histórias publicadas na Yppy.
            </p>
        </div>
    </div>

    <section class="mx-auto max-w-6xl px-4 py-10 sm:px-6">
        <p v-if="!creators.length" class="text-site-muted">
            Nenhum autor por aqui ainda.
        </p>
        <ul
            v-else
            class="grid grid-cols-2 gap-x-5 gap-y-8 sm:grid-cols-3 lg:grid-cols-5"
        >
            <li v-for="creator in creators" :key="creator.url">
                <Link
                    :href="creator.url"
                    class="group flex flex-col items-center text-center"
                >
                    <img
                        v-if="creator.photo"
                        :src="creator.photo"
                        :alt="`Foto de ${creator.name}`"
                        width="200"
                        height="200"
                        loading="lazy"
                        class="size-32 rounded-full object-cover"
                    />
                    <span
                        v-else
                        class="flex size-32 items-center justify-center rounded-full bg-site-card font-display text-3xl text-site-link"
                        aria-hidden="true"
                        >{{ initials(creator.name) }}</span
                    >
                    <span
                        class="mt-3 leading-snug font-bold group-hover:text-site-link"
                        >{{ creator.name }}</span
                    >
                    <span class="text-sm text-site-muted">
                        <template v-if="creator.affiliation"
                            >{{ creator.affiliation }} ·
                        </template>
                        {{ creator.works }}
                        {{ creator.works === 1 ? 'obra' : 'obras' }}
                    </span>
                </Link>
            </li>
        </ul>
    </section>
</template>
