<script setup lang="ts">
import { Form, Head, Link, router } from '@inertiajs/vue3';
import { ExternalLink } from '@lucide/vue';
import { computed } from 'vue';
import DashboardController from '@/actions/App/Http/Controllers/Admin/DashboardController';
import PageController from '@/actions/App/Http/Controllers/Admin/PageController';
import RichTextEditor from '@/components/admin/RichTextEditor.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Painel', href: DashboardController() },
            { title: 'Páginas', href: PageController.index() },
        ],
    },
});

const props = defineProps<{
    page: {
        id: number;
        title: string;
        slug: string;
        body: string;
        published: boolean;
        seo_title: string | null;
        seo_description: string | null;
        url: string;
    } | null;
}>();

const action = computed(() =>
    props.page
        ? PageController.update.form(props.page.id)
        : PageController.store.form(),
);
const remove = () => {
    if (
        props.page &&
        confirm(`Apagar a página "${props.page.title}"? Ela sai do site.`)
    ) {
        router.delete(PageController.destroy.url(props.page.id));
    }
};
</script>

<template>
    <Head :title="page ? page.title : 'Nova página'" />

    <div class="max-w-4xl space-y-6 p-4 md:p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading :title="page ? page.title : 'Nova página'" />
            <a
                v-if="page?.published"
                :href="page.url"
                target="_blank"
                rel="noopener"
                class="inline-flex items-center gap-1.5 text-sm underline underline-offset-4"
            >
                Ver no site <ExternalLink class="size-4" aria-hidden="true" />
            </a>
        </div>

        <Form
            v-bind="action"
            class="space-y-5"
            #default="{ errors, processing }"
        >
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="title">Título</Label>
                    <Input
                        id="title"
                        name="title"
                        required
                        maxlength="255"
                        :default-value="page?.title"
                    />
                    <InputError :message="errors.title" />
                </div>
                <div class="grid gap-2">
                    <Label for="slug">Endereço</Label>
                    <div class="flex items-center gap-1 text-sm">
                        <span class="text-muted-foreground">/</span>
                        <Input
                            id="slug"
                            name="slug"
                            required
                            pattern="[a-z0-9]+(-[a-z0-9]+)*"
                            :default-value="page?.slug"
                        />
                    </div>
                    <InputError :message="errors.slug" />
                </div>
            </div>

            <div class="grid gap-2">
                <Label for="body-editor">Texto</Label>
                <RichTextEditor
                    id="body-editor"
                    name="body"
                    :model-value="page?.body ?? ''"
                />
                <InputError :message="errors.body" />
            </div>

            <details class="rounded-2xl border p-4">
                <summary class="cursor-pointer font-bold">
                    SEO (opcional)
                </summary>
                <div class="mt-4 grid gap-4">
                    <div class="grid gap-2">
                        <Label for="seo_title">Título para o Google</Label>
                        <Input
                            id="seo_title"
                            name="seo_title"
                            maxlength="255"
                            :default-value="page?.seo_title ?? ''"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="seo_description"
                            >Descrição para o Google</Label
                        >
                        <textarea
                            id="seo_description"
                            name="seo_description"
                            rows="2"
                            maxlength="320"
                            class="rounded-md border bg-background px-3 py-2 text-sm"
                            :value="page?.seo_description ?? ''"
                        />
                    </div>
                </div>
            </details>

            <label class="flex items-center gap-2">
                <input
                    type="checkbox"
                    name="published"
                    value="1"
                    :checked="page?.published"
                />
                Publicada (visível no site)
            </label>

            <div class="flex items-center gap-3">
                <Button :disabled="processing">{{
                    page ? 'Salvar' : 'Criar página'
                }}</Button>
                <Link
                    :href="PageController.index()"
                    class="text-sm underline underline-offset-4"
                    >Voltar</Link
                >
                <Button
                    v-if="page"
                    type="button"
                    variant="ghost"
                    class="ml-auto"
                    @click="remove"
                    >Apagar página</Button
                >
            </div>
        </Form>
    </div>
</template>
