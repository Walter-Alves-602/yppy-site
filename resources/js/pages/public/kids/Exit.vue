<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
</script>

<template>
    <Head title="Sair do Modo Infantil" />

    <div class="mx-auto max-w-md px-4 py-14">
        <Form
            action="/infantil/sair"
            method="post"
            reset-on-error
            class="space-y-5 rounded-3xl border-2 border-yppy-amarelo p-6"
            #default="{ errors, processing }"
        >
            <h1 class="font-display text-3xl">Sair do Modo Infantil</h1>
            <p class="text-site-muted">
                Só para pais e responsáveis: digite o código de 4 números.
            </p>
            <div class="grid gap-2">
                <label for="pin" class="font-bold">Código</label>
                <input
                    id="pin"
                    name="pin"
                    type="password"
                    inputmode="numeric"
                    pattern="[0-9]{4}"
                    maxlength="4"
                    required
                    autocomplete="off"
                    autofocus
                    class="w-full min-w-0 rounded-full border border-site-border bg-site-bg px-4 py-2.5 text-2xl tracking-[0.5em]"
                />
                <InputError :message="errors.pin" />
            </div>
            <div class="flex flex-wrap gap-3">
                <button
                    type="submit"
                    :disabled="processing"
                    class="rounded-full bg-black px-6 py-3 font-bold text-yppy-amarelo disabled:opacity-60"
                >
                    Sair
                </button>
                <Link
                    href="/infantil"
                    class="rounded-full border-2 border-site-link px-6 py-3 font-bold text-site-link"
                >
                    Voltar às histórias
                </Link>
            </div>
            <p class="text-sm text-site-muted">
                Esqueceu o código? Apague os dados de navegação deste site no
                navegador para desligar o modo.
            </p>
        </Form>
    </div>
</template>
