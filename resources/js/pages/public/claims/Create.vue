<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { Plus, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';

const props = defineProps<{
    creator: { name: string; url: string; works: string[] };
    pending: boolean;
    storeUrl: string;
}>();

const links = ref<string[]>(['']);
</script>

<template>
    <Head :title="`Reivindicar autoria: ${props.creator.name}`" />

    <div class="bg-site-band">
        <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
            <p class="font-mono text-sm text-site-muted">
                <Link :href="creator.url" class="hover:underline">{{
                    creator.name
                }}</Link>
            </p>
            <h1 class="mt-2 font-display text-4xl text-site-link sm:text-5xl">
                Esta obra é minha
            </h1>
            <p class="mt-3 text-lg">
                Peça para ligar a sua conta ao perfil de
                <strong>{{ creator.name }}</strong>. Depois da aprovação da
                curadoria, você poderá propor edições e enviar capítulos novos,
                e recebe o Pólen que as suas obras já acumularam.
            </p>
            <p v-if="creator.works.length" class="mt-3 text-site-muted">
                Obras: {{ creator.works.join(', ') }}
            </p>
        </div>
    </div>

    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
        <div
            v-if="pending"
            role="status"
            class="rounded-3xl bg-site-card p-6 text-lg"
        >
            Seu pedido está em análise. A curadoria responde por e-mail.
        </div>

        <Form
            v-else
            :action="storeUrl"
            method="post"
            class="space-y-6"
            #default="{ errors, processing }"
        >
            <div class="space-y-2">
                <label for="message" class="block font-bold"
                    >Conte quem você é e como criou a obra</label
                >
                <textarea
                    id="message"
                    name="message"
                    rows="5"
                    required
                    minlength="20"
                    maxlength="2000"
                    class="w-full rounded-2xl border border-site-border bg-site-bg px-4 py-3"
                />
                <InputError :message="errors.message" />
            </div>

            <fieldset class="space-y-2">
                <legend class="font-bold">Links que comprovam a autoria</legend>
                <p class="text-sm text-site-muted">
                    Ex.: o post onde você publicou a HQ, seu portfólio, perfil
                    nas redes com os rascunhos. Até 5 links.
                </p>
                <div
                    v-for="(link, i) in links"
                    :key="i"
                    class="flex items-center gap-2"
                >
                    <label :for="`link-${i}`" class="sr-only"
                        >Link {{ i + 1 }}</label
                    >
                    <input
                        :id="`link-${i}`"
                        v-model="links[i]"
                        :name="`evidence_urls[${i}]`"
                        type="url"
                        required
                        placeholder="https://"
                        class="w-full rounded-full border border-site-border bg-site-bg px-4 py-2.5"
                    />
                    <button
                        v-if="links.length > 1"
                        type="button"
                        class="rounded-full p-2 text-site-muted hover:text-site-link"
                        :aria-label="`Remover link ${i + 1}`"
                        @click="links.splice(i, 1)"
                    >
                        <Trash2 class="size-4" />
                    </button>
                </div>
                <InputError
                    :message="errors.evidence_urls ?? errors['evidence_urls.0']"
                />
                <button
                    v-if="links.length < 5"
                    type="button"
                    class="inline-flex items-center gap-1 text-sm text-site-link underline underline-offset-4"
                    @click="links.push('')"
                >
                    <Plus class="size-4" /> Adicionar outro link
                </button>
            </fieldset>

            <button
                type="submit"
                :disabled="processing"
                class="rounded-full bg-yppy-roxo px-6 py-3 font-bold text-white hover:bg-site-fg hover:text-site-bg disabled:opacity-60"
            >
                Enviar pedido
            </button>
        </Form>
    </div>
</template>
