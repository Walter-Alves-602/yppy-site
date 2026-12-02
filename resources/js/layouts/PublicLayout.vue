<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Lock, Menu, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import florColorida from '../../images/brand/flor-colorida.svg';
import logoBranco from '../../images/brand/logo-branco.svg';
import logoPrincipal from '../../images/brand/logo-principal.svg';
import DeveloperCredit from '@/components/public/DeveloperCredit.vue';
import ThemeToggle from '@/components/public/ThemeToggle.vue';
import { Toaster } from '@/components/ui/sonner';
import { show as walletShow } from '@/routes/wallet';
import { dashboard, home, login } from '@/routes';

/*
 * Layout do site público, conforme a aplicação "Site" do Manual de Marca (pág. 42):
 * cabeçalho branco com o logo à esquerda e o menu
 * "Ler online · Sobre nós · Contato · [Colabore]".
 */
const page = usePage();
const user = computed(() => page.props.auth?.user);
const pollenEnabled = computed(() => Boolean(page.props.pollenEnabled));
const pollen = computed(() =>
    Number(
        (user.value as { pollen_balance?: number } | null)?.pollen_balance ?? 0,
    ),
);
const menuOpen = ref(false);
// Modo Infantil: cabeçalho próprio, sem menu, conta nem links externos.
const kidsMode = computed(() => Boolean(page.props.kidsMode));

const nav = [
    { label: 'Ler online', href: '/leronline' },
    { label: 'Infantil', href: '/infantil' },
    { label: 'Autores', href: '/autores' },
    { label: 'Sobre nós', href: '/sobre' },
    { label: 'Contato', href: '/contato' },
];

// Só no rodapé: páginas da revista Yppy-ê.
const footerExtra = [
    { label: 'Participe da Yppy-ê', href: '/participe-da-yppy-e' },
    { label: 'Concurso de HQs', href: '/concurso-de-hqs-da-yppy-2' },
];

// Ignora a query string: /leronline?genero=romance continua sendo "Ler online".
const isCurrent = (href: string) => {
    const path = page.url.split('?')[0];

    return path === href || path.startsWith(`${href}/`);
};
</script>

<template>
    <div class="flex min-h-screen flex-col bg-site-bg text-site-fg">
        <a
            href="#conteudo"
            class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-50 focus:rounded-full focus:bg-yppy-roxo focus:px-4 focus:py-2 focus:text-white"
        >
            Pular para o conteúdo
        </a>

        <!-- Modo Infantil ligado: faixa amarela bem visível para os pais reconhecerem -->
        <header v-if="kidsMode" class="bg-yppy-amarelo text-black">
            <div
                class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-4 py-3 sm:px-6"
            >
                <Link
                    href="/infantil"
                    class="flex items-center gap-3"
                    aria-label="Área infantil - início"
                >
                    <img
                        :src="logoPrincipal"
                        alt="Yppy Productions"
                        class="h-12 w-auto sm:h-14"
                        width="130"
                        height="67"
                    />
                    <span
                        class="rounded-full bg-black px-4 py-1.5 font-display text-lg text-yppy-amarelo"
                        >Modo Infantil</span
                    >
                </Link>
                <Link
                    href="/infantil/sair"
                    class="inline-flex items-center gap-2 rounded-full border-2 border-black px-4 py-1.5 text-sm font-bold hover:bg-black hover:text-yppy-amarelo"
                >
                    <Lock class="size-4" aria-hidden="true" /> Sair (só
                    responsável)
                </Link>
            </div>
        </header>

        <header v-else class="border-b border-site-border bg-site-bg">
            <div
                class="mx-auto flex max-w-6xl items-center justify-between gap-6 px-4 py-3 sm:px-6"
            >
                <Link
                    :href="home()"
                    class="shrink-0"
                    aria-label="Yppy Productions - início"
                >
                    <img
                        :src="logoPrincipal"
                        alt="Yppy Productions"
                        class="h-14 w-auto sm:h-16 dark:hidden"
                        width="130"
                        height="67"
                    />
                    <img
                        :src="logoBranco"
                        alt="Yppy Productions"
                        class="hidden h-14 w-auto sm:h-16 dark:block"
                        width="130"
                        height="67"
                    />
                </Link>

                <nav
                    class="hidden items-center gap-7 md:flex"
                    aria-label="Menu principal"
                >
                    <Link
                        v-for="item in nav"
                        :key="item.href"
                        :href="item.href"
                        class="text-[15px] transition-colors hover:text-site-link"
                        :class="
                            isCurrent(item.href)
                                ? 'font-bold text-site-link'
                                : ''
                        "
                        :aria-current="
                            isCurrent(item.href) ? 'page' : undefined
                        "
                    >
                        {{ item.label }}
                    </Link>
                    <Link
                        href="/colabore-com-a-yppy"
                        class="rounded-full bg-yppy-rosa px-4 py-1.5 text-[15px] text-black transition-colors hover:bg-yppy-roxo hover:text-white"
                    >
                        Colabore
                    </Link>
                    <Link
                        v-if="user && pollenEnabled"
                        :href="walletShow()"
                        class="rounded-full border border-yppy-amarelo px-3 py-1 text-[15px] transition-colors hover:bg-yppy-amarelo hover:text-black"
                        :title="`Você tem ${pollen} Pólen`"
                    >
                        <img
                            :src="florColorida"
                            alt=""
                            class="inline size-4 align-[-3px]"
                        />
                        {{ pollen }}
                        <span class="sr-only">Pólen na sua carteira</span>
                    </Link>
                    <Link
                        :href="user ? dashboard() : login()"
                        class="text-[15px] text-site-muted transition-colors hover:text-site-link"
                    >
                        {{ user ? 'Minha conta' : 'Entrar' }}
                    </Link>
                    <ThemeToggle />
                </nav>

                <div class="flex items-center gap-1 md:hidden">
                    <ThemeToggle />
                    <button
                        type="button"
                        class="rounded-full p-2"
                        :aria-expanded="menuOpen"
                        aria-controls="menu-mobile"
                        :aria-label="menuOpen ? 'Fechar menu' : 'Abrir menu'"
                        @click="menuOpen = !menuOpen"
                    >
                        <X v-if="menuOpen" class="size-6" />
                        <Menu v-else class="size-6" />
                    </button>
                </div>
            </div>

            <nav
                v-show="menuOpen"
                id="menu-mobile"
                class="border-t border-site-border px-4 pb-4 md:hidden"
                aria-label="Menu principal"
            >
                <Link
                    v-for="item in nav"
                    :key="item.href"
                    :href="item.href"
                    class="block py-3 text-lg"
                    :class="
                        isCurrent(item.href) ? 'font-bold text-site-link' : ''
                    "
                >
                    {{ item.label }}
                </Link>
                <Link
                    href="/colabore-com-a-yppy"
                    class="mt-2 inline-block rounded-full bg-yppy-rosa px-5 py-2 text-lg text-black"
                >
                    Colabore
                </Link>
                <Link
                    v-if="user && pollenEnabled"
                    :href="walletShow()"
                    class="block py-3 text-lg"
                >
                    <img
                        :src="florColorida"
                        alt=""
                        class="inline size-5 align-[-4px]"
                    />
                    {{ pollen }} Pólen
                </Link>
                <Link
                    :href="user ? dashboard() : login()"
                    class="block py-3 text-lg text-site-muted"
                >
                    {{ user ? 'Minha conta' : 'Entrar' }}
                </Link>
            </nav>
        </header>

        <Toaster position="top-center" rich-colors />

        <main id="conteudo" class="flex-1">
            <slot />
        </main>

        <footer v-if="kidsMode" class="mt-16 bg-yppy-amarelo text-black">
            <p class="px-4 py-6 text-center font-mono text-sm">
                © {{ new Date().getFullYear() }} Yppy Productions · Modo
                Infantil
            </p>
        </footer>

        <footer v-else class="mt-16 bg-site-footer">
            <div
                class="mx-auto flex max-w-6xl flex-col items-center gap-4 px-4 py-10 text-center sm:flex-row sm:justify-between sm:text-left"
            >
                <div class="flex items-center gap-3">
                    <img :src="florColorida" alt="" class="size-10" />
                    <p class="font-mono text-sm">
                        © {{ new Date().getFullYear() }} Yppy Productions
                    </p>
                </div>
                <nav
                    class="flex flex-wrap justify-center gap-x-5 gap-y-2 text-sm sm:justify-end"
                    aria-label="Rodapé"
                >
                    <Link
                        v-for="item in nav"
                        :key="item.href"
                        :href="item.href"
                        class="hover:text-site-link"
                    >
                        {{ item.label }}
                    </Link>
                    <Link
                        href="/colabore-com-a-yppy"
                        class="hover:text-site-link"
                        >Colabore</Link
                    >
                    <!-- Revista Yppy-ê (no site antigo ficavam no menu do topo) -->
                    <Link
                        v-for="item in footerExtra"
                        :key="item.href"
                        :href="item.href"
                        class="hover:text-site-link"
                    >
                        {{ item.label }}
                    </Link>
                </nav>
            </div>
            <div class="border-t border-site-border/60 px-4 py-4">
                <DeveloperCredit />
            </div>
        </footer>
    </div>
</template>
