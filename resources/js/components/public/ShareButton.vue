<script setup lang="ts">
import { Share2 } from '@lucide/vue';
import { usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';

/*
 * Compartilhar: usa o menu nativo do celular quando existe; senão copia o link.
 * Para quem está logado, o link leva o código pessoal (?ref=) e gera Pólen
 * quando alguém abre.
 */
const props = defineProps<{ url: string; title: string; loggedIn: boolean }>();

const busy = ref(false);
const pollenEnabled = computed(() => Boolean(usePage().props.pollenEnabled));

const share = async () => {
    busy.value = true;
    try {
        if (navigator.share) {
            await navigator.share({ title: props.title, url: props.url });
        } else {
            await navigator.clipboard.writeText(props.url);
            toast.success('Link copiado!');
        }
    } catch {
        // Compartilhamento cancelado pela pessoa: nada a fazer.
    } finally {
        busy.value = false;
    }
};
</script>

<template>
    <div class="flex flex-col items-start gap-1">
        <button
            type="button"
            :disabled="busy"
            class="inline-flex items-center gap-2 rounded-full border-2 border-site-link px-5 py-2 font-bold text-site-link hover:bg-yppy-roxo hover:text-white disabled:opacity-60"
            @click="share"
        >
            <Share2 class="size-4" aria-hidden="true" /> Compartilhar
        </button>
        <p v-if="loggedIn && pollenEnabled" class="text-xs text-site-muted">
            Ganhe Pólen quando alguém abrir o seu link.
        </p>
    </div>
</template>
