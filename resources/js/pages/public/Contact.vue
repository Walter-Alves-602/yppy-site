<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { Mail } from '@lucide/vue';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import BrandY from '@/components/public/BrandY.vue';

defineProps<{ defaults: { name: string; email: string } }>();

const sent = ref(false);
</script>

<template>
    <Head title="Contato" />

    <div class="relative overflow-hidden bg-site-band">
        <BrandY
            class="absolute -top-4 right-[10%] hidden h-36 rotate-12 text-site-band-strong md:block"
        />
        <div class="relative mx-auto max-w-3xl px-4 py-12 sm:px-6">
            <h1 class="font-display text-4xl text-site-heading sm:text-5xl">
                Contato
            </h1>
            <p class="mt-3 text-lg">
                Dúvidas, parcerias, licenciamento ou envio de obras: escreva pra
                gente.
            </p>
        </div>
    </div>

    <div class="mx-auto max-w-3xl px-4 py-12 sm:px-6">
        <div
            v-if="sent"
            role="status"
            class="rounded-3xl bg-site-card p-8 text-center"
        >
            <Mail
                class="mx-auto size-10 text-site-heading"
                aria-hidden="true"
            />
            <p class="mt-3 text-xl font-bold">Mensagem enviada!</p>
            <p class="mt-2">
                A Yppy agradece o contato e responde assim que possível.
            </p>
            <button
                type="button"
                class="mt-6 text-site-link underline underline-offset-4"
                @click="sent = false"
            >
                Enviar outra mensagem
            </button>
        </div>

        <Form
            v-else
            action="/contato"
            method="post"
            reset-on-success
            class="space-y-5"
            #default="{ errors, processing }"
            @success="sent = true"
        >
            <div>
                <label for="nome" class="mb-1.5 block font-bold">Nome</label>
                <input
                    id="nome"
                    name="name"
                    :value="defaults.name"
                    required
                    maxlength="120"
                    autocomplete="name"
                    class="w-full rounded-2xl border border-site-border bg-site-bg px-4 py-3"
                    :aria-invalid="!!errors.name"
                />
                <InputError :message="errors.name" class="mt-1" />
            </div>

            <div>
                <label for="email" class="mb-1.5 block font-bold">E-mail</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    :value="defaults.email"
                    required
                    maxlength="255"
                    autocomplete="email"
                    class="w-full rounded-2xl border border-site-border bg-site-bg px-4 py-3"
                    :aria-invalid="!!errors.email"
                />
                <InputError :message="errors.email" class="mt-1" />
            </div>

            <div>
                <label for="mensagem" class="mb-1.5 block font-bold">
                    Mensagem
                </label>
                <textarea
                    id="mensagem"
                    name="message"
                    required
                    minlength="10"
                    maxlength="5000"
                    rows="7"
                    class="w-full rounded-2xl border border-site-border bg-site-bg px-4 py-3"
                    :aria-invalid="!!errors.message"
                />
                <InputError :message="errors.message" class="mt-1" />
            </div>

            <!-- Armadilha para robôs: escondida de pessoas e leitores de tela -->
            <div class="hidden" aria-hidden="true">
                <label for="website">Não preencha</label>
                <input
                    id="website"
                    name="website"
                    tabindex="-1"
                    autocomplete="off"
                />
            </div>

            <button
                type="submit"
                :disabled="processing"
                class="rounded-full bg-yppy-roxo px-8 py-3 font-bold text-white hover:bg-site-fg hover:text-site-bg disabled:opacity-60"
            >
                {{ processing ? 'Enviando...' : 'Enviar mensagem' }}
            </button>
        </Form>
    </div>
</template>
