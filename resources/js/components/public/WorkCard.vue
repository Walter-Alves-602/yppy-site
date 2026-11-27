<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Star } from '@lucide/vue';

export type WorkCardData = {
    slug: string;
    title: string;
    url: string;
    cover: string | null;
    status: string;
    statusLabel: string;
    ratingAvg: number;
    ratingCount: number;
};

defineProps<{ work: WorkCardData; eager?: boolean }>();
</script>

<template>
    <Link :href="work.url" class="group block">
        <div
            class="aspect-[2/3] overflow-hidden rounded-2xl bg-yppy-rosa-65/50"
        >
            <img
                v-if="work.cover"
                :src="work.cover"
                :alt="`Capa de ${work.title}`"
                width="400"
                height="600"
                :loading="eager ? 'eager' : 'lazy'"
                decoding="async"
                class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.03]"
            />
        </div>
        <h3 class="mt-3 leading-snug font-bold group-hover:text-yppy-roxo">
            {{ work.title }}
        </h3>
        <p class="mt-1 flex items-center gap-2 text-sm text-black/60">
            <span>{{ work.statusLabel }}</span>
            <template v-if="work.ratingCount">
                <span aria-hidden="true">·</span>
                <span class="flex items-center gap-1">
                    <Star
                        class="size-3.5 fill-yppy-amarelo text-yppy-amarelo"
                        aria-hidden="true"
                    />
                    <span class="sr-only">Nota</span>
                    {{ work.ratingAvg.toFixed(1).replace('.', ',') }}
                </span>
            </template>
        </p>
    </Link>
</template>
