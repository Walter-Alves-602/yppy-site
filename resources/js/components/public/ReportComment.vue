<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';

/*
 * "Denunciar" um comentário: abre um mini formulário com o motivo.
 * Depois de enviado, mostra só o agradecimento.
 */
const props = defineProps<{
    commentId: number;
    url: string;
    reported?: boolean;
}>();

const open = ref(false);
const sent = ref(props.reported ?? false);

const reasons = [
    { value: 'spam', label: 'Spam ou propaganda' },
    { value: 'offensive', label: 'Ofensivo ou assédio' },
    { value: 'inappropriate', label: 'Conteúdo impróprio' },
    { value: 'spoiler', label: 'Spoiler sem aviso' },
    { value: 'other', label: 'Outro motivo' },
];
</script>

<template>
    <span v-if="sent" class="text-site-muted" role="status">
        Denúncia enviada. Obrigado!
    </span>
    <template v-else>
        <button
            type="button"
            class="text-site-muted underline underline-offset-4"
            :aria-expanded="open"
            @click="open = !open"
        >
            Denunciar
        </button>
        <Form
            v-if="open"
            :action="url"
            method="post"
            :options="{ preserveScroll: true }"
            class="mt-3 w-full space-y-2 rounded-2xl border border-site-border p-3"
            #default="{ errors, processing }"
            @success="sent = true"
        >
            <label :for="`motivo-${commentId}`" class="block font-bold">
                Por que este comentário não deveria estar aqui?
            </label>
            <select
                :id="`motivo-${commentId}`"
                name="reason"
                required
                class="w-full rounded-full border border-site-border bg-site-bg px-3 py-1.5"
            >
                <option value="">Escolha um motivo</option>
                <option v-for="r in reasons" :key="r.value" :value="r.value">
                    {{ r.label }}
                </option>
            </select>
            <InputError :message="errors.reason" />
            <label :for="`detalhes-${commentId}`" class="sr-only">
                Detalhes (opcional)
            </label>
            <textarea
                :id="`detalhes-${commentId}`"
                name="details"
                rows="2"
                maxlength="500"
                placeholder="Detalhes (opcional)"
                class="w-full rounded-2xl border border-site-border bg-site-bg px-3 py-2"
            />
            <div class="flex gap-2">
                <button
                    type="submit"
                    :disabled="processing"
                    class="rounded-full bg-yppy-roxo px-4 py-1.5 font-bold text-white hover:bg-site-fg hover:text-site-bg disabled:opacity-60"
                >
                    Enviar denúncia
                </button>
                <button
                    type="button"
                    class="px-2 text-site-muted underline underline-offset-4"
                    @click="open = false"
                >
                    Cancelar
                </button>
            </div>
        </Form>
    </template>
</template>
