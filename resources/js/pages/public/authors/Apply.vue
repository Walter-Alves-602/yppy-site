<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { Plus, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';

type Option = { value: string; label: string };
type Named = { id: number; name: string };

const props = defineProps<{
    state: 'form' | 'pending' | 'author';
    pendingTitle: string | null;
    account: { name: string; birthDate: string | null };
    options: {
        roles: Option[];
        audiences: Option[];
        styles: Named[];
        genres: Named[];
        maxFileMb: number;
    };
    criteriaUrl: string;
    termsUrl: string;
    privacyUrl: string;
}>();

// Idade calculada na hora (pesquisa de público e regra de autores menores).
const birthDate = ref(props.account.birthDate ?? '');
const age = computed(() => {
    if (!birthDate.value) {
        return null;
    }
    const birth = new Date(`${birthDate.value}T00:00:00`);
    const today = new Date();
    let years = today.getFullYear() - birth.getFullYear();
    const beforeBirthday =
        today.getMonth() < birth.getMonth() ||
        (today.getMonth() === birth.getMonth() &&
            today.getDate() < birth.getDate());

    return beforeBirthday ? years - 1 : years;
});

const links = ref<string[]>(['']);
const coauthors = ref<{ account: string; name: string; role: string }[]>([]);
const publishedBefore = ref('0');
const elsewhere = ref('0');
const incomplete = ref(false);

const input =
    'w-full rounded-2xl border border-site-border bg-site-bg px-4 py-2.5';
</script>

<template>
    <Head title="Quero publicar na Yppy" />

    <div class="bg-site-band">
        <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
            <h1 class="font-display text-4xl text-site-link sm:text-5xl">
                Quero publicar na Yppy
            </h1>
            <p class="mt-3 text-lg">
                Envie sua história para a curadoria da Yppy. A resposta chega
                por e-mail em até 30 dias.
            </p>
        </div>
    </div>

    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
        <div
            v-if="state === 'author'"
            class="rounded-3xl bg-site-card p-6 text-lg"
        >
            Sua conta já é de autor. Cadastre suas obras pelo
            <Link
                href="/admin"
                class="font-bold text-site-link underline underline-offset-4"
                >painel</Link
            >.
        </div>

        <div
            v-else-if="state === 'pending'"
            role="status"
            class="rounded-3xl bg-site-card p-6 text-lg"
        >
            Seu pedido
            <strong v-if="pendingTitle">"{{ pendingTitle }}"</strong> está em
            análise. A curadoria responde por e-mail em até 30 dias.
        </div>

        <template v-else>
            <!-- Critérios editoriais (resumo de /participe-da-yppy-e) -->
            <section
                aria-labelledby="criterios"
                class="mb-10 space-y-3 rounded-3xl border border-site-border p-6"
            >
                <h2 id="criterios" class="font-mono text-2xl text-site-link">
                    Antes de enviar
                </h2>
                <ul class="list-inside list-disc space-y-2">
                    <li>
                        Aceitamos só <strong>histórias completas</strong>: uma
                        história fechada ou uma série com todos os capítulos
                        prontos.
                    </li>
                    <li>
                        Envie a <strong>obra inteira</strong>: avaliamos tudo
                        antes de aprovar.
                    </li>
                    <li>
                        Buscamos boa arte, narrativa clara e histórias alinhadas
                        aos valores da Yppy: empatia, respeito, integridade,
                        reciprocidade e autenticidade.
                    </li>
                    <li>
                        Não publicamos obras que incitem ódio ou violência
                        contra qualquer grupo, façam apologia fanática a
                        ideologias ou religiões, ataquem pessoas reais, sejam
                        plágio ou usem trabalho de outras pessoas sem
                        autorização.
                    </li>
                    <li>A participação é gratuita.</li>
                </ul>
                <a
                    :href="criteriaUrl"
                    class="inline-block font-bold text-site-link underline underline-offset-4"
                    >Ler os critérios completos</a
                >
            </section>

            <Form
                action="/quero-ser-autor"
                method="post"
                class="space-y-12"
                #default="{ errors, processing, progress }"
            >
                <!-- 1. Sobre você -->
                <fieldset class="space-y-5">
                    <legend class="mb-2 font-mono text-2xl text-site-link">
                        1. Sobre você
                    </legend>

                    <div class="grid gap-2">
                        <label for="artistic_name" class="font-bold"
                            >Nome artístico *</label
                        >
                        <p class="text-sm text-site-muted">
                            Como você quer ser creditado nas obras.
                        </p>
                        <input
                            id="artistic_name"
                            name="artistic_name"
                            :value="account.name"
                            required
                            maxlength="120"
                            :class="input"
                        />
                        <InputError :message="errors.artistic_name" />
                    </div>

                    <div class="grid gap-2 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <label for="birth_date" class="font-bold"
                                >Data de nascimento *</label
                            >
                            <input
                                id="birth_date"
                                v-model="birthDate"
                                name="birth_date"
                                type="date"
                                :required="!account.birthDate"
                                :readonly="!!account.birthDate"
                                :class="input"
                            />
                            <InputError :message="errors.birth_date" />
                        </div>
                        <div class="grid gap-2">
                            <span class="font-bold">Idade</span>
                            <p
                                class="rounded-2xl bg-site-card px-4 py-2.5"
                                aria-live="polite"
                            >
                                {{ age !== null ? `${age} anos` : '—' }}
                            </p>
                        </div>
                    </div>
                    <p
                        v-if="age !== null && age < 18"
                        role="alert"
                        class="rounded-2xl border-2 border-yppy-amarelo bg-yppy-amarelo/20 p-4"
                    >
                        Para autores menores de idade aprovados, a curadoria
                        enviará um e-mail solicitando documento de autorização
                        dos pais. Caso o documento não seja enviado, a obra
                        aprovada só será liberada no portal quando o autor fizer
                        18 anos.
                    </p>

                    <div class="grid gap-2">
                        <label for="city" class="font-bold"
                            >Cidade e estado</label
                        >
                        <input
                            id="city"
                            name="city"
                            maxlength="120"
                            placeholder="ex.: Teresina, PI"
                            :class="input"
                        />
                    </div>

                    <div class="grid gap-2">
                        <label for="bio" class="font-bold"
                            >Conte um pouco sobre você e o seu trabalho *</label
                        >
                        <textarea
                            id="bio"
                            name="bio"
                            rows="4"
                            required
                            minlength="20"
                            maxlength="600"
                            :class="input"
                        />
                        <InputError :message="errors.bio" />
                    </div>

                    <fieldset class="grid gap-2">
                        <legend class="font-bold">
                            Links do seu trabalho (portfólio, Instagram, site) *
                        </legend>
                        <div
                            v-for="(link, i) in links"
                            :key="i"
                            class="flex items-center gap-2"
                        >
                            <label :for="`link-${i}`" class="sr-only"
                                >Link {{ i + 1 }}</label
                            >
                            <input
                                :id="`link-${i}`"
                                v-model="links[i]"
                                :name="`links[${i}]`"
                                type="url"
                                required
                                placeholder="https://"
                                :class="input"
                            />
                            <button
                                v-if="links.length > 1"
                                type="button"
                                class="rounded-full p-2 text-site-muted hover:text-site-link"
                                :aria-label="`Remover link ${i + 1}`"
                                @click="links.splice(i, 1)"
                            >
                                <Trash2 class="size-4" />
                            </button>
                        </div>
                        <InputError
                            :message="errors.links ?? errors['links.0']"
                        />
                        <button
                            v-if="links.length < 5"
                            type="button"
                            class="inline-flex w-fit items-center gap-1 text-sm text-site-link underline underline-offset-4"
                            @click="links.push('')"
                        >
                            <Plus class="size-4" /> Adicionar link
                        </button>
                    </fieldset>

                    <fieldset class="grid gap-2">
                        <legend class="font-bold">
                            Você já publicou quadrinhos antes? *
                        </legend>
                        <div class="flex gap-6">
                            <label class="flex items-center gap-2">
                                <input
                                    v-model="publishedBefore"
                                    type="radio"
                                    name="published_before"
                                    value="1"
                                />
                                Sim
                            </label>
                            <label class="flex items-center gap-2">
                                <input
                                    v-model="publishedBefore"
                                    type="radio"
                                    name="published_before"
                                    value="0"
                                />
                                Não
                            </label>
                        </div>
                        <template v-if="publishedBefore === '1'">
                            <label for="published_where" class="text-sm"
                                >Onde?</label
                            >
                            <input
                                id="published_where"
                                name="published_where"
                                maxlength="500"
                                :class="input"
                            />
                            <InputError :message="errors.published_where" />
                        </template>
                    </fieldset>
                </fieldset>

                <!-- 2. Sobre a obra -->
                <fieldset class="space-y-5">
                    <legend class="mb-2 font-mono text-2xl text-site-link">
                        2. Sobre a obra
                    </legend>

                    <div class="grid gap-2">
                        <label for="work_title" class="font-bold"
                            >Título da obra *</label
                        >
                        <input
                            id="work_title"
                            name="work_title"
                            required
                            maxlength="200"
                            :class="input"
                        />
                        <InputError :message="errors.work_title" />
                    </div>

                    <fieldset class="grid gap-2">
                        <legend class="font-bold">
                            Qual é a sua participação? *
                            <span class="font-normal text-site-muted"
                                >(pode marcar mais de uma)</span
                            >
                        </legend>
                        <div class="flex flex-wrap gap-x-6 gap-y-2">
                            <label
                                v-for="r in options.roles"
                                :key="r.value"
                                class="flex items-center gap-2"
                            >
                                <input
                                    type="checkbox"
                                    name="roles[]"
                                    :value="r.value"
                                />
                                {{ r.label }}
                            </label>
                        </div>
                        <InputError :message="errors.roles" />
                    </fieldset>

                    <fieldset class="grid gap-3">
                        <legend class="font-bold">
                            Tem outras pessoas na equipe?
                        </legend>
                        <p class="text-sm text-site-muted">
                            Se a pessoa tem conta na Yppy, informe o nick (ou o
                            e-mail da conta). Se não tem, escreva só o nome.
                        </p>
                        <div
                            v-for="(c, i) in coauthors"
                            :key="i"
                            class="grid gap-2 rounded-2xl border border-site-border p-3 sm:grid-cols-[1fr_1fr_auto_auto]"
                        >
                            <div>
                                <label :for="`co-account-${i}`" class="text-sm"
                                    >Nick ou e-mail da conta</label
                                >
                                <input
                                    :id="`co-account-${i}`"
                                    v-model="c.account"
                                    :name="`coauthors[${i}][account]`"
                                    placeholder="@nick"
                                    :class="input"
                                />
                            </div>
                            <div>
                                <label :for="`co-name-${i}`" class="text-sm"
                                    >Nome</label
                                >
                                <input
                                    :id="`co-name-${i}`"
                                    v-model="c.name"
                                    :name="`coauthors[${i}][name]`"
                                    maxlength="120"
                                    :class="input"
                                />
                            </div>
                            <div>
                                <label :for="`co-role-${i}`" class="text-sm"
                                    >Função</label
                                >
                                <select
                                    :id="`co-role-${i}`"
                                    v-model="c.role"
                                    :name="`coauthors[${i}][role]`"
                                    :class="input"
                                >
                                    <option
                                        v-for="r in options.roles"
                                        :key="r.value"
                                        :value="r.value"
                                    >
                                        {{ r.label }}
                                    </option>
                                </select>
                            </div>
                            <button
                                type="button"
                                class="self-end rounded-full p-3 text-site-muted hover:text-site-link"
                                :aria-label="`Remover pessoa ${i + 1}`"
                                @click="coauthors.splice(i, 1)"
                            >
                                <Trash2 class="size-4" />
                            </button>
                            <InputError
                                class="sm:col-span-4"
                                :message="errors[`coauthors.${i}.account`]"
                            />
                        </div>
                        <button
                            v-if="coauthors.length < 10"
                            type="button"
                            class="inline-flex w-fit items-center gap-1 text-sm text-site-link underline underline-offset-4"
                            @click="
                                coauthors.push({
                                    account: '',
                                    name: '',
                                    role: 'arte',
                                })
                            "
                        >
                            <Plus class="size-4" /> Adicionar pessoa
                        </button>
                    </fieldset>

                    <div class="grid gap-2 sm:max-w-xs">
                        <label for="style_id" class="font-bold">Estilo *</label>
                        <select
                            id="style_id"
                            name="style_id"
                            required
                            :class="input"
                        >
                            <option value="">Escolha...</option>
                            <option
                                v-for="st in options.styles"
                                :key="st.id"
                                :value="st.id"
                            >
                                {{ st.name }}
                            </option>
                        </select>
                        <InputError :message="errors.style_id" />
                    </div>

                    <fieldset class="grid gap-2">
                        <legend class="font-bold">
                            Gêneros
                            <span class="font-normal text-site-muted"
                                >(pode marcar mais de um)</span
                            >
                        </legend>
                        <div
                            class="grid grid-cols-2 gap-x-6 gap-y-2 sm:grid-cols-3"
                        >
                            <label
                                v-for="g in options.genres"
                                :key="g.id"
                                class="flex items-center gap-2"
                            >
                                <input
                                    type="checkbox"
                                    name="genres[]"
                                    :value="g.id"
                                />
                                {{ g.name }}
                            </label>
                        </div>
                    </fieldset>

                    <div class="grid gap-2">
                        <label for="synopsis" class="font-bold"
                            >Sinopse *</label
                        >
                        <textarea
                            id="synopsis"
                            name="synopsis"
                            rows="5"
                            required
                            minlength="20"
                            maxlength="1000"
                            :class="input"
                        />
                        <InputError :message="errors.synopsis" />
                    </div>

                    <div class="grid gap-2 sm:max-w-xs">
                        <label for="audience" class="font-bold"
                            >Para qual público você pensou a obra? *</label
                        >
                        <select
                            id="audience"
                            name="audience"
                            required
                            :class="input"
                        >
                            <option value="">Escolha...</option>
                            <option
                                v-for="a in options.audiences"
                                :key="a.value"
                                :value="a.value"
                            >
                                {{ a.label }}
                            </option>
                        </select>
                        <p class="text-sm text-site-muted">
                            A classificação oficial é definida pela curadoria.
                        </p>
                        <InputError :message="errors.audience" />
                    </div>

                    <div class="grid gap-2">
                        <label for="sensitive_content" class="font-bold"
                            >A obra tem violência, conteúdo sexual, linguagem
                            forte ou outros temas sensíveis? Quais?</label
                        >
                        <textarea
                            id="sensitive_content"
                            name="sensitive_content"
                            rows="2"
                            maxlength="1000"
                            :class="input"
                        />
                    </div>

                    <div class="grid gap-3 rounded-2xl bg-site-card p-4">
                        <label class="flex items-start gap-2">
                            <input
                                v-model="incomplete"
                                type="checkbox"
                                name="incomplete_story"
                                value="1"
                                class="mt-1"
                            />
                            <span>
                                Minha história
                                <strong>ainda não está completa</strong>
                                e quero pedir permissão para publicar em
                                andamento.
                                <span class="block text-sm text-site-muted">
                                    Só aceitamos histórias completas. Exceções
                                    são analisadas pela equipe, com comprovação
                                    de que você publica com frequência
                                    constante.
                                </span>
                            </span>
                        </label>
                        <template v-if="incomplete">
                            <label
                                for="consistency_url"
                                class="text-sm font-bold"
                                >Link que mostra a frequência das suas
                                publicações *</label
                            >
                            <input
                                id="consistency_url"
                                name="consistency_url"
                                type="url"
                                required
                                placeholder="https://"
                                :class="input"
                            />
                            <InputError :message="errors.consistency_url" />
                        </template>
                    </div>

                    <fieldset class="grid gap-3">
                        <legend class="font-bold">A obra inteira *</legend>
                        <p class="text-sm text-site-muted">
                            Obrigatório: avaliamos a obra completa para garantir
                            que nada fere os nossos termos de uso. Envie um
                            arquivo (PDF, ZIP ou CBZ, até
                            {{ options.maxFileMb }} MB) ou um link (Google
                            Drive, Dropbox...).
                        </p>
                        <div class="grid gap-2">
                            <label for="work_file" class="text-sm"
                                >Arquivo</label
                            >
                            <input
                                id="work_file"
                                name="work_file"
                                type="file"
                                accept=".pdf,.zip,.cbz"
                                class="text-sm"
                            />
                            <progress
                                v-if="progress"
                                :value="progress.percentage"
                                max="100"
                                class="w-full"
                            >
                                {{ progress.percentage }}%
                            </progress>
                        </div>
                        <div class="grid gap-2">
                            <label for="work_url" class="text-sm"
                                >ou link</label
                            >
                            <input
                                id="work_url"
                                name="work_url"
                                type="url"
                                placeholder="https://"
                                :class="input"
                            />
                        </div>
                        <InputError
                            :message="errors.work_file ?? errors.work_url"
                        />
                    </fieldset>
                </fieldset>

                <!-- 3. Publicação e direitos (texto da CEO) -->
                <fieldset class="space-y-5">
                    <legend class="mb-2 font-mono text-2xl text-site-link">
                        3. Publicação e direitos
                    </legend>

                    <fieldset class="grid gap-2">
                        <legend class="font-bold">
                            A obra já foi publicada em outro lugar? *
                        </legend>
                        <div class="flex gap-6">
                            <label class="flex items-center gap-2">
                                <input
                                    v-model="elsewhere"
                                    type="radio"
                                    name="elsewhere"
                                    value="1"
                                />
                                Sim
                            </label>
                            <label class="flex items-center gap-2">
                                <input
                                    v-model="elsewhere"
                                    type="radio"
                                    name="elsewhere"
                                    value="0"
                                />
                                Não
                            </label>
                        </div>
                        <template v-if="elsewhere === '1'">
                            <label for="elsewhere_where" class="text-sm"
                                >Onde?</label
                            >
                            <input
                                id="elsewhere_where"
                                name="elsewhere_where"
                                maxlength="500"
                                :class="input"
                            />
                            <InputError :message="errors.elsewhere_where" />
                        </template>
                    </fieldset>

                    <div
                        class="space-y-3 rounded-2xl border border-site-border p-5 text-sm leading-relaxed"
                    >
                        <p>
                            Ao enviar este formulário, você permite que a Yppy
                            divulgue a sua obra, personagens, ilustrações e
                            textos nos diferentes canais a ela disponíveis,
                            incluindo redes sociais, sites, e qualquer outro
                            meio.
                        </p>
                        <p>
                            A Yppy não imprimirá ou venderá as obras enviadas
                            por este formulário, exceto que haja autorização de
                            todos os autores.
                        </p>
                        <p>
                            A permissão dada aqui para publicar a sua HQ é
                            apenas uma licença, e não lhe exime dos direitos
                            autorais. A sua obra sempre será sua,
                            independentemente de onde foi publicada. LEI Nº
                            9.610 Capítulo II Art. 27. "Os direitos morais do
                            autor são inalienáveis e irrenunciáveis". Leia mais
                            sobre os seus direitos de autor:
                            <a
                                href="http://www.planalto.gov.br/ccivil_03/leis/l9610.htm"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="text-site-link underline underline-offset-4"
                                >Lei 9.610/98</a
                            >.
                        </p>
                        <p>
                            Este formulário não consiste na criação de nenhum
                            vínculo empregatício entre a Yppy e os autores. Ao
                            enviar este formulário você se declara ciente de que
                            a Yppy não tem nenhuma obrigação de remunerar os
                            autores pelos anúncios veiculados no site ou
                            qualquer outra renda que possa derivar das
                            visualizações da obra.
                        </p>
                    </div>

                    <div class="grid gap-3">
                        <label class="flex items-start gap-2">
                            <input
                                type="checkbox"
                                name="consent_promote"
                                value="1"
                                required
                                class="mt-1"
                            />
                            <span
                                >Autorizo a Yppy a divulgar minha HQ e nome nas
                                redes sociais para objetivos de divulgação.
                                *</span
                            >
                        </label>
                        <InputError :message="errors.consent_promote" />
                        <label class="flex items-start gap-2">
                            <input
                                type="checkbox"
                                name="consent_publish"
                                value="1"
                                required
                                class="mt-1"
                            />
                            <span
                                >Autorizo a Yppy publicar minha história em
                                todas as suas mídias, incluindo redes sociais,
                                sites, etc. *</span
                            >
                        </label>
                        <InputError :message="errors.consent_publish" />
                        <label class="flex items-start gap-2">
                            <input
                                type="checkbox"
                                name="consent_authorship"
                                value="1"
                                required
                                class="mt-1"
                            />
                            <span
                                >Confirmo que a obra é de minha autoria e/ou que
                                tenho autorização de todos os coautores, e não
                                tenho nenhum contrato de exclusividade com
                                terceiros envolvendo esta obra. *</span
                            >
                        </label>
                        <InputError :message="errors.consent_authorship" />
                        <label class="flex items-start gap-2">
                            <input
                                type="checkbox"
                                name="consent_terms"
                                value="1"
                                required
                                class="mt-1"
                            />
                            <span
                                >Li e aceito os
                                <a
                                    :href="termsUrl"
                                    target="_blank"
                                    class="text-site-link underline underline-offset-4"
                                    >Termos de Uso</a
                                >
                                e a
                                <a
                                    :href="privacyUrl"
                                    target="_blank"
                                    class="text-site-link underline underline-offset-4"
                                    >Política de Privacidade</a
                                >. *</span
                            >
                        </label>
                        <InputError :message="errors.consent_terms" />
                    </div>
                </fieldset>

                <div class="flex flex-wrap items-center gap-4">
                    <button
                        type="submit"
                        :disabled="processing"
                        class="rounded-full bg-yppy-roxo px-8 py-3 text-lg font-bold text-white hover:bg-site-fg hover:text-site-bg disabled:opacity-60"
                    >
                        {{
                            processing
                                ? 'Enviando...'
                                : 'Enviar para a curadoria'
                        }}
                    </button>
                    <p class="text-sm text-site-muted">
                        * obrigatório · resposta por e-mail em até 30 dias
                    </p>
                </div>
            </Form>
        </template>
    </div>
</template>
