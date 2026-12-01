<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { useTemplateRef } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

withDefaults(defineProps<{ hasPassword?: boolean }>(), { hasPassword: true });

const passwordInput = useTemplateRef('passwordInput');
</script>

<template>
    <div class="space-y-6">
        <Heading
            variant="small"
            title="Excluir conta"
            description="Apague sua conta e todos os seus dados"
        />
        <div
            class="space-y-4 rounded-lg border border-red-100 bg-red-50 p-4 dark:border-red-200/10 dark:bg-red-700/10"
        >
            <div class="relative space-y-0.5 text-red-600 dark:text-red-100">
                <p class="font-medium">Atenção</p>
                <p class="text-sm">
                    A conta fica suspensa por 30 dias. Se você entrar de novo
                    nesse prazo, a exclusão é cancelada. Depois disso, ela é
                    apagada para sempre.
                </p>
            </div>
            <Dialog>
                <DialogTrigger as-child>
                    <Button variant="destructive" data-test="delete-user-button"
                        >Excluir conta</Button
                    >
                </DialogTrigger>
                <DialogContent>
                    <Form
                        v-bind="ProfileController.destroy.form()"
                        reset-on-success
                        @error="() => passwordInput?.focus()"
                        :options="{
                            preserveScroll: true,
                        }"
                        class="space-y-6"
                        v-slot="{ errors, processing, reset, clearErrors }"
                    >
                        <DialogHeader class="space-y-3">
                            <DialogTitle
                                >Tem certeza de que quer excluir sua
                                conta?</DialogTitle
                            >
                            <DialogDescription>
                                Sua conta sai do ar agora e é apagada de vez em
                                30 dias, junto com o seu Pólen, histórico de
                                leitura e notas. Seus comentários continuam no
                                site, sem o seu nome. Até lá, é só entrar de
                                novo para desistir.
                            </DialogDescription>
                        </DialogHeader>

                        <div v-if="hasPassword" class="grid gap-2">
                            <Label for="password" class="sr-only">Senha</Label>
                            <PasswordInput
                                id="password"
                                name="password"
                                ref="passwordInput"
                                placeholder="Senha"
                            />
                            <InputError :message="errors.password" />
                        </div>
                        <!-- Conta do Google sem senha: confirma digitando EXCLUIR -->
                        <div v-else class="grid gap-2">
                            <Label for="confirmation"
                                >Digite EXCLUIR para confirmar</Label
                            >
                            <Input
                                id="confirmation"
                                name="confirmation"
                                autocomplete="off"
                                placeholder="EXCLUIR"
                            />
                            <InputError :message="errors.confirmation" />
                        </div>

                        <DialogFooter class="gap-2">
                            <DialogClose as-child>
                                <Button
                                    variant="secondary"
                                    @click="
                                        () => {
                                            clearErrors();
                                            reset();
                                        }
                                    "
                                >
                                    Cancelar
                                </Button>
                            </DialogClose>

                            <Button
                                type="submit"
                                variant="destructive"
                                :disabled="processing"
                                data-test="confirm-delete-user-button"
                            >
                                Excluir conta
                            </Button>
                        </DialogFooter>
                    </Form>
                </DialogContent>
            </Dialog>
        </div>
    </div>
</template>
