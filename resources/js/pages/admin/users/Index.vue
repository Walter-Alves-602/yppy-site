<script setup lang="ts">
import { Form, Head, router } from '@inertiajs/vue3';
import { reactive, watch } from 'vue';
import DashboardController from '@/actions/App/Http/Controllers/Admin/DashboardController';
import UserController from '@/actions/App/Http/Controllers/Admin/UserController';
import Pagination from '@/components/admin/Pagination.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Painel', href: DashboardController() },
            { title: 'Usuários', href: UserController.index() },
        ],
    },
});

const props = defineProps<{
    users: {
        data: {
            id: number;
            name: string;
            email: string;
            createdAt: string | null;
            roles: string[];
        }[];
        links: { url: string | null; label: string; active: boolean }[];
        total: number;
    };
    filters: { q: string; perfil: string };
    roles: { value: string; label: string }[];
    me: number;
}>();

const form = reactive({ ...props.filters });
let timer: ReturnType<typeof setTimeout> | undefined;
const apply = () =>
    router.get(
        UserController.index().url,
        Object.fromEntries(Object.entries(form).filter(([, v]) => v !== '')),
        { preserveState: true, replace: true },
    );
watch(() => form.perfil, apply);
watch(
    () => form.q,
    () => {
        clearTimeout(timer);
        timer = setTimeout(apply, 350);
    },
);
</script>

<template>
    <Head title="Usuários" />

    <div class="max-w-5xl space-y-6 p-4 md:p-6">
        <Heading
            title="Usuários e perfis"
            description="Para convidar alguém como autor, marque o perfil Autor. Sem perfil, a pessoa é leitora."
        />

        <div class="flex flex-wrap gap-3">
            <label class="min-w-60 flex-1">
                <span class="sr-only">Buscar por nome ou e-mail</span>
                <Input
                    v-model="form.q"
                    type="search"
                    placeholder="Buscar por nome ou e-mail"
                />
            </label>
            <label>
                <span class="sr-only">Perfil</span>
                <select
                    v-model="form.perfil"
                    class="h-9 rounded-md border bg-background px-3 text-sm"
                >
                    <option value="">Todos</option>
                    <option v-for="r in roles" :key="r.value" :value="r.value">
                        {{ r.label }}
                    </option>
                </select>
            </label>
        </div>

        <p class="text-sm text-muted-foreground">
            {{ users.total }} usuário(s)
        </p>

        <ul class="divide-y rounded-2xl border">
            <li v-for="user in users.data" :key="user.id" class="p-4">
                <Form
                    v-bind="UserController.updateRoles.form(user.id)"
                    class="flex flex-wrap items-center gap-x-6 gap-y-3"
                    #default="{ errors, processing }"
                >
                    <div class="min-w-56 flex-1">
                        <p class="font-bold">
                            {{ user.name }}
                            <span
                                v-if="user.id === me"
                                class="text-xs font-normal text-muted-foreground"
                                >(você)</span
                            >
                        </p>
                        <p class="text-sm text-muted-foreground">
                            {{ user.email }}
                        </p>
                    </div>
                    <fieldset class="flex flex-wrap gap-4">
                        <legend class="sr-only">
                            Perfis de {{ user.name }}
                        </legend>
                        <label
                            v-for="r in roles"
                            :key="r.value"
                            class="flex items-center gap-1.5 text-sm"
                        >
                            <input
                                type="checkbox"
                                name="roles[]"
                                :value="r.value"
                                :checked="user.roles.includes(r.value)"
                            />
                            {{ r.label }}
                        </label>
                    </fieldset>
                    <Button size="sm" variant="outline" :disabled="processing"
                        >Salvar</Button
                    >
                    <InputError :message="errors.roles" class="w-full" />
                </Form>
            </li>
        </ul>

        <Pagination :links="users.links" />
    </div>
</template>
