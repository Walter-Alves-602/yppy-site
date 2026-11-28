<script setup lang="ts">
import { Form, Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import CreatorController from '@/actions/App/Http/Controllers/Admin/CreatorController';
import DashboardController from '@/actions/App/Http/Controllers/Admin/DashboardController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Painel', href: DashboardController() },
            { title: 'Produtores', href: CreatorController.index() },
        ],
    },
});

const props = defineProps<{
    creator: {
        id: number;
        name: string;
        bio: string | null;
        affiliation: string | null;
        publicUrl: string | null;
        photo: string | null;
        instagram: string;
        site: string;
        accountEmail: string;
    } | null;
    canLinkAccount: boolean;
}>();

const action = computed(() =>
    props.creator
        ? CreatorController.update.form(props.creator.id)
        : CreatorController.store.form(),
);
const preview = ref(props.creator?.photo ?? null);
const onPhoto = (e: Event) => {
    const file = (e.target as HTMLInputElement).files?.[0];
    preview.value = file
        ? URL.createObjectURL(file)
        : (props.creator?.photo ?? null);
};
const remove = () => {
    if (props.creator && confirm(`Apagar ${props.creator.name}?`)) {
        router.delete(CreatorController.destroy.url(props.creator.id));
    }
};
</script>

<template>
    <Head :title="creator ? creator.name : 'Novo produtor'" />

    <div class="max-w-3xl space-y-6 p-4 md:p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading :title="creator ? creator.name : 'Novo produtor'" />
            <a
                v-if="creator?.publicUrl"
                :href="creator.publicUrl"
                target="_blank"
                rel="noopener"
                class="text-sm underline underline-offset-4"
            >
                Ver página no site
            </a>
        </div>

        <Form
            v-bind="action"
            class="space-y-5 rounded-2xl border p-5"
            #default="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="name">Nome</Label>
                <Input
                    id="name"
                    name="name"
                    required
                    maxlength="255"
                    :default-value="creator?.name"
                />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="affiliation">Vínculo com a Yppy</Label>
                <Input
                    id="affiliation"
                    name="affiliation"
                    maxlength="100"
                    placeholder="Ex.: Autora licenciada, Artista independente, Equipe Yppy"
                    :default-value="creator?.affiliation ?? ''"
                />
                <InputError :message="errors.affiliation" />
            </div>

            <div class="grid gap-2">
                <Label for="bio">Biografia</Label>
                <textarea
                    id="bio"
                    name="bio"
                    rows="5"
                    maxlength="3000"
                    class="rounded-md border bg-background px-3 py-2 text-sm"
                    :value="creator?.bio ?? ''"
                />
                <InputError :message="errors.bio" />
            </div>

            <div class="flex flex-wrap items-center gap-4">
                <img
                    v-if="preview"
                    :src="preview"
                    alt="Prévia da foto"
                    class="size-20 rounded-full object-cover"
                />
                <div class="grid gap-2">
                    <Label for="photo">Foto</Label>
                    <input
                        id="photo"
                        name="photo"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        class="text-sm"
                        @change="onPhoto"
                    />
                    <InputError :message="errors.photo" />
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="instagram">Instagram (endereço completo)</Label>
                    <Input
                        id="instagram"
                        name="instagram"
                        type="url"
                        :default-value="creator?.instagram ?? ''"
                    />
                    <InputError :message="errors.instagram" />
                </div>
                <div class="grid gap-2">
                    <Label for="site">Site ou portfólio</Label>
                    <Input
                        id="site"
                        name="site"
                        type="url"
                        :default-value="creator?.site ?? ''"
                    />
                    <InputError :message="errors.site" />
                </div>
            </div>

            <div
                v-if="canLinkAccount"
                class="grid gap-2 rounded-xl bg-muted/50 p-4"
            >
                <Label for="account_email">Conta vinculada (e-mail)</Label>
                <Input
                    id="account_email"
                    name="account_email"
                    type="email"
                    :default-value="creator?.accountEmail ?? ''"
                />
                <p class="text-sm text-muted-foreground">
                    A pessoa com essa conta passa a poder editar as obras deste
                    produtor (se tiver o perfil Autor). Deixe vazio para
                    desvincular.
                </p>
                <InputError :message="errors.account_email" />
            </div>

            <InputError :message="errors.delete" />
            <div class="flex items-center gap-3">
                <Button :disabled="processing">{{
                    creator ? 'Salvar' : 'Cadastrar'
                }}</Button>
                <Link
                    :href="CreatorController.index()"
                    class="text-sm underline underline-offset-4"
                    >Voltar</Link
                >
                <Button
                    v-if="creator"
                    type="button"
                    variant="ghost"
                    class="ml-auto"
                    @click="remove"
                    >Apagar produtor</Button
                >
            </div>
        </Form>
    </div>
</template>
