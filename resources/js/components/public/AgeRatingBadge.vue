<script setup lang="ts">
import { computed } from 'vue';

/*
 * Selo da classificação indicativa nas cores convencionais
 * (L verde, 10 azul, 12 amarelo, 14 laranja, 16 vermelho, 18 preto).
 */
const props = withDefaults(
    defineProps<{ rating: string; size?: 'sm' | 'md' }>(),
    { size: 'md' },
);

const styles: Record<string, string> = {
    L: 'bg-[#0c9447] text-white',
    '10': 'bg-[#0f7dc2] text-white',
    '12': 'bg-[#f8c411] text-black',
    '14': 'bg-[#e67824] text-black',
    '16': 'bg-[#db2827] text-white',
    '18': 'bg-black text-white ring-1 ring-white/40',
};

const label = computed(() =>
    props.rating === 'L'
        ? 'Classificação livre'
        : `Não recomendado para menores de ${props.rating} anos`,
);
</script>

<template>
    <span
        :class="[
            'inline-flex shrink-0 items-center justify-center rounded-md font-bold',
            styles[rating] ?? 'bg-site-band text-site-fg',
            size === 'sm' ? 'size-6 text-xs' : 'size-10 text-lg',
        ]"
        :title="label"
        role="img"
        :aria-label="label"
        >{{ rating }}</span
    >
</template>
