<script setup lang="ts">
import { Form, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import ReportComment from '@/components/public/ReportComment.vue';
import { login } from '@/routes';

export type PublicComment = {
    id: number;
    author: string;
    body: string;
    createdAt: string | null;
    mine?: boolean;
    reported?: boolean;
    reportUrl?: string;
    replies?: PublicComment[];
};

export type CommentInteraction = {
    canInteract: boolean;
    isGuest: boolean;
    commentUrl: string;
};

const props = defineProps<{
    comments: PublicComment[];
    interaction?: CommentInteraction;
}>();

const page = usePage();
const replyingTo = ref<number | null>(null);

// Resultado do último envio (vem do servidor via flash).
const feedback = computed(
    () => page.flash?.commented as 'approved' | 'pending' | undefined,
);
const total = computed(() =>
    props.comments.reduce((n, c) => n + 1 + (c.replies?.length ?? 0), 0),
);

const formatDate = (iso: string | null) =>
    iso
        ? new Intl.DateTimeFormat('pt-BR', { dateStyle: 'medium' }).format(
              new Date(iso),
          )
        : '';

const remove = (comment: PublicComment) => {
    if (confirm('Apagar o seu comentário?')) {
        router.delete(`/comentarios/${comment.id}`, { preserveScroll: true });
    }
};
</script>

<template>
    <section aria-labelledby="comentarios">
        <h2 id="comentarios" class="font-mono text-2xl text-site-heading">
            Comentários
            <span class="text-base text-site-muted">({{ total }})</span>
        </h2>

        <!-- Novo comentário -->
        <div class="mt-5">
            <Form
                v-if="interaction?.canInteract"
                :action="interaction.commentUrl"
                method="post"
                reset-on-success
                :options="{ preserveScroll: true }"
                class="space-y-2"
                #default="{ errors, processing }"
            >
                <label for="novo-comentario" class="sr-only">
                    Escreva um comentário
                </label>
                <textarea
                    id="novo-comentario"
                    name="body"
                    rows="3"
                    required
                    minlength="2"
                    maxlength="2000"
                    placeholder="O que você achou?"
                    class="w-full rounded-2xl border border-site-border bg-site-bg px-4 py-3"
                />
                <InputError :message="errors.body" />
                <button
                    type="submit"
                    :disabled="processing"
                    class="rounded-full bg-yppy-roxo px-5 py-2 font-bold text-white hover:bg-site-fg hover:text-site-bg disabled:opacity-60"
                >
                    {{ processing ? 'Enviando...' : 'Comentar' }}
                </button>
            </Form>

            <p
                v-else-if="interaction?.isGuest"
                class="rounded-2xl bg-site-card p-4"
            >
                <Link
                    :href="login()"
                    class="font-bold text-site-link underline underline-offset-4"
                >
                    Entre na sua conta
                </Link>
                para comentar e dar nota.
            </p>
            <p v-else-if="interaction" class="rounded-2xl bg-site-card p-4">
                Confirme o seu e-mail para poder comentar.
            </p>

            <p
                v-if="feedback"
                role="status"
                class="mt-3 rounded-2xl bg-site-card p-3 text-sm"
            >
                {{
                    feedback === 'pending'
                        ? 'Comentários com link passam pela equipe antes de aparecer. Obrigado!'
                        : 'Comentário publicado!'
                }}
            </p>
        </div>

        <p v-if="!comments.length" class="mt-6 text-site-muted">
            Ainda não há comentários.
        </p>

        <ul v-else class="mt-6 space-y-5">
            <li
                v-for="comment in comments"
                :key="comment.id"
                class="rounded-2xl bg-site-card p-5"
            >
                <p class="text-sm">
                    <strong>{{ comment.author }}</strong>
                    <span class="text-site-muted">
                        · {{ formatDate(comment.createdAt) }}</span
                    >
                </p>
                <p class="mt-2 whitespace-pre-line">{{ comment.body }}</p>

                <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm">
                    <button
                        v-if="interaction?.canInteract"
                        type="button"
                        class="text-site-link underline underline-offset-4"
                        :aria-expanded="replyingTo === comment.id"
                        @click="
                            replyingTo =
                                replyingTo === comment.id ? null : comment.id
                        "
                    >
                        Responder
                    </button>
                    <button
                        v-if="comment.mine"
                        type="button"
                        class="text-site-muted underline underline-offset-4"
                        @click="remove(comment)"
                    >
                        Apagar
                    </button>
                    <ReportComment
                        v-if="
                            interaction?.canInteract &&
                            !comment.mine &&
                            comment.reportUrl
                        "
                        :comment-id="comment.id"
                        :url="comment.reportUrl"
                        :reported="comment.reported"
                    />
                </div>

                <Form
                    v-if="replyingTo === comment.id && interaction"
                    :action="interaction.commentUrl"
                    method="post"
                    :options="{ preserveScroll: true }"
                    class="mt-3 space-y-2"
                    #default="{ errors, processing }"
                    @success="replyingTo = null"
                >
                    <input type="hidden" name="parent_id" :value="comment.id" />
                    <label :for="`resposta-${comment.id}`" class="sr-only">
                        Responder a {{ comment.author }}
                    </label>
                    <textarea
                        :id="`resposta-${comment.id}`"
                        name="body"
                        rows="2"
                        required
                        minlength="2"
                        maxlength="2000"
                        class="w-full rounded-2xl border border-site-border bg-site-bg px-4 py-2"
                    />
                    <InputError :message="errors.body ?? errors.parent_id" />
                    <button
                        type="submit"
                        :disabled="processing"
                        class="rounded-full bg-yppy-roxo px-4 py-1.5 text-sm font-bold text-white hover:bg-site-fg hover:text-site-bg disabled:opacity-60"
                    >
                        Responder
                    </button>
                </Form>

                <ul
                    v-if="comment.replies?.length"
                    class="mt-4 space-y-3 border-l-2 border-yppy-rosa pl-4"
                >
                    <li v-for="reply in comment.replies" :key="reply.id">
                        <p class="text-sm">
                            <strong>{{ reply.author }}</strong>
                            <span class="text-site-muted">
                                · {{ formatDate(reply.createdAt) }}</span
                            >
                        </p>
                        <p class="mt-1 whitespace-pre-line">{{ reply.body }}</p>
                        <div
                            class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-sm"
                        >
                            <button
                                v-if="reply.mine"
                                type="button"
                                class="text-site-muted underline underline-offset-4"
                                @click="remove(reply)"
                            >
                                Apagar
                            </button>
                            <ReportComment
                                v-if="
                                    interaction?.canInteract &&
                                    !reply.mine &&
                                    reply.reportUrl
                                "
                                :comment-id="reply.id"
                                :url="reply.reportUrl"
                                :reported="reply.reported"
                            />
                        </div>
                    </li>
                </ul>
            </li>
        </ul>
    </section>
</template>
