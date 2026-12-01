<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { ExternalLink, Plus, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import ChapterController from '@/actions/App/Http/Controllers/Admin/ChapterController';
import DashboardController from '@/actions/App/Http/Controllers/Admin/DashboardController';
import WorkController from '@/actions/App/Http/Controllers/Admin/WorkController';
import ReviewStatusBadge from '@/components/admin/ReviewStatusBadge.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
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

type Option = { value: string; label: string };
type Named = { id: number; name: string };

const props = defineProps<{
    work: {
        id: number;
        slug: string;
        title: string;
        alternative_title: string | null;
        synopsis: string | null;
        status: string;
        release_year: number | null;
        is_adult: boolean;
        is_featured: boolean;
        age_rating: string | null;
        age_rating_reason: string | null;
        is_kids: boolean;
        licensing: string | null;
        style_id: number | null;
        seo_title: string | null;
        seo_description: string | null;
        cover: string | null;
        genres: number[];
        tags: number[];
        creators: { id: number; role: string }[];
        links: { label: string; url: string }[];
        reviewStatus: string;
        reviewStatusLabel: string;
        reviewNotes: string | null;
        publicUrl: string;
        pendingRevision: { createdAt: string | null; fields: string[] } | null;
    } | null;
    options: {
        statuses: Option[];
        genres: Named[];
        styles: Named[];
        licensings: Option[];
        tags: Named[];
        creators: Named[];
        creatorRoles: Option[];
        ageRatings: Option[];
    };
    permissions: {
        staff: boolean;
        review: boolean;
        delete: boolean;
        proposesRevision: boolean | null;
        canSubmit: boolean | null;
    };
    maxMegapixels: number;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Painel', href: DashboardController() },
            { title: 'Obras', href: WorkController.index() },
        ],
    },
});

// Área infantil só com classificação Livre.
const ageRating = ref(props.work?.age_rating ?? '');

const isEdit = computed(() => props.work !== null);
const formAction = computed(() =>
    props.work
        ? WorkController.update.form(props.work.id)
        : WorkController.store.form(),
);

// Linhas dinâmicas de créditos e links.
const creators = ref(
    props.work?.creators.length
        ? props.work.creators.map((c) => ({ ...c }))
        : [],
);
const links = ref(props.work?.links.map((l) => ({ ...l })) ?? []);

// Prévia da capa escolhida antes de salvar.
const coverPreview = ref<string | null>(props.work?.cover ?? null);
const onCover = (event: Event) => {
    const file = (event.target as HTMLInputElement).files?.[0];
    coverPreview.value = file
        ? URL.createObjectURL(file)
        : (props.work?.cover ?? null);
};

const fieldLabels: Record<string, string> = {
    title: 'título',
    alternative_title: 'título alternativo',
    synopsis: 'sinopse',
    cover_path: 'capa',
    status: 'situação',
    is_adult: 'conteúdo adulto',
    release_year: 'ano',
};

// Remover obra: só com o título digitado (o servidor confere de novo).
const removeOpen = ref(false);
const confirmTitle = ref('');
const normalize = (s: string) => s.trim().toLocaleLowerCase('pt-BR');
const titleMatches = computed(
    () =>
        !!props.work &&
        normalize(confirmTitle.value) === normalize(props.work.title),
);
</script>

<template>
    <Head :title="work ? `Editar: ${work.title}` : 'Nova obra'" />

    <div class="max-w-4xl space-y-6 p-4 md:p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading
                :title="work ? work.title : 'Nova obra'"
                :description="
                    work
                        ? 'Edite os dados da obra.'
                        : 'A obra começa como rascunho e só aparece no site depois da curadoria.'
                "
            />
            <a
                v-if="work"
                :href="work.publicUrl"
                target="_blank"
                rel="noopener"
                class="inline-flex items-center gap-1.5 text-sm underline underline-offset-4"
            >
                Ver no site <ExternalLink class="size-4" aria-hidden="true" />
            </a>
        </div>

        <Link
            v-if="work"
            :href="ChapterController.index(work.id)"
            class="flex items-center justify-between rounded-2xl border p-5 transition-colors hover:border-primary"
        >
            <span>
                <span class="block font-bold">Capítulos</span>
                <span class="block text-sm text-muted-foreground">
                    Cadastre capítulos e envie as páginas.
                </span>
            </span>
            <span aria-hidden="true">→</span>
        </Link>

        <!-- Situação na curadoria -->
        <section
            v-if="work"
            class="space-y-3 rounded-2xl border p-5"
            aria-labelledby="curadoria"
        >
            <div class="flex flex-wrap items-center gap-3">
                <h2 id="curadoria" class="font-bold">Curadoria</h2>
                <ReviewStatusBadge
                    :status="work.reviewStatus"
                    :label="work.reviewStatusLabel"
                />
            </div>

            <p
                v-if="work.reviewStatus === 'rejected' && work.reviewNotes"
                class="rounded-xl bg-yppy-laranja/15 p-3 text-sm"
            >
                <strong>Observação da curadoria:</strong> {{ work.reviewNotes }}
            </p>
            <p
                v-if="work.reviewStatus === 'pending'"
                class="text-sm text-muted-foreground"
            >
                Enviada. A obra aparece no site quando um curador aprovar.
            </p>
            <p
                v-if="work.pendingRevision"
                class="text-sm text-muted-foreground"
            >
                Há alterações aguardando a curadoria:
                {{
                    work.pendingRevision.fields
                        .map((f) => fieldLabels[f] ?? f)
                        .join(', ')
                }}.
            </p>

            <Form
                v-if="permissions.canSubmit"
                v-bind="WorkController.submit.form(work.id)"
                #default="{ errors, processing }"
            >
                <Button :disabled="processing">Enviar para a curadoria</Button>
                <InputError :message="errors.submit" class="mt-2" />
            </Form>
        </section>

        <p
            v-if="permissions.proposesRevision"
            role="note"
            class="rounded-2xl bg-yppy-amarelo p-4 text-sm text-black"
        >
            Esta obra já está publicada. As alterações que você salvar vão para
            a curadoria e só entram no ar depois de aprovadas. Gêneros, créditos
            e links são ajustados pela equipe da Yppy.
        </p>

        <Form
            v-bind="formAction"
            class="space-y-6"
            #default="{ errors, processing }"
        >
            <!-- Dados principais -->
            <section class="space-y-4 rounded-2xl border p-5">
                <h2 class="font-bold">Dados da obra</h2>

                <div class="grid gap-2">
                    <Label for="title">Título</Label>
                    <Input
                        id="title"
                        name="title"
                        :default-value="work?.title"
                        required
                        maxlength="255"
                    />
                    <InputError :message="errors.title" />
                </div>

                <div class="grid gap-2">
                    <Label for="alternative_title">Título alternativo</Label>
                    <Input
                        id="alternative_title"
                        name="alternative_title"
                        :default-value="work?.alternative_title ?? ''"
                        maxlength="255"
                    />
                    <InputError :message="errors.alternative_title" />
                </div>

                <div class="grid gap-2">
                    <Label for="synopsis">Sinopse</Label>
                    <textarea
                        id="synopsis"
                        name="synopsis"
                        rows="6"
                        maxlength="5000"
                        class="rounded-md border bg-background px-3 py-2 text-sm"
                        :value="work?.synopsis ?? ''"
                    />
                    <InputError :message="errors.synopsis" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="status">Situação da publicação</Label>
                        <select
                            id="status"
                            name="status"
                            class="h-9 rounded-md border bg-background px-3 text-sm"
                        >
                            <option
                                v-for="s in options.statuses"
                                :key="s.value"
                                :value="s.value"
                                :selected="
                                    (work?.status ?? 'ongoing') === s.value
                                "
                            >
                                {{ s.label }}
                            </option>
                        </select>
                        <InputError :message="errors.status" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="release_year">Ano de lançamento</Label>
                        <Input
                            id="release_year"
                            name="release_year"
                            type="number"
                            min="1900"
                            :default-value="work?.release_year ?? ''"
                        />
                        <InputError :message="errors.release_year" />
                    </div>
                </div>

                <label class="flex items-start gap-2 text-sm">
                    <input
                        type="checkbox"
                        name="is_adult"
                        value="1"
                        :checked="work?.is_adult"
                        class="mt-0.5"
                    />
                    <span>
                        Conteúdo adulto
                        <span class="block text-muted-foreground">
                            Informativo para a curadoria. A classificação
                            indicativa é definida pelo curador.
                        </span>
                    </span>
                </label>
            </section>

            <!-- Capa -->
            <section class="space-y-4 rounded-2xl border p-5">
                <h2 class="font-bold">Capa</h2>
                <div class="flex flex-wrap items-start gap-5">
                    <img
                        v-if="coverPreview"
                        :src="coverPreview"
                        alt="Prévia da capa"
                        class="h-48 w-32 rounded-xl object-cover"
                    />
                    <div class="grid flex-1 gap-2">
                        <Label for="cover">
                            {{ work?.cover ? 'Trocar capa' : 'Enviar capa' }}
                        </Label>
                        <input
                            id="cover"
                            name="cover"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            class="text-sm"
                            @change="onCover"
                        />
                        <p class="text-sm text-muted-foreground">
                            JPG, PNG ou WebP, até 20 MB e
                            {{ maxMegapixels }} megapixels. O site converte e
                            gera as versões menores automaticamente.
                        </p>
                        <InputError :message="errors.cover" />
                    </div>
                </div>
            </section>

            <!-- Classificação: gêneros e tags -->
            <fieldset
                class="space-y-4 rounded-2xl border p-5 disabled:opacity-60"
                :disabled="!!permissions.proposesRevision"
            >
                <legend class="px-1 font-bold">Estilo, gêneros e tags</legend>
                <div class="grid max-w-xs gap-2">
                    <Label for="style_id">Estilo</Label>
                    <select
                        id="style_id"
                        name="style_id"
                        class="h-9 rounded-md border bg-background px-3 text-sm"
                    >
                        <option value="">Não definido</option>
                        <option
                            v-for="st in options.styles"
                            :key="st.id"
                            :value="st.id"
                            :selected="work?.style_id === st.id"
                        >
                            {{ st.name }}
                        </option>
                    </select>
                    <InputError :message="errors.style_id" />
                </div>
                <p class="text-sm font-medium">Gêneros</p>
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                    <label
                        v-for="g in options.genres"
                        :key="g.id"
                        class="flex items-center gap-2 text-sm"
                    >
                        <input
                            type="checkbox"
                            name="genres[]"
                            :value="g.id"
                            :checked="work?.genres.includes(g.id)"
                        />
                        {{ g.name }}
                    </label>
                </div>
                <template v-if="options.tags.length">
                    <p class="text-sm font-medium">Tags</p>
                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                        <label
                            v-for="t in options.tags"
                            :key="t.id"
                            class="flex items-center gap-2 text-sm"
                        >
                            <input
                                type="checkbox"
                                name="tags[]"
                                :value="t.id"
                                :checked="work?.tags.includes(t.id)"
                            />
                            {{ t.name }}
                        </label>
                    </div>
                </template>
            </fieldset>

            <!-- Créditos -->
            <fieldset
                class="space-y-3 rounded-2xl border p-5 disabled:opacity-60"
                :disabled="!!permissions.proposesRevision"
            >
                <legend class="px-1 font-bold">Créditos</legend>
                <p
                    v-if="!permissions.staff"
                    class="text-sm text-muted-foreground"
                >
                    Você entra automaticamente nos créditos. Adicione aqui
                    outras pessoas que participaram.
                </p>
                <div
                    v-for="(credit, i) in creators"
                    :key="i"
                    class="flex flex-wrap items-center gap-2"
                >
                    <label class="sr-only" :for="`creator-${i}`"
                        >Produtor</label
                    >
                    <select
                        :id="`creator-${i}`"
                        v-model="credit.id"
                        :name="`creators[${i}][id]`"
                        class="h-9 min-w-48 flex-1 rounded-md border bg-background px-3 text-sm"
                    >
                        <option
                            v-for="c in options.creators"
                            :key="c.id"
                            :value="c.id"
                        >
                            {{ c.name }}
                        </option>
                    </select>
                    <label class="sr-only" :for="`role-${i}`">Função</label>
                    <select
                        :id="`role-${i}`"
                        v-model="credit.role"
                        :name="`creators[${i}][role]`"
                        class="h-9 rounded-md border bg-background px-3 text-sm"
                    >
                        <option
                            v-for="r in options.creatorRoles"
                            :key="r.value"
                            :value="r.value"
                        >
                            {{ r.label }}
                        </option>
                    </select>
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        :aria-label="`Remover crédito ${i + 1}`"
                        @click="creators.splice(i, 1)"
                    >
                        <Trash2 class="size-4" />
                    </Button>
                </div>
                <InputError
                    :message="errors['creators.0.id'] ?? errors.creators"
                />
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    :disabled="!options.creators.length"
                    @click="
                        creators.push({
                            id: options.creators[0]?.id ?? 0,
                            role: 'author',
                        })
                    "
                >
                    <Plus class="size-4" /> Adicionar crédito
                </Button>
            </fieldset>

            <!-- Links -->
            <fieldset
                class="space-y-3 rounded-2xl border p-5 disabled:opacity-60"
                :disabled="!!permissions.proposesRevision"
            >
                <legend class="px-1 font-bold">Onde encontrar</legend>
                <p class="text-sm text-muted-foreground">
                    Links para comprar ou ler em outras plataformas (Amazon,
                    Catarse, Tapas...).
                </p>
                <div
                    v-for="(link, i) in links"
                    :key="i"
                    class="flex flex-wrap items-center gap-2"
                >
                    <Input
                        v-model="link.label"
                        :name="`links[${i}][label]`"
                        placeholder="Nome (ex.: Amazon)"
                        maxlength="60"
                        class="w-48"
                        :aria-label="`Nome do link ${i + 1}`"
                    />
                    <Input
                        v-model="link.url"
                        :name="`links[${i}][url]`"
                        type="url"
                        placeholder="Endereço completo do link"
                        class="min-w-60 flex-1"
                        :aria-label="`Endereço do link ${i + 1}`"
                    />
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        :aria-label="`Remover link ${i + 1}`"
                        @click="links.splice(i, 1)"
                    >
                        <Trash2 class="size-4" />
                    </Button>
                    <InputError
                        :message="
                            errors[`links.${i}.url`] ??
                            errors[`links.${i}.label`]
                        "
                        class="w-full"
                    />
                </div>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    :disabled="links.length >= 10"
                    @click="links.push({ label: '', url: '' })"
                >
                    <Plus class="size-4" /> Adicionar link
                </Button>
            </fieldset>

            <!-- Só curador/admin -->
            <section
                v-if="permissions.review"
                class="space-y-4 rounded-2xl border border-primary/40 p-5"
            >
                <h2 class="font-bold">Curadoria</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="age_rating">Classificação indicativa</Label>
                        <select
                            id="age_rating"
                            v-model="ageRating"
                            name="age_rating"
                            class="h-9 rounded-md border bg-background px-3 text-sm"
                        >
                            <option value="">Não definida</option>
                            <option
                                v-for="r in options.ageRatings"
                                :key="r.value"
                                :value="r.value"
                            >
                                {{ r.label }}
                            </option>
                        </select>
                        <InputError :message="errors.age_rating" />
                    </div>
                    <label
                        class="flex items-center gap-2 self-end pb-2 text-sm"
                    >
                        <input
                            type="checkbox"
                            name="is_featured"
                            value="1"
                            :checked="work?.is_featured"
                        />
                        Destaque na página inicial
                    </label>
                </div>
                <div class="grid gap-2">
                    <Label for="age_rating_reason">
                        Justificativa da classificação
                    </Label>
                    <textarea
                        id="age_rating_reason"
                        name="age_rating_reason"
                        rows="2"
                        maxlength="500"
                        placeholder="Ex.: violência moderada e linguagem imprópria."
                        class="rounded-md border bg-background px-3 py-2 text-sm"
                        :value="work?.age_rating_reason ?? ''"
                    />
                    <p class="text-sm text-muted-foreground">
                        Aparece para o leitor antes do conteúdo. Obrigatória
                        para publicar, exceto em "Livre".
                    </p>
                    <InputError :message="errors.age_rating_reason" />
                </div>
                <label class="flex items-start gap-2 text-sm">
                    <input
                        type="checkbox"
                        name="is_kids"
                        value="1"
                        :checked="work?.is_kids"
                        :disabled="ageRating !== 'L'"
                        class="mt-0.5"
                    />
                    <span>
                        Área infantil
                        <span class="block text-muted-foreground">
                            Só para obras com classificação Livre pensadas para
                            crianças.
                        </span>
                    </span>
                </label>
                <InputError :message="errors.is_kids" />
            </section>

            <!-- Só equipe -->
            <section
                v-if="permissions.staff"
                class="space-y-4 rounded-2xl border p-5"
            >
                <h2 class="font-bold">Vínculo, endereço e SEO</h2>
                <div class="grid max-w-xs gap-2">
                    <Label for="licensing">Vínculo com a Yppy</Label>
                    <select
                        id="licensing"
                        name="licensing"
                        class="h-9 rounded-md border bg-background px-3 text-sm"
                    >
                        <option value="">Não informado</option>
                        <option
                            v-for="l in options.licensings"
                            :key="l.value"
                            :value="l.value"
                            :selected="work?.licensing === l.value"
                        >
                            {{ l.label }}
                        </option>
                    </select>
                    <InputError :message="errors.licensing" />
                </div>
                <div class="grid gap-2">
                    <Label for="slug">Endereço</Label>
                    <div class="flex items-center gap-1 text-sm">
                        <span class="text-muted-foreground">/leronline/</span>
                        <Input
                            id="slug"
                            name="slug"
                            :default-value="work?.slug ?? ''"
                            placeholder="gerado a partir do título"
                            pattern="[a-z0-9]+(-[a-z0-9]+)*"
                        />
                    </div>
                    <p v-if="isEdit" class="text-sm text-muted-foreground">
                        Cuidado: mudar o endereço quebra links já
                        compartilhados.
                    </p>
                    <InputError :message="errors.slug" />
                </div>
                <div class="grid gap-2">
                    <Label for="seo_title">Título para o Google</Label>
                    <Input
                        id="seo_title"
                        name="seo_title"
                        :default-value="work?.seo_title ?? ''"
                        maxlength="255"
                        placeholder="Se vazio, usa o título da obra"
                    />
                </div>
                <div class="grid gap-2">
                    <Label for="seo_description">Descrição para o Google</Label>
                    <textarea
                        id="seo_description"
                        name="seo_description"
                        rows="2"
                        maxlength="320"
                        class="rounded-md border bg-background px-3 py-2 text-sm"
                        :value="work?.seo_description ?? ''"
                        placeholder="Se vazio, usa o começo da sinopse"
                    />
                </div>
            </section>

            <div class="flex flex-wrap items-center gap-3">
                <Button :disabled="processing">
                    {{
                        permissions.proposesRevision
                            ? 'Enviar alterações para a curadoria'
                            : isEdit
                              ? 'Salvar'
                              : 'Criar rascunho'
                    }}
                </Button>
                <Link
                    :href="WorkController.index()"
                    class="text-sm underline underline-offset-4"
                >
                    Cancelar
                </Link>
            </div>
        </Form>

        <div v-if="work && permissions.delete" class="border-t pt-6">
            <Dialog v-model:open="removeOpen">
                <DialogTrigger as-child>
                    <Button
                        variant="destructive"
                        type="button"
                        data-test="remove-work-button"
                    >
                        Remover obra
                    </Button>
                </DialogTrigger>
                <DialogContent>
                    <Form
                        v-bind="WorkController.destroy.form(work.id)"
                        class="space-y-6"
                        v-slot="{ errors, processing }"
                    >
                        <DialogHeader class="space-y-3">
                            <DialogTitle
                                >Remover "{{ work.title }}"?</DialogTitle
                            >
                            <DialogDescription>
                                A obra e os capítulos saem do site na hora. Ela
                                fica em "Obras removidas", na lista de obras, e
                                um administrador pode restaurá-la.
                            </DialogDescription>
                        </DialogHeader>
                        <div class="grid gap-2">
                            <Label for="confirm_title"
                                >Para confirmar, digite o título da obra</Label
                            >
                            <Input
                                id="confirm_title"
                                v-model="confirmTitle"
                                name="confirm_title"
                                autocomplete="off"
                                :placeholder="work.title"
                            />
                            <InputError :message="errors.confirm_title" />
                        </div>
                        <DialogFooter class="gap-2">
                            <DialogClose as-child>
                                <Button variant="secondary" type="button"
                                    >Cancelar</Button
                                >
                            </DialogClose>
                            <Button
                                type="submit"
                                variant="destructive"
                                :disabled="processing || !titleMatches"
                                data-test="confirm-remove-work-button"
                            >
                                Remover obra
                            </Button>
                        </DialogFooter>
                    </Form>
                </DialogContent>
            </Dialog>
        </div>
    </div>
</template>
