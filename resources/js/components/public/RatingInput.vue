<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Star } from '@lucide/vue';
import { ref } from 'vue';

/*
 * Nota de 1 a 5 (um voto por leitor; dá para mudar).
 * Acessível: grupo de rádios, navegável por teclado.
 */
const props = defineProps<{ rateUrl: string; current: number | null }>();

const value = ref(props.current ?? 0);
const hover = ref(0);
const saving = ref(false);
const saved = ref(false);

const choose = (score: number) => {
    value.value = score;
    saving.value = true;
    saved.value = false;
    router.post(
        props.rateUrl,
        { score },
        {
            preserveScroll: true,
            onSuccess: () => (saved.value = true),
            onFinish: () => (saving.value = false),
        },
    );
};
</script>

<template>
    <fieldset class="flex flex-wrap items-center gap-3" :disabled="saving">
        <legend class="sr-only">Sua nota para esta obra</legend>
        <span class="text-sm font-bold">Sua nota:</span>
        <div class="flex" @mouseleave="hover = 0">
            <label
                v-for="n in 5"
                :key="n"
                class="cursor-pointer p-0.5"
                @mouseenter="hover = n"
            >
                <input
                    type="radio"
                    name="nota"
                    class="sr-only"
                    :value="n"
                    :checked="value === n"
                    @change="choose(n)"
                />
                <span class="sr-only"
                    >{{ n }} {{ n === 1 ? 'estrela' : 'estrelas' }}</span
                >
                <Star
                    class="size-6 transition-colors"
                    :class="
                        n <= (hover || value)
                            ? 'fill-yppy-amarelo text-yppy-amarelo'
                            : 'text-site-muted'
                    "
                    aria-hidden="true"
                />
            </label>
        </div>
        <span v-if="saved" role="status" class="text-sm text-site-muted"
            >Nota salva!</span
        >
    </fieldset>
</template>

<style scoped>
@reference '../../../css/app.css';

/* Foco visível no teclado (a estrela é o alvo visual do rádio escondido). */
label:has(input:focus-visible) {
    @apply rounded-md outline-2 outline-offset-2 outline-yppy-magenta;
}
</style>
