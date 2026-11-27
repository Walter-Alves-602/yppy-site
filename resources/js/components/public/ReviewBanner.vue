<script setup lang="ts">
// Aviso para autor/equipe que estão vendo uma prévia ainda não publicada.
defineProps<{ status: string }>();
</script>

<template>
    <div
        role="status"
        class="bg-yppy-amarelo px-4 py-2 text-center text-sm text-black"
    >
        <strong>Prévia:</strong> este conteúdo ainda não está publicado ({{
            status
        }}). Só você e a equipe da Yppy conseguem vê-lo.
    </div>
</template>
