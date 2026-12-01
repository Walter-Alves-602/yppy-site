<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';

defineProps<{
    name: string;
    email: string;
}>();

defineOptions({
    layout: {
        title: 'Falta pouco!',
        description: 'Confirme seus dados para criar a conta com o Google',
    },
});
</script>

<template>
    <Head title="Cadastro com o Google" />

    <Form
        action="/cadastro/google"
        method="post"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-6"
    >
        <div class="grid gap-6">
            <div class="grid gap-2">
                <Label for="email">E-mail</Label>
                <Input id="email" type="email" :model-value="email" disabled />
                <p class="text-xs text-muted-foreground">
                    Confirmado pelo Google.
                </p>
            </div>

            <div class="grid gap-2">
                <Label for="name">Nome</Label>
                <Input
                    id="name"
                    type="text"
                    name="name"
                    :default-value="name"
                    required
                    autocomplete="name"
                />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="birth_date">Data de nascimento</Label>
                <Input
                    id="birth_date"
                    type="date"
                    name="birth_date"
                    required
                    v-focus
                    autocomplete="bday"
                />
                <p class="text-xs text-muted-foreground">
                    Usamos para proteger leitores mais novos. Não aparece no seu
                    perfil.
                </p>
                <InputError :message="errors.birth_date" />
            </div>

            <Button
                type="submit"
                class="mt-2 w-full"
                :disabled="processing"
                data-test="google-complete-button"
            >
                <Spinner v-if="processing" />
                Criar conta
            </Button>
        </div>

        <div class="text-center text-sm text-muted-foreground">
            Não é você?
            <TextLink :href="login()" class="underline underline-offset-4"
                >Voltar ao login</TextLink
            >
        </div>
    </Form>
</template>
