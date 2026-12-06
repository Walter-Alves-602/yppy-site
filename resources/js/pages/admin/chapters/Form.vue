<script setup lang="ts">
import { Form, Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ArrowRight,
    ExternalLink,
    Trash2,
    Upload,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import ChapterController from '@/actions/App/Http/Controllers/Admin/ChapterController';
import DashboardController from '@/actions/App/Http/Controllers/Admin/DashboardController';
import WorkController from '@/actions/App/Http/Controllers/Admin/WorkController';
import ReviewStatusBadge from '@/components/admin/ReviewStatusBadge.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Page = {
    id: number;
    position: number;
    url: string | null;
    width: number | null;
    height: number | null;
};

const props = defineProps<{
    work: { id: number; title: string };
    chapter: {
        id: number;
        title: string;
        number: string | null;
        slug: string;
        volume: string | null;
        warning: string | null;
        reviewStatus: string;
        reviewStatusLabel: string;
        reviewNotes: string | null;
        previewUrl: string;
        canSubmit: boolean;
        canDelete: boolean;
        pages: Page[];
    } | null;
    suggestedTitle?: string;
    staff?: boolean;
    maxMegapixels?: number;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Painel', href: DashboardController() },
            { title: 'Obras', href: WorkController.index() },
            { title: 'Capítulo', href: '#' },
        ],
    },
});

const formAction = computed(() =>
    props.chapter
        ? ChapterController.update.form(props.chapter.id)
        : ChapterController.store.form(props.work.id),
);

// ---- Envio de páginas: uma requisição por imagem, em ordem natural do nome.
const uploading = ref(false);
const progress = ref({ done: 0, total: 0, current: '' });
const uploadErrors = ref<string[]>([]);

const natural = new Intl.Collator('pt-BR', {
    numeric: true,
    sensitivity: 'base',
});

const postPage = (file: File) =>
    new Promise<void>((resolve) => {
        router.post(
            ChapterController.storePage.url(props.chapter!.id),
            { page: file },
            {
                forceFormData: true,
                preserveScroll: true,
                preserveState: true,
                only: ['chapter', 'errors', 'flash'],
                onError: (errors) => {
                    uploadErrors.value.push(
                        errors.page ?? `${file.name}: falha no envio.`,
                    );
                },
                onFinish: () => resolve(),
            },
        );
    });

const onFiles = async (event: Event) => {
    const input = event.target as HTMLInputElement;
    const files = Array.from(input.files ?? []).sort((a, b) =>
        natural.compare(a.name, b.name),
    );
    input.value = '';
    if (!files.length || !props.chapter) {
        return;
    }

    uploading.value = true;
    uploadErrors.value = [];
    progress.value = { done: 0, total: files.length, current: '' };

    for (const file of files) {
        progress.value.current = file.name;
        await postPage(file);
        progress.value.done++;
    }

    uploading.value = false;
};

// ---- Ordem das páginas
const reordering = ref(false);

// Leva a página da posição `from` para `to` (índices a partir de 0).
const moveTo = (from: number, to: number) => {
    if (!props.chapter || reordering.value) {
        return;
    }
    const ids = props.chapter.pages.map((p) => p.id);
    const target = Math.min(Math.max(to, 0), ids.length - 1);
    if (target === from) {
        return;
    }
    const [id] = ids.splice(from, 1);
    ids.splice(target, 0, id);
    reordering.value = true;
    router.put(
        ChapterController.reorderPages.url(props.chapter.id),
        { pages: ids },
        {
            preserveScroll: true,
            only: ['chapter', 'errors', 'flash'],
            onFinish: () => (reordering.value = false),
        },
    );
};

const move = (index: number, delta: number) => moveTo(index, index + delta);

// Campo "posição": digita o número e a página vai direto para lá.
const onPositionChange = (index: number, event: Event) => {
    const input = event.target as HTMLInputElement;
    const wanted = Number.parseInt(input.value, 10);
    if (Number.isNaN(wanted)) {
        input.value = String(index + 1);

        return;
    }
    moveTo(index, wanted - 1);
};

const removePage = (page: Page) => {
    if (confirm(`Remover a página ${page.position}?`)) {
        router.delete(ChapterController.destroyPage.url(page.id), {
            preserveScroll: true,
            only: ['chapter'],
        });
    }
};

const removeChapter = () => {
    if (
        props.chapter &&
        confirm('Remover o capítulo e todas as páginas? Não dá para desfazer.')
    ) {
        router.delete(ChapterController.destroy.url(props.chapter.id));
    }
};
</script>

<template>
    <Head :title="chapter ? `Editar: ${chapter.title}` : 'Novo capítulo'" />

    <div class="max-w-4xl space-y-6 p-4 md:p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading
                :title="chapter ? chapter.title : 'Novo capítulo'"
                :description="work.title"
            />
            <a
                v-if="chapter"
                :href="chapter.previewUrl"
                target="_blank"
                rel="noopener"
                class="inline-flex items-center gap-1.5 text-sm underline underline-offset-4"
            >
                Ver prévia <ExternalLink class="size-4" aria-hidden="true" />
            </a>
        </div>

        <!-- Curadoria -->
        <section v-if="chapter" class="space-y-3 rounded-2xl border p-5">
            <div class="flex flex-wrap items-center gap-3">
                <h2 class="font-bold">Curadoria</h2>
                <ReviewStatusBadge
                    :status="chapter.reviewStatus"
                    :label="chapter.reviewStatusLabel"
                />
            </div>
            <p
                v-if="
                    chapter.reviewStatus === 'rejected' && chapter.reviewNotes
                "
                class="rounded-xl bg-yppy-laranja/15 p-3 text-sm"
            >
                <strong>Observação da curadoria:</strong>
                {{ chapter.reviewNotes }}
            </p>
            <Form
                v-if="chapter.canSubmit"
                v-bind="ChapterController.submit.form(chapter.id)"
                #default="{ errors, processing }"
            >
                <Button :disabled="processing || uploading">
                    Enviar para a curadoria
                </Button>
                <InputError :message="errors.submit" class="mt-2" />
            </Form>
        </section>

        <!-- Dados -->
        <Form
            v-bind="formAction"
            class="space-y-4 rounded-2xl border p-5"
            #default="{ errors, processing }"
        >
            <h2 class="font-bold">Dados do capítulo</h2>
            <div class="grid gap-4 sm:grid-cols-[1fr_8rem_8rem]">
                <div class="grid gap-2">
                    <Label for="title">Título</Label>
                    <Input
                        id="title"
                        name="title"
                        required
                        maxlength="255"
                        :default-value="chapter?.title ?? suggestedTitle"
                    />
                    <InputError :message="errors.title" />
                </div>
                <div class="grid gap-2">
                    <Label for="number">Número</Label>
                    <Input
                        id="number"
                        name="number"
                        maxlength="20"
                        :default-value="chapter?.number ?? ''"
                        placeholder="automático"
                    />
                </div>
                <div class="grid gap-2">
                    <Label for="volume">Volume</Label>
                    <Input
                        id="volume"
                        name="volume"
                        maxlength="20"
                        :default-value="chapter?.volume ?? ''"
                    />
                </div>
            </div>
            <div class="grid gap-2">
                <Label for="warning">Aviso de conteúdo (opcional)</Label>
                <textarea
                    id="warning"
                    name="warning"
                    rows="2"
                    maxlength="1000"
                    class="rounded-md border bg-background px-3 py-2 text-sm"
                    :value="chapter?.warning ?? ''"
                    placeholder="Ex.: contém cenas de violência. Aparece antes das páginas."
                />
                <InputError :message="errors.warning" />
            </div>
            <div v-if="staff && chapter" class="grid gap-2">
                <Label for="slug">Endereço</Label>
                <Input
                    id="slug"
                    name="slug"
                    :default-value="chapter.slug"
                    pattern="[a-z0-9]+(-[a-z0-9]+)*"
                />
                <InputError :message="errors.slug" />
            </div>
            <div class="flex items-center gap-3">
                <Button :disabled="processing">
                    {{ chapter ? 'Salvar' : 'Criar capítulo' }}
                </Button>
                <Link
                    :href="ChapterController.index(work.id)"
                    class="text-sm underline underline-offset-4"
                >
                    Voltar
                </Link>
            </div>
        </Form>

        <!-- Páginas -->
        <section v-if="chapter" class="space-y-4 rounded-2xl border p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="font-bold">Páginas ({{ chapter.pages.length }})</h2>
                <label
                    class="inline-flex cursor-pointer items-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-bold text-primary-foreground hover:opacity-90"
                    :class="uploading ? 'pointer-events-none opacity-60' : ''"
                >
                    <Upload class="size-4" aria-hidden="true" />
                    Adicionar páginas
                    <input
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        multiple
                        class="sr-only"
                        :disabled="uploading"
                        @change="onFiles"
                    />
                </label>
            </div>
            <p class="text-sm text-muted-foreground">
                Selecione várias imagens de uma vez: elas entram no fim, na
                ordem do nome do arquivo (01, 02, 10...). JPG, PNG ou WebP, até
                {{ maxMegapixels }} megapixels cada.
            </p>
            <p
                v-if="chapter.pages.length > 1"
                class="text-sm text-muted-foreground"
            >
                Para mudar a ordem, use as setas embaixo de cada página ou
                digite a nova posição no número e tecle Enter.
            </p>

            <div v-if="uploading" role="status" class="space-y-2">
                <p class="text-sm">
                    Enviando {{ progress.done + 1 }} de {{ progress.total }}:
                    {{ progress.current }}
                </p>
                <div class="h-2 overflow-hidden rounded-full bg-muted">
                    <div
                        class="h-full bg-primary transition-all"
                        :style="{
                            width: `${(progress.done / progress.total) * 100}%`,
                        }"
                    />
                </div>
            </div>

            <ul
                v-if="uploadErrors.length"
                role="alert"
                class="space-y-1 rounded-xl bg-yppy-laranja/15 p-3 text-sm"
            >
                <li v-for="(err, i) in uploadErrors" :key="i">{{ err }}</li>
            </ul>

            <ol
                v-if="chapter.pages.length"
                class="grid grid-cols-2 gap-4 sm:grid-cols-4 lg:grid-cols-5"
            >
                <li
                    v-for="(page, i) in chapter.pages"
                    :key="page.id"
                    class="space-y-2"
                >
                    <img
                        v-if="page.url"
                        :src="page.url"
                        :alt="`Página ${page.position}`"
                        loading="lazy"
                        class="aspect-[2/3] w-full rounded-lg border object-cover"
                    />
                    <div
                        class="flex flex-wrap items-center justify-between gap-1 text-sm"
                    >
                        <label class="flex items-center gap-1">
                            <span class="sr-only"
                                >Posição da página {{ page.position }}</span
                            >
                            <input
                                :key="`${page.id}-${page.position}`"
                                type="number"
                                inputmode="numeric"
                                min="1"
                                :max="chapter.pages.length"
                                :value="i + 1"
                                :disabled="reordering"
                                title="Digite a nova posição e tecle Enter"
                                class="h-8 w-14 rounded-md border bg-background px-2 text-center"
                                @change="onPositionChange(i, $event)"
                            />
                        </label>
                        <span class="flex">
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                :disabled="i === 0 || reordering"
                                :aria-label="`Mover página ${page.position} uma posição para trás`"
                                title="Uma posição para trás"
                                @click="move(i, -1)"
                            >
                                <ArrowLeft class="size-4" />
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                :disabled="
                                    i === chapter.pages.length - 1 || reordering
                                "
                                :aria-label="`Mover página ${page.position} uma posição para frente`"
                                title="Uma posição para frente"
                                @click="move(i, 1)"
                            >
                                <ArrowRight class="size-4" />
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                :aria-label="`Remover página ${page.position}`"
                                @click="removePage(page)"
                            >
                                <Trash2 class="size-4" />
                            </Button>
                        </span>
                    </div>
                </li>
            </ol>
        </section>

        <div v-if="chapter?.canDelete" class="border-t pt-6">
            <Button variant="destructive" type="button" @click="removeChapter">
                Remover capítulo
            </Button>
        </div>
    </div>
</template>
