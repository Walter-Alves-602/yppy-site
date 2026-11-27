<script setup lang="ts">
import { Form, Head, router } from '@inertiajs/vue3';
import { Trash2 } from '@lucide/vue';
import DashboardController from '@/actions/App/Http/Controllers/Admin/DashboardController';
import TaxonomyController from '@/actions/App/Http/Controllers/Admin/TaxonomyController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Painel', href: DashboardController() },
            { title: 'Gêneros e tags', href: TaxonomyController.index() },
        ],
    },
});

type Item = { id: number; name: string; slug: string; works: number };
defineProps<{ genres: Item[]; tags: Item[] }>();

const groups = [
    {
        key: 'genres',
        type: 'generos',
        title: 'Gêneros',
        hint: 'Aparecem nas obras e no filtro do catálogo.',
    },
    {
        key: 'tags',
        type: 'tags',
        title: 'Tags',
        hint: 'Marcações extras, como avisos de conteúdo (ex.: Gore).',
    },
] as const;

const remove = (type: string, item: Item) => {
    const extra = item.works
        ? ` Ele será retirado de ${item.works} obra(s).`
        : '';
    if (confirm(`Apagar "${item.name}"?${extra}`)) {
        router.delete(TaxonomyController.destroy.url({ type, id: item.id }), {
            preserveScroll: true,
        });
    }
};
</script>

<template>
    <Head title="Gêneros e tags" />

    <div class="grid max-w-5xl gap-8 p-4 md:p-6 lg:grid-cols-2">
        <section v-for="g in groups" :key="g.key" class="space-y-4">
            <Heading :title="g.title" :description="g.hint" />

            <Form
                v-bind="TaxonomyController.store.form(g.type)"
                reset-on-success
                class="flex gap-2"
                #default="{ errors, processing }"
            >
                <div class="flex-1">
                    <Input
                        name="name"
                        :placeholder="`Novo ${g.key === 'genres' ? 'gênero' : 'tag'}`"
                        maxlength="60"
                        required
                        :aria-label="`Nome do novo item em ${g.title}`"
                    />
                    <InputError :message="errors.name" class="mt-1" />
                </div>
                <Button :disabled="processing">Adicionar</Button>
            </Form>

            <ul class="divide-y rounded-2xl border">
                <li v-for="item in $props[g.key]" :key="item.id" class="p-3">
                    <Form
                        v-bind="
                            TaxonomyController.update.form({
                                type: g.type,
                                id: item.id,
                            })
                        "
                        class="flex items-center gap-2"
                        #default="{ errors, processing }"
                    >
                        <div class="flex-1">
                            <Input
                                name="name"
                                :default-value="item.name"
                                maxlength="60"
                                required
                                :aria-label="`Nome de ${item.name}`"
                            />
                            <InputError :message="errors.name" class="mt-1" />
                        </div>
                        <span
                            class="w-16 text-right text-xs text-muted-foreground"
                            >{{ item.works }} obra(s)</span
                        >
                        <Button
                            size="sm"
                            variant="outline"
                            :disabled="processing"
                            >Renomear</Button
                        >
                        <Button
                            type="button"
                            size="icon"
                            variant="ghost"
                            :aria-label="`Apagar ${item.name}`"
                            @click="remove(g.type, item)"
                        >
                            <Trash2 class="size-4" />
                        </Button>
                    </Form>
                </li>
            </ul>
        </section>
    </div>
</template>
