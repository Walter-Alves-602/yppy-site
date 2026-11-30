<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ExternalLink } from '@lucide/vue';
import CurationController from '@/actions/App/Http/Controllers/Admin/CurationController';
import DashboardController from '@/actions/App/Http/Controllers/Admin/DashboardController';
import ReviewActions from '@/components/admin/ReviewActions.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Painel', href: DashboardController() },
            { title: 'Curadoria', href: CurationController.index() },
        ],
    },
});

type Option = { value: string; label: string };

defineProps<{
    works: {
        id: number;
        title: string;
        cover: string | null;
        synopsis: string;
        isAdult: boolean;
        ageRating: string | null;
        ageRatingReason: string | null;
        isKids: boolean;
        licensing: string | null;
        submittedBy: string | null;
        submittedAt: string | null;
        previewUrl: string;
        editUrl: string;
    }[];
    chapters: {
        id: number;
        title: string;
        work: string;
        pages: number;
        warning: string | null;
        submittedAt: string | null;
        previewUrl: string;
    }[];
    revisions: {
        id: number;
        work: string;
        submittedBy: string | null;
        submittedAt: string | null;
        changes: {
            field: string;
            before: string | null;
            after: string | null;
        }[];
    }[];
    applications: {
        id: number;
        name: string;
        email: string;
        artisticName: string | null;
        workTitle: string | null;
        age: number | null;
        isMinor: boolean;
        incompleteStory: boolean;
        answers: Record<string, unknown>;
        message: string | null;
        portfolioUrl: string | null;
        workUrl: string | null;
        fileUrl: string | null;
        createdAt: string | null;
    }[];
    guardianPending: {
        id: number;
        name: string;
        email: string;
        workTitle: string | null;
        approvedAt: string | null;
    }[];
    rejectionReasons: Option[];
    flagged: {
        id: number;
        title: string;
        work: string;
        pages: number;
        publishedAt: string | null;
        isPublished: boolean;
        flag: string;
        previewUrl: string;
    }[];
    claims: {
        id: number;
        name: string;
        email: string;
        creator: string;
        creatorUrl: string;
        works: string[];
        pollenReserved: number;
        message: string;
        evidence: string[];
        createdAt: string | null;
    }[];
    ageRatings: Option[];
    licensings: Option[];
}>();

const fieldLabels: Record<string, string> = {
    title: 'Título',
    alternative_title: 'Título alternativo',
    synopsis: 'Sinopse',
    cover_path: 'Capa',
    status: 'Situação',
    is_adult: 'Conteúdo adulto',
    release_year: 'Ano',
};

const when = (iso: string | null) =>
    iso
        ? new Intl.DateTimeFormat('pt-BR', {
              dateStyle: 'short',
              timeStyle: 'short',
          }).format(new Date(iso))
        : '';

// Rótulos das respostas do formulário "Quero publicar".
const answerLabels: Record<string, string> = {
    nome_artistico: 'Nome artístico',
    data_nascimento: 'Data de nascimento',
    idade: 'Idade no envio',
    cidade: 'Cidade',
    apresentacao: 'Apresentação',
    links: 'Links do trabalho',
    ja_publicou: 'Já publicou HQs?',
    onde_publicou: 'Onde publicou',
    titulo: 'Título',
    participacao: 'Participação',
    equipe: 'Equipe',
    estilo: 'Estilo',
    generos: 'Gêneros',
    sinopse: 'Sinopse',
    publico: 'Público',
    temas_sensiveis: 'Temas sensíveis',
    comprovacao_constancia: 'Comprovação de constância',
    publicada_em_outro_lugar: 'Já publicada em outro lugar?',
    onde_foi_publicada: 'Onde foi publicada',
    autorizacoes: 'Autorizações',
};
const answerLabel = (key: string) => answerLabels[key] ?? key;
const answerText = (value: unknown): string => {
    if (value === null || value === undefined || value === '') {
        return '—';
    }
    if (typeof value === 'boolean') {
        return value ? 'Sim' : 'Não';
    }
    if (Array.isArray(value)) {
        return value.length
            ? value
                  .map((v) =>
                      typeof v === 'object' && v !== null
                          ? Object.values(v).filter(Boolean).join(' · ')
                          : String(v),
                  )
                  .join('\n')
            : '—';
    }
    if (typeof value === 'object') {
        return 'Todas aceitas';
    }

    return String(value);
};

const guardianReceived = (id: number, name: string) => {
    if (
        confirm(
            `Registrar a autorização dos pais de ${name}? As obras aprovadas vão ao ar na hora.`,
        )
    ) {
        router.post(
            CurationController.guardianAuthorized.url(id),
            {},
            { preserveScroll: true },
        );
    }
};

// Conferência: manter o capítulo ou tirá-lo do site (pede confirmação para tirar).
const resolveFlag = (id: number, decision: 'keep' | 'remove', title = '') => {
    if (decision === 'remove' && !confirm(`Tirar "${title}" do site?`)) {
        return;
    }
    router.post(
        CurationController.resolveFlag.url(id),
        { decision },
        { preserveScroll: true },
    );
};
</script>

<template>
    <Head title="Curadoria" />

    <div class="max-w-5xl space-y-10 p-4 md:p-6">
        <Heading
            title="Curadoria"
            description="O que for aprovado aparece no site imediatamente. Recusas voltam para o autor com a sua observação."
        />

        <p
            v-if="
                !works.length &&
                !chapters.length &&
                !revisions.length &&
                !applications.length &&
                !claims.length &&
                !flagged.length &&
                !guardianPending.length
            "
            class="rounded-2xl border p-10 text-center text-muted-foreground"
        >
            Nada aguardando curadoria. 🎉
        </p>

        <!-- Obras novas -->
        <section v-if="works.length" aria-labelledby="obras">
            <h2 id="obras" class="mb-4 text-lg font-bold">
                Obras novas ({{ works.length }})
            </h2>
            <ul class="space-y-4">
                <li
                    v-for="work in works"
                    :key="work.id"
                    class="flex flex-wrap gap-5 rounded-2xl border p-5"
                >
                    <img
                        v-if="work.cover"
                        :src="work.cover"
                        alt=""
                        class="h-40 w-28 rounded-xl object-cover"
                    />
                    <div class="min-w-64 flex-1 space-y-3">
                        <div>
                            <p class="text-lg font-bold">{{ work.title }}</p>
                            <p class="text-sm text-muted-foreground">
                                Enviada por {{ work.submittedBy ?? '—' }} em
                                {{ when(work.submittedAt) }}
                                <template v-if="work.isAdult">
                                    · autor marcou como conteúdo adulto
                                </template>
                            </p>
                        </div>
                        <p class="text-sm">{{ work.synopsis }}</p>
                        <div class="flex gap-4 text-sm">
                            <a
                                :href="work.previewUrl"
                                target="_blank"
                                rel="noopener"
                                class="inline-flex items-center gap-1 underline underline-offset-4"
                            >
                                Ver prévia <ExternalLink class="size-3.5" />
                            </a>
                            <Link
                                :href="work.editUrl"
                                class="underline underline-offset-4"
                            >
                                Ver cadastro completo
                            </Link>
                        </div>
                        <ReviewActions
                            :id-prefix="`obra-${work.id}`"
                            :approve="
                                CurationController.approveWork.form(work.id)
                            "
                            :reject="
                                CurationController.rejectWork.form(work.id)
                            "
                            :reasons="rejectionReasons"
                            :classification="{
                                ageRatings,
                                licensings,
                                ageRating: work.ageRating,
                                reason: work.ageRatingReason,
                                isKids: work.isKids,
                                licensing: work.licensing,
                            }"
                        />
                    </div>
                </li>
            </ul>
        </section>

        <!-- Capítulos -->
        <section v-if="chapters.length" aria-labelledby="capitulos">
            <h2 id="capitulos" class="mb-4 text-lg font-bold">
                Capítulos ({{ chapters.length }})
            </h2>
            <ul class="space-y-4">
                <li
                    v-for="chapter in chapters"
                    :key="chapter.id"
                    class="space-y-3 rounded-2xl border p-5"
                >
                    <div>
                        <p class="font-bold">
                            {{ chapter.work }} — {{ chapter.title }}
                        </p>
                        <p class="text-sm text-muted-foreground">
                            {{ chapter.pages }} página(s) · enviado em
                            {{ when(chapter.submittedAt) }}
                        </p>
                        <p v-if="chapter.warning" class="mt-1 text-sm">
                            <strong>Aviso de conteúdo:</strong>
                            {{ chapter.warning }}
                        </p>
                    </div>
                    <a
                        :href="chapter.previewUrl"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center gap-1 text-sm underline underline-offset-4"
                    >
                        Ler o capítulo <ExternalLink class="size-3.5" />
                    </a>
                    <ReviewActions
                        :id-prefix="`cap-${chapter.id}`"
                        :approve="
                            CurationController.approveChapter.form(chapter.id)
                        "
                        :reject="
                            CurationController.rejectChapter.form(chapter.id)
                        "
                        :reasons="rejectionReasons"
                    />
                </li>
            </ul>
        </section>

        <!-- Alterações em obras publicadas -->
        <section v-if="revisions.length" aria-labelledby="alteracoes">
            <h2 id="alteracoes" class="mb-4 text-lg font-bold">
                Alterações em obras publicadas ({{ revisions.length }})
            </h2>
            <ul class="space-y-4">
                <li
                    v-for="revision in revisions"
                    :key="revision.id"
                    class="space-y-3 rounded-2xl border p-5"
                >
                    <p class="font-bold">{{ revision.work }}</p>
                    <p class="text-sm text-muted-foreground">
                        Proposta por {{ revision.submittedBy ?? '—' }} em
                        {{ when(revision.submittedAt) }}
                    </p>
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-muted-foreground">
                                <th class="py-1 pr-4 font-normal">Campo</th>
                                <th class="py-1 pr-4 font-normal">No ar</th>
                                <th class="py-1 font-normal">Proposto</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="change in revision.changes"
                                :key="change.field"
                                class="border-t align-top"
                            >
                                <th class="py-2 pr-4 text-left font-bold">
                                    {{
                                        fieldLabels[change.field] ??
                                        change.field
                                    }}
                                </th>
                                <td class="py-2 pr-4 whitespace-pre-line">
                                    <img
                                        v-if="
                                            change.field === 'cover_path' &&
                                            change.before
                                        "
                                        :src="change.before"
                                        alt="Capa atual"
                                        class="h-28 rounded-lg"
                                    />
                                    <span v-else>{{
                                        change.before ?? '—'
                                    }}</span>
                                </td>
                                <td class="py-2 whitespace-pre-line">
                                    <img
                                        v-if="
                                            change.field === 'cover_path' &&
                                            change.after
                                        "
                                        :src="change.after"
                                        alt="Capa proposta"
                                        class="h-28 rounded-lg"
                                    />
                                    <span v-else>{{
                                        change.after ?? '—'
                                    }}</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <ReviewActions
                        :id-prefix="`alt-${revision.id}`"
                        :approve="
                            CurationController.approveRevision.form(revision.id)
                        "
                        :reject="
                            CurationController.rejectRevision.form(revision.id)
                        "
                    />
                </li>
            </ul>
        </section>

        <!-- Pedidos para publicar na Yppy ("Quero ser autor") -->
        <section v-if="applications.length" aria-labelledby="autores">
            <h2 id="autores" class="mb-4 text-lg font-bold">
                Pedidos para publicar ({{ applications.length }})
            </h2>
            <ul class="space-y-4">
                <li
                    v-for="app in applications"
                    :key="app.id"
                    class="space-y-3 rounded-2xl border p-5"
                >
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="text-lg font-bold">
                            {{ app.workTitle ?? 'Pedido para virar autor' }}
                        </p>
                        <span
                            v-if="app.isMinor"
                            class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-bold text-amber-900"
                            >Autor menor de idade ({{ app.age }} anos)</span
                        >
                        <span
                            v-if="app.incompleteStory"
                            class="rounded-full bg-sky-100 px-2 py-0.5 text-xs font-bold text-sky-900"
                            >Pede publicação em andamento</span
                        >
                    </div>
                    <p class="text-sm text-muted-foreground">
                        {{ app.artisticName ?? app.name }} ({{ app.email
                        }}<template v-if="app.age !== null">
                            · {{ app.age }} anos</template
                        >) · enviado em {{ when(app.createdAt) }}
                    </p>

                    <div class="flex flex-wrap gap-3 text-sm">
                        <a
                            v-if="app.fileUrl"
                            :href="app.fileUrl"
                            class="inline-flex items-center gap-1 font-bold underline underline-offset-4"
                            >Baixar a obra</a
                        >
                        <a
                            v-if="app.workUrl"
                            :href="app.workUrl"
                            target="_blank"
                            rel="noopener noreferrer nofollow"
                            class="inline-flex items-center gap-1 font-bold underline underline-offset-4"
                        >
                            Abrir a obra (link)
                            <ExternalLink class="size-3.5" />
                        </a>
                    </div>

                    <details
                        v-if="Object.keys(app.answers).length"
                        class="text-sm"
                    >
                        <summary class="cursor-pointer font-medium">
                            Todas as respostas
                        </summary>
                        <dl class="mt-2 grid gap-2 sm:grid-cols-[220px_1fr]">
                            <template
                                v-for="(value, key) in app.answers"
                                :key="key"
                            >
                                <dt class="font-medium text-muted-foreground">
                                    {{ answerLabel(String(key)) }}
                                </dt>
                                <dd class="m-0 whitespace-pre-line">
                                    {{ answerText(value) }}
                                </dd>
                            </template>
                        </dl>
                    </details>
                    <p v-else class="text-sm whitespace-pre-line">
                        {{ app.message }}
                    </p>

                    <ReviewActions
                        :id-prefix="`autor-${app.id}`"
                        :approve="
                            CurationController.approveApplication.form(app.id)
                        "
                        :reject="
                            CurationController.rejectApplication.form(app.id)
                        "
                        :reasons="rejectionReasons"
                    />
                </li>
            </ul>
        </section>

        <!-- Autores menores aprovados: esperando a autorização dos pais -->
        <section v-if="guardianPending.length" aria-labelledby="autorizacao">
            <h2 id="autorizacao" class="mb-1 text-lg font-bold">
                Autorização dos pais pendente ({{ guardianPending.length }})
            </h2>
            <p class="mb-4 text-sm text-muted-foreground">
                Sem a autorização, as obras aprovadas só vão ao ar quando o
                autor fizer 18 anos. Ao registrar, elas são publicadas na hora.
            </p>
            <ul class="space-y-3">
                <li
                    v-for="g in guardianPending"
                    :key="g.id"
                    class="flex flex-wrap items-center gap-3 rounded-2xl border p-4"
                >
                    <p class="mr-auto text-sm">
                        <strong>{{ g.name }}</strong> ({{ g.email }}) ·
                        {{ g.workTitle }} · aprovado em
                        {{ when(g.approvedAt) }}
                    </p>
                    <Button
                        size="sm"
                        variant="outline"
                        @click="guardianReceived(g.id, g.name)"
                        >Autorização recebida</Button
                    >
                </li>
            </ul>
        </section>

        <!-- Conferência pedida pela equipe (ex.: possível duplicata) -->
        <section v-if="flagged.length" aria-labelledby="conferir">
            <h2 id="conferir" class="mb-1 text-lg font-bold">
                Para conferir ({{ flagged.length }})
            </h2>
            <p class="mb-4 text-sm text-muted-foreground">
                Continuam no site até você decidir.
            </p>
            <ul class="space-y-4">
                <li
                    v-for="c in flagged"
                    :key="c.id"
                    class="space-y-3 rounded-2xl border p-5"
                >
                    <p
                        class="text-sm font-medium text-amber-700 dark:text-amber-400"
                    >
                        {{ c.flag }}
                    </p>
                    <p>
                        <strong>{{ c.title }}</strong>
                        <span class="text-muted-foreground">
                            · {{ c.work }} · {{ c.pages }} páginas · publicado
                            em {{ when(c.publishedAt) }}</span
                        >
                    </p>
                    <div class="flex flex-wrap items-center gap-2">
                        <a
                            :href="c.previewUrl"
                            target="_blank"
                            rel="noopener"
                            class="mr-auto inline-flex items-center gap-1 text-sm underline underline-offset-4"
                        >
                            Ver capítulo <ExternalLink class="size-3.5" />
                        </a>
                        <Button
                            size="sm"
                            variant="outline"
                            @click="resolveFlag(c.id, 'keep')"
                            >Manter no site</Button
                        >
                        <Button
                            size="sm"
                            variant="destructive"
                            @click="resolveFlag(c.id, 'remove', c.title)"
                            >Tirar do site</Button
                        >
                    </div>
                </li>
            </ul>
        </section>

        <!-- Reivindicações de autoria (conta pede para ser um produtor já cadastrado) -->
        <section v-if="claims.length" aria-labelledby="autoria">
            <h2 id="autoria" class="mb-4 text-lg font-bold">
                Reivindicações de autoria ({{ claims.length }})
            </h2>
            <ul class="space-y-4">
                <li
                    v-for="claim in claims"
                    :key="claim.id"
                    class="space-y-3 rounded-2xl border p-5"
                >
                    <p>
                        <strong>{{ claim.name }}</strong>
                        <span class="text-muted-foreground">
                            ({{ claim.email }})</span
                        >
                        diz ser
                        <a
                            :href="claim.creatorUrl"
                            target="_blank"
                            rel="noopener"
                            class="font-bold underline underline-offset-4"
                            >{{ claim.creator }}</a
                        >
                    </p>
                    <p
                        v-if="claim.works.length"
                        class="text-sm text-muted-foreground"
                    >
                        Obras: {{ claim.works.join(', ') }}
                        <template v-if="claim.pollenReserved">
                            · {{ claim.pollenReserved }} Pólen reservado (vai
                            para a conta se aprovar)</template
                        >
                    </p>
                    <p class="text-sm whitespace-pre-line">
                        {{ claim.message }}
                    </p>
                    <ul class="space-y-1 text-sm">
                        <li v-for="url in claim.evidence" :key="url">
                            <a
                                :href="url"
                                target="_blank"
                                rel="noopener noreferrer nofollow"
                                class="inline-flex items-center gap-1 break-all underline underline-offset-4"
                            >
                                {{ url }} <ExternalLink class="size-3.5" />
                            </a>
                        </li>
                    </ul>
                    <ReviewActions
                        :id-prefix="`autoria-${claim.id}`"
                        :approve="
                            CurationController.approveClaim.form(claim.id)
                        "
                        :reject="CurationController.rejectClaim.form(claim.id)"
                    />
                </li>
            </ul>
        </section>
    </div>
</template>
