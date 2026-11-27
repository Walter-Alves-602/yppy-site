<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

// Links de paginação gerados pelo Laravel (paginate()).
defineProps<{
    links: { url: string | null; label: string; active: boolean }[];
}>();

// Os rótulos vêm do Laravel em inglês com entidades HTML; traduz e evita v-html.
const label = (raw: string) =>
    raw
        .replace(/&laquo;\s*Previous/i, '‹ Anterior')
        .replace(/Next\s*&raquo;/i, 'Próxima ›')
        .replace(/&[a-z]+;/gi, '');
</script>

<template>
    <nav
        v-if="links.length > 3"
        class="flex flex-wrap gap-1"
        aria-label="Paginação"
    >
        <template v-for="(link, i) in links" :key="i">
            <Link
                v-if="link.url"
                :href="link.url"
                preserve-scroll
                class="rounded-md border px-3 py-1.5 text-sm"
                :class="link.active ? 'bg-primary text-primary-foreground' : ''"
                :aria-current="link.active ? 'page' : undefined"
            >
                {{ label(link.label) }}
            </Link>
            <span
                v-else
                class="rounded-md px-3 py-1.5 text-sm text-muted-foreground"
            >
                {{ label(link.label) }}
            </span>
        </template>
    </nav>
</template>
