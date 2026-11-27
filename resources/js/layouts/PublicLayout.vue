<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Menu, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import florColorida from '../../images/brand/flor-colorida.svg';
import logoPrincipal from '../../images/brand/logo-principal.svg';
import { dashboard, home, login } from '@/routes';

/*
 * Layout do site público, conforme a aplicação "Site" do Manual de Marca (pág. 42):
 * cabeçalho branco com o logo à esquerda e o menu
 * "Ler online · Sobre nós · Contato · [Colabore]".
 */
const page = usePage();
const user = computed(() => page.props.auth?.user);
const menuOpen = ref(false);

const nav = [
    { label: 'Ler online', href: '/leronline' },
    { label: 'Sobre nós', href: '/sobre' },
    { label: 'Contato', href: '/contato' },
];

// Ignora a query string: /leronline?genero=romance continua sendo "Ler online".
const isCurrent = (href: string) => {
    const path = page.url.split('?')[0];

    return path === href || path.startsWith(`${href}/`);
};
</script>

<template>
    <div class="flex min-h-screen flex-col bg-white text-black">
        <a
            href="#conteudo"
            class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-50 focus:rounded-full focus:bg-yppy-roxo focus:px-4 focus:py-2 focus:text-white"
        >
            Pular para o conteúdo
        </a>

        <header class="border-b border-black/5 bg-white">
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
                        class="h-14 w-auto sm:h-16"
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
                        class="text-[15px] transition-colors hover:text-yppy-roxo"
                        :class="
                            isCurrent(item.href)
                                ? 'font-bold text-yppy-roxo'
                                : ''
                        "
                        :aria-current="
                            isCurrent(item.href) ? 'page' : undefined
                        "
                    >
                        {{ item.label }}
                    </Link>
                    <Link
                        href="/colabore"
                        class="rounded-full bg-yppy-rosa px-4 py-1.5 text-[15px] transition-colors hover:bg-yppy-roxo hover:text-white"
                    >
                        Colabore
                    </Link>
                    <Link
                        :href="user ? dashboard() : login()"
                        class="text-[15px] text-black/70 transition-colors hover:text-yppy-roxo"
                    >
                        {{ user ? 'Minha conta' : 'Entrar' }}
                    </Link>
                </nav>

                <button
                    type="button"
                    class="rounded-full p-2 md:hidden"
                    :aria-expanded="menuOpen"
                    aria-controls="menu-mobile"
                    :aria-label="menuOpen ? 'Fechar menu' : 'Abrir menu'"
                    @click="menuOpen = !menuOpen"
                >
                    <X v-if="menuOpen" class="size-6" />
                    <Menu v-else class="size-6" />
                </button>
            </div>

            <nav
                v-show="menuOpen"
                id="menu-mobile"
                class="border-t border-black/5 px-4 pb-4 md:hidden"
                aria-label="Menu principal"
            >
                <Link
                    v-for="item in nav"
                    :key="item.href"
                    :href="item.href"
                    class="block py-3 text-lg"
                    :class="
                        isCurrent(item.href) ? 'font-bold text-yppy-roxo' : ''
                    "
                >
                    {{ item.label }}
                </Link>
                <Link
                    href="/colabore"
                    class="mt-2 inline-block rounded-full bg-yppy-rosa px-5 py-2 text-lg"
                >
                    Colabore
                </Link>
                <Link
                    :href="user ? dashboard() : login()"
                    class="block py-3 text-lg text-black/70"
                >
                    {{ user ? 'Minha conta' : 'Entrar' }}
                </Link>
            </nav>
        </header>

        <main id="conteudo" class="flex-1">
            <slot />
        </main>

        <footer class="mt-16 bg-yppy-rosa-65">
            <div
                class="mx-auto flex max-w-6xl flex-col items-center gap-4 px-4 py-10 text-center sm:flex-row sm:justify-between sm:text-left"
            >
                <div class="flex items-center gap-3">
                    <img :src="florColorida" alt="" class="size-10" />
                    <p class="font-mono text-sm">
                        © {{ new Date().getFullYear() }} Yppy Productions
                    </p>
                </div>
                <nav class="flex gap-5 text-sm" aria-label="Rodapé">
                    <Link
                        v-for="item in nav"
                        :key="item.href"
                        :href="item.href"
                        class="hover:text-yppy-roxo"
                    >
                        {{ item.label }}
                    </Link>
                    <Link href="/colabore" class="hover:text-yppy-roxo"
                        >Colabore</Link
                    >
                </nav>
            </div>
        </footer>
    </div>
</template>
