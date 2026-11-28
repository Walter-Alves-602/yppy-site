<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import BrandY from '@/components/public/BrandY.vue';

const props = defineProps<{ status: number }>();

const content = computed(
    () =>
        ({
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
        })[props.status] ?? {
            title: 'Algo deu errado',
            text: 'Tivemos um problema do nosso lado. Tente de novo em instantes.',
        },
);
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

        <div class="relative mx-auto max-w-6xl px-4 py-20 sm:px-6 md:py-28">
            <p class="font-mono text-lg text-site-muted">Erro {{ status }}</p>
            <h1
                class="mt-2 font-display text-5xl leading-[1.05] text-site-link sm:text-6xl"
            >
                {{ content.title }}
            </h1>
            <p class="mt-4 max-w-xl text-xl">{{ content.text }}</p>

            <div class="mt-8 flex flex-wrap gap-3">
                <Link
                    href="/leronline"
                    class="rounded-full bg-yppy-roxo px-6 py-3 font-bold text-white hover:bg-site-fg hover:text-site-bg"
                >
                    Ir para o catálogo
                </Link>
                <Link
                    href="/"
                    class="rounded-full border-2 border-site-link bg-site-bg px-6 py-3 font-bold text-site-link hover:bg-yppy-roxo hover:text-white"
                >
                    Página inicial
                </Link>
            </div>
        </div>
    </section>
</template>
