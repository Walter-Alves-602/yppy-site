<script setup lang="ts">
import { Moon, Sun } from '@lucide/vue';
import { computed } from 'vue';
import { useAppearance } from '@/composables/useAppearance';

// Alterna claro/escuro. A escolha fica salva (cookie + navegador) e também
// pode ser ajustada para "seguir o sistema" nas configurações da conta.
const { resolvedAppearance, updateAppearance } = useAppearance();

const isDark = computed(() => resolvedAppearance.value === 'dark');

const toggle = () => updateAppearance(isDark.value ? 'light' : 'dark');
</script>

<template>
    <button
        type="button"
        class="rounded-full p-2 transition-colors hover:bg-site-card hover:text-site-link"
        :aria-label="isDark ? 'Ativar modo claro' : 'Ativar modo escuro'"
        :title="isDark ? 'Modo claro' : 'Modo escuro'"
        @click="toggle"
    >
        <Sun v-if="isDark" class="size-5" aria-hidden="true" />
        <Moon v-else class="size-5" aria-hidden="true" />
    </button>
</template>
