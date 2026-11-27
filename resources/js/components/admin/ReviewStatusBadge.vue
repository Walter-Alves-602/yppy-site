<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{ status: string; label: string }>();

// Cores da paleta com contraste conferido: preto sobre amarelo/laranja/rosa, branco sobre roxo.
const classes = computed(
    () =>
        ({
            draft: 'bg-muted text-foreground',
            pending: 'bg-yppy-amarelo text-black',
            approved: 'bg-yppy-roxo text-white',
            rejected: 'bg-yppy-laranja text-black',
        })[props.status] ?? 'bg-muted text-foreground',
);
</script>

<template>
    <span
        class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-bold whitespace-nowrap"
        :class="classes"
    >
        {{ label }}
    </span>
</template>
