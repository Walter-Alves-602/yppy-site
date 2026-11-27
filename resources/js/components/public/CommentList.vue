<script setup lang="ts">
export type PublicComment = {
    id: number;
    author: string;
    body: string;
    createdAt: string | null;
    replies?: PublicComment[];
};

defineProps<{ comments: PublicComment[] }>();

const formatDate = (iso: string | null) =>
    iso
        ? new Intl.DateTimeFormat('pt-BR', { dateStyle: 'medium' }).format(
              new Date(iso),
          )
        : '';
</script>

<template>
    <section aria-labelledby="comentarios">
        <h2 id="comentarios" class="font-mono text-2xl text-site-link">
            Comentários
            <span class="text-base text-site-muted"
                >({{ comments.length }})</span
            >
        </h2>

        <p v-if="!comments.length" class="mt-4 text-site-muted">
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
                    </li>
                </ul>
            </li>
        </ul>
    </section>
</template>
