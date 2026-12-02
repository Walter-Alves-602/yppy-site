<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import BrandY from '@/components/public/BrandY.vue';

defineProps<{
    page: { slug: string; title: string; body: string };
}>();
</script>

<template>
    <Head :title="page.title" />

    <div class="relative overflow-hidden bg-site-band">
        <BrandY
            class="absolute -top-4 right-[10%] hidden h-36 rotate-12 text-site-band-strong md:block"
        />
        <div class="relative mx-auto max-w-3xl px-4 py-12 sm:px-6">
            <h1 class="font-display text-4xl text-site-heading sm:text-5xl">
                {{ page.title }}
            </h1>
        </div>
    </div>

    <!-- body já vem sanitizado pelo servidor (App\Support\HtmlSanitizer) -->
    <article
        class="prose-yppy mx-auto max-w-3xl px-4 py-12 sm:px-6"
        v-html="page.body"
    />

    <!-- Sobre: caminho para as páginas da revista (no site antigo ficavam no menu) -->
    <section
        v-if="page.slug === 'sobre'"
        class="mx-auto max-w-3xl px-4 pb-12 sm:px-6"
        aria-labelledby="faca-parte"
    >
        <div class="rounded-3xl bg-site-card p-6 sm:p-8">
            <h2 id="faca-parte" class="font-display text-3xl text-site-heading">
                Faça parte da Yppy-ê
            </h2>
            <p class="mt-2 text-lg">
                Quer publicar na nossa revista ou participar do concurso de HQs?
                Veja como.
            </p>
            <div class="mt-5 flex flex-wrap gap-3">
                <Link
                    href="/participe-da-yppy-e"
                    class="rounded-full bg-yppy-roxo px-6 py-3 font-bold text-white hover:bg-site-fg hover:text-site-bg"
                >
                    Participe da Yppy-ê
                </Link>
                <Link
                    href="/concurso-de-hqs-da-yppy-2"
                    class="rounded-full border-2 border-site-link px-6 py-3 font-bold text-site-link hover:bg-site-link hover:text-site-bg"
                >
                    Concurso Melhor HQ da Yppy-ê
                </Link>
            </div>
        </div>
    </section>
</template>

<style scoped>
@reference '../../../../css/app.css';

.prose-yppy {
    @apply text-lg leading-relaxed;
}
.prose-yppy :deep(h2) {
    @apply mt-10 mb-4 font-display text-3xl text-site-heading;
}
.prose-yppy :deep(h3) {
    @apply mt-10 mb-3 font-mono text-2xl text-site-heading;
}
.prose-yppy :deep(h4) {
    @apply mt-6 mb-2 text-xl font-bold;
}
.prose-yppy :deep(h2 strong),
.prose-yppy :deep(h3 strong) {
    @apply font-normal;
}
.prose-yppy :deep(p) {
    @apply mb-4;
}
.prose-yppy :deep(ul),
.prose-yppy :deep(ol) {
    @apply mb-5 space-y-1.5 pl-6;
}
.prose-yppy :deep(ul) {
    @apply list-disc marker:text-yppy-magenta;
}
.prose-yppy :deep(ol) {
    @apply list-decimal;
}
.prose-yppy :deep(blockquote) {
    @apply my-6 rounded-2xl bg-site-card px-6 py-4;
}
.prose-yppy :deep(hr) {
    @apply my-10 border-site-border;
}
.prose-yppy :deep(a) {
    @apply break-words text-site-link underline underline-offset-4 hover:text-site-fg;
}
/* Links para formulários (envio de HQ, colaboração) viram botões. */
.prose-yppy :deep(a[href*='forms.gle']) {
    @apply my-2 mr-2 inline-block rounded-full bg-yppy-roxo px-6 py-3 font-bold text-white no-underline hover:bg-site-fg hover:text-site-bg;
}
.prose-yppy > :deep(:first-child) {
    @apply mt-0;
}
</style>
