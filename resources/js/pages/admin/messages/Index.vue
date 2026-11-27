<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import DashboardController from '@/actions/App/Http/Controllers/Admin/DashboardController';
import MessageController from '@/actions/App/Http/Controllers/Admin/MessageController';
import Pagination from '@/components/admin/Pagination.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Painel', href: DashboardController() },
            { title: 'Mensagens', href: MessageController.index() },
        ],
    },
});

defineProps<{
    messages: {
        data: {
            id: number;
            name: string;
            email: string;
            message: string;
            read: boolean;
            createdAt: string | null;
        }[];
        links: { url: string | null; label: string; active: boolean }[];
        total: number;
    };
}>();

const toggle = (id: number) =>
    router.put(
        MessageController.toggleRead.url(id),
        {},
        { preserveScroll: true },
    );
const remove = (id: number) => {
    if (confirm('Apagar esta mensagem?')) {
        router.delete(MessageController.destroy.url(id), {
            preserveScroll: true,
        });
    }
};
const when = (iso: string | null) =>
    iso
        ? new Intl.DateTimeFormat('pt-BR', {
              dateStyle: 'short',
              timeStyle: 'short',
          }).format(new Date(iso))
        : '';
</script>

<template>
    <Head title="Mensagens" />

    <div class="max-w-4xl space-y-6 p-4 md:p-6">
        <Heading
            title="Mensagens do contato"
            description="Mensagens enviadas pelo formulário de contato do site. As não lidas aparecem primeiro."
        />

        <p
            v-if="!messages.data.length"
            class="rounded-2xl border p-8 text-center text-muted-foreground"
        >
            Nenhuma mensagem.
        </p>

        <ul class="space-y-3">
            <li
                v-for="m in messages.data"
                :key="m.id"
                class="space-y-2 rounded-2xl border p-4"
                :class="m.read ? 'opacity-70' : 'border-primary/50'"
            >
                <div class="flex flex-wrap items-center gap-2 text-sm">
                    <span
                        v-if="!m.read"
                        class="rounded-full bg-yppy-roxo px-2 py-0.5 text-xs font-bold text-white"
                        >Nova</span
                    >
                    <strong>{{ m.name }}</strong>
                    <a
                        :href="`mailto:${m.email}`"
                        class="underline underline-offset-4"
                        >{{ m.email }}</a
                    >
                    <span class="text-muted-foreground"
                        >· {{ when(m.createdAt) }}</span
                    >
                </div>
                <p class="whitespace-pre-line">{{ m.message }}</p>
                <div class="flex gap-2">
                    <Button size="sm" variant="outline" as-child>
                        <a
                            :href="`mailto:${m.email}?subject=${encodeURIComponent('Re: contato pelo site da Yppy')}`"
                            >Responder por e-mail</a
                        >
                    </Button>
                    <Button size="sm" variant="outline" @click="toggle(m.id)">
                        {{
                            m.read ? 'Marcar como não lida' : 'Marcar como lida'
                        }}
                    </Button>
                    <Button size="sm" variant="ghost" @click="remove(m.id)"
                        >Apagar</Button
                    >
                </div>
            </li>
        </ul>

        <Pagination :links="messages.links" />
    </div>
</template>
