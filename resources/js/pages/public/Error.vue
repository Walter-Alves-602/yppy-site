<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import BrandY from '@/components/public/BrandY.vue';

type Art = {
    image: string;
    crop: { x: number; y: number; w: number; h: number };
    ratio: number;
    title: string;
    text: string;
    alt: string;
    workTitle: string;
    workUrl: string;
};

const props = defineProps<{ status: number; art?: Art | null }>();

const kidsMode = computed(() => Boolean(usePage().props.kidsMode));

const content = computed(() => {
    // 404 com quadro de uma obra licenciada: o texto acompanha a ilustração.
    if (props.status === 404 && props.art) {
        return { title: props.art.title, text: props.art.text };
    }

    return (
        {
            403: {
                title: 'Acesso negado',
                text: 'Você não tem permissão para ver esta página.',
            },
            404: {
                title: 'Página não encontrada',
                text: 'Esta página não existe ou mudou de endereço. Que tal procurar uma história no catálogo?',
            },
            419: {
                title: 'Página expirada',
                text: 'Sua sessão expirou. Volte, recarregue a página e tente de novo.',
            },
            429: {
                title: 'Muitas tentativas',
                text: 'Espere um pouquinho antes de tentar de novo.',
            },
            503: {
                title: 'Voltamos já',
                text: 'O site está em manutenção. Tente de novo em alguns minutos.',
            },
        }[props.status] ?? {
            title: 'Algo deu errado',
            text: 'Tivemos um problema do nosso lado. Tente de novo em instantes.',
        }
    );
});

// Recorte do quadro: a página inteira é ampliada e deslocada dentro da moldura.
const artImage = computed(() => {
    if (!props.art) {
        return null;
    }
    const { x, y, w, h } = props.art.crop;

    return {
        width: `${100 / w}%`,
        left: `${(-x / w) * 100}%`,
        top: `${(-y / h) * 100}%`,
    };
});
</script>

<template>
    <Head :title="content.title" />

    <section class="relative overflow-hidden bg-site-band">
        <BrandY
            class="absolute -top-6 right-[8%] hidden h-48 rotate-12 text-site-band-strong md:block"
        />
        <BrandY
            class="absolute right-[26%] -bottom-10 hidden h-32 -rotate-12 text-site-band-strong lg:block"
        />

        <div
            class="relative mx-auto grid max-w-6xl items-center gap-10 px-4 py-16 sm:px-6 md:py-24"
            :class="art ? 'md:grid-cols-[1fr_minmax(0,440px)]' : ''"
        >
            <div>
                <p class="font-mono text-lg text-site-muted">
                    Erro {{ status }}
                </p>
                <h1
                    class="mt-2 font-display text-5xl leading-[1.05] text-site-link sm:text-6xl"
                >
                    {{ content.title }}
                </h1>
                <p class="mt-4 max-w-xl text-xl">{{ content.text }}</p>

                <div class="mt-8 flex flex-wrap gap-3">
                    <Link
                        :href="kidsMode ? '/infantil' : '/leronline'"
                        class="rounded-full bg-yppy-roxo px-6 py-3 font-bold text-white hover:bg-site-fg hover:text-site-bg"
                    >
                        {{
                            kidsMode
                                ? 'Voltar às histórias'
                                : 'Ir para o catálogo'
                        }}
                    </Link>
                    <Link
                        v-if="!kidsMode"
                        href="/"
                        class="rounded-full border-2 border-site-link bg-site-bg px-6 py-3 font-bold text-site-link hover:bg-yppy-roxo hover:text-white"
                    >
                        Página inicial
                    </Link>
                </div>
            </div>

            <figure v-if="art && artImage" class="m-0 justify-self-center">
                <div
                    class="relative w-full overflow-hidden rounded-3xl border-4 border-site-fg bg-white shadow-[8px_8px_0_0_var(--color-yppy-roxo)]"
                    :style="{
                        aspectRatio: String(art.ratio),
                        maxWidth: `${Math.round(art.ratio * 440)}px`,
                    }"
                >
                    <img
                        :src="art.image"
                        :alt="art.alt"
                        class="absolute h-auto max-w-none"
                        :style="artImage"
                        decoding="async"
                    />
                </div>
                <figcaption class="mt-3 text-sm text-site-muted">
                    Quadro de
                    <Link
                        v-if="!kidsMode"
                        :href="art.workUrl"
                        class="font-bold text-site-link underline underline-offset-4"
                        >{{ art.workTitle }}</Link
                    >
                    <strong v-else>{{ art.workTitle }}</strong>
                </figcaption>
            </figure>
        </div>
    </section>
</template>
