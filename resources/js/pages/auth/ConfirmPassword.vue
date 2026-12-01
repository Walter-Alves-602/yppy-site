<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/password/confirm';
import {
    index as confirmOptions,
    store as confirmStore,
} from '@/actions/Laravel/Passkeys/Http/Controllers/PasskeyConfirmationController';
import PasskeyVerify from '@/components/PasskeyVerify.vue';

withDefaults(
    defineProps<{
        hasPassword?: boolean;
        googleConfirm?: boolean;
        googleError?: string;
    }>(),
    { hasPassword: true, googleConfirm: false },
);

defineOptions({
    layout: {
        title: 'Confirme que é você',
        description:
            'Esta é uma área protegida. Confirme sua identidade para continuar.',
    },
});
</script>

<template>
    <Head title="Confirmar identidade" />

    <div
        v-if="googleError"
        class="mb-4 rounded-md border border-destructive/40 px-4 py-3 text-center text-sm text-destructive"
        role="alert"
    >
        {{ googleError }}
    </div>

    <div v-if="googleConfirm" class="mb-6 grid gap-4">
        <!-- Link comum: sai do site para o Google e volta confirmado -->
        <a
            href="/auth/google/confirmar"
            class="inline-flex h-10 w-full items-center justify-center rounded-md border border-input bg-background px-4 text-sm font-medium shadow-xs transition-colors hover:bg-accent hover:text-accent-foreground"
            data-test="google-confirm-button"
        >
            Confirmar com o Google
        </a>
        <p
            v-if="!hasPassword"
            class="text-center text-sm text-muted-foreground"
        >
            Você entra com o Google, então a confirmação também é por ele.
        </p>
    </div>

    <template v-if="hasPassword">
        <PasskeyVerify
            :routes="{
                options: confirmOptions(),
                submit: confirmStore(),
            }"
            label="Confirmar com chave de acesso"
            loading-label="Confirmando..."
            separator="Ou confirme com a senha"
        />

        <Form
            v-bind="store.form()"
            reset-on-success
            v-slot="{ errors, processing }"
        >
            <div class="space-y-6">
                <div class="grid gap-2">
                    <Label htmlFor="password">Senha</Label>
                    <PasswordInput
                        id="password"
                        name="password"
                        class="mt-1 block w-full"
                        required
                        autocomplete="current-password"
                        autofocus
                    />

                    <InputError :message="errors.password" />
                </div>

                <div class="flex items-center">
                    <Button
                        class="w-full"
                        :disabled="processing"
                        data-test="confirm-password-button"
                    >
                        <Spinner v-if="processing" />
                        Confirmar senha
                    </Button>
                </div>
            </div>
        </Form>
    </template>
</template>
