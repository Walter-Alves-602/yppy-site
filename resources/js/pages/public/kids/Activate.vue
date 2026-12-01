<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { Lock } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
</script>

<template>
    <Head title="Ativar o Modo Infantil" />

    <div class="bg-yppy-amarelo text-black">
        <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
            <p class="font-mono text-sm">Para pais e responsáveis</p>
            <h1 class="mt-2 font-display text-4xl sm:text-5xl">
                Modo Infantil
            </h1>
            <p class="mt-3 text-lg">
                Deixe a criança ler com tranquilidade neste aparelho.
            </p>
        </div>
    </div>

    <div
        class="mx-auto grid max-w-3xl grid-cols-[minmax(0,1fr)] gap-10 px-4 py-10 sm:px-6"
    >
        <section aria-labelledby="como-funciona" class="space-y-3">
            <h2 id="como-funciona" class="font-mono text-2xl text-site-link">
                Como funciona
            </h2>
            <ul class="list-inside list-disc space-y-2 text-lg">
                <li>
                    Só aparecem as obras da Área infantil, escolhidas pela
                    curadoria da Yppy, todas com classificação livre.
                </li>
                <li>
                    Somem o menu do site, comentários, notas, compartilhamento,
                    links externos e o acesso à conta.
                </li>
                <li>
                    Qualquer outro endereço digitado volta para a Área infantil.
                </li>
                <li>
                    Para sair, só com o código de 4 números que você escolher
                    agora.
                </li>
            </ul>
            <p class="rounded-2xl bg-site-card p-4 text-site-muted">
                A trava vale para este navegador. Se a criança apagar os dados
                do navegador ou usar outro, ela não vale lá. Para proteger o
                aparelho inteiro, use também os controles dos pais do sistema,
                como o Google Family Link (Android) ou o Tempo de Uso (iPhone).
            </p>
        </section>

        <Form
            action="/infantil/ativar"
            method="post"
            class="space-y-5 rounded-3xl border-2 border-yppy-amarelo p-6"
            #default="{ errors, processing }"
        >
            <h2 class="font-mono text-2xl">Escolha um código</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-2">
                    <label for="pin" class="font-bold"
                        >Código (4 números)</label
                    >
                    <input
                        id="pin"
                        name="pin"
                        type="password"
                        inputmode="numeric"
                        pattern="[0-9]{4}"
                        maxlength="4"
                        required
                        autocomplete="off"
                        class="w-full min-w-0 rounded-full border border-site-border bg-site-bg px-4 py-2.5 text-2xl tracking-[0.5em]"
                    />
                    <InputError :message="errors.pin" />
                </div>
                <div class="grid gap-2">
                    <label for="pin_confirmation" class="font-bold"
                        >Repita o código</label
                    >
                    <input
                        id="pin_confirmation"
                        name="pin_confirmation"
                        type="password"
                        inputmode="numeric"
                        pattern="[0-9]{4}"
                        maxlength="4"
                        required
                        autocomplete="off"
                        class="w-full min-w-0 rounded-full border border-site-border bg-site-bg px-4 py-2.5 text-2xl tracking-[0.5em]"
                    />
                </div>
            </div>
            <p class="text-sm text-site-muted">
                Guarde o código: sem ele, o modo só sai apagando os dados do
                navegador.
            </p>
            <div class="flex flex-wrap gap-3">
                <button
                    type="submit"
                    :disabled="processing"
                    class="inline-flex items-center gap-2 rounded-full bg-black px-6 py-3 font-bold text-yppy-amarelo disabled:opacity-60"
                >
                    <Lock class="size-4" aria-hidden="true" /> Ligar o Modo
                    Infantil
                </button>
                <Link
                    href="/infantil"
                    class="rounded-full border-2 border-site-link px-6 py-3 font-bold text-site-link"
                >
                    Agora não
                </Link>
            </div>
        </Form>
    </div>
</template>
