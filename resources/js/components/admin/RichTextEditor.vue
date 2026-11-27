<script setup lang="ts">
import {
    Bold,
    Heading2,
    Heading3,
    Italic,
    Link2,
    List,
    ListOrdered,
    Quote,
    Redo2,
    Undo2,
} from '@lucide/vue';
import StarterKit from '@tiptap/starter-kit';
import { EditorContent, useEditor } from '@tiptap/vue-3';
import { onBeforeUnmount, ref } from 'vue';

/*
 * Editor visual das páginas institucionais. Só oferece o que o site exibe
 * (o servidor ainda sanitiza o HTML com lista de permissões ao salvar).
 * O HTML vai num campo oculto "name" para o <Form> do Inertia enviar.
 */
const props = defineProps<{ name: string; modelValue: string; id?: string }>();

const html = ref(props.modelValue);

const editor = useEditor({
    content: props.modelValue,
    extensions: [
        StarterKit.configure({
            heading: { levels: [2, 3, 4] },
            code: false,
            codeBlock: false,
            link: {
                openOnClick: false,
                protocols: ['http', 'https', 'mailto'],
            },
        }),
    ],
    editorProps: {
        attributes: {
            class: 'prose-editor min-h-72 px-4 py-3 focus:outline-none',
            ...(props.id ? { id: props.id } : {}),
            'aria-multiline': 'true',
            role: 'textbox',
        },
    },
    onUpdate: ({ editor: e }) => {
        html.value = e.getHTML();
    },
});

const setLink = () => {
    const current = editor.value?.getAttributes('link').href ?? '';
    const url = window.prompt(
        'Endereço do link (deixe vazio para remover):',
        current,
    );
    if (url === null) {
        return;
    }
    const chain = editor.value?.chain().focus().extendMarkRange('link');
    if (url.trim() === '') {
        chain?.unsetLink().run();
    } else {
        chain?.setLink({ href: url.trim() }).run();
    }
};

const tools = [
    {
        label: 'Título',
        icon: Heading2,
        run: () =>
            editor.value?.chain().focus().toggleHeading({ level: 2 }).run(),
        active: () => editor.value?.isActive('heading', { level: 2 }),
    },
    {
        label: 'Subtítulo',
        icon: Heading3,
        run: () =>
            editor.value?.chain().focus().toggleHeading({ level: 3 }).run(),
        active: () => editor.value?.isActive('heading', { level: 3 }),
    },
    {
        label: 'Negrito',
        icon: Bold,
        run: () => editor.value?.chain().focus().toggleBold().run(),
        active: () => editor.value?.isActive('bold'),
    },
    {
        label: 'Itálico',
        icon: Italic,
        run: () => editor.value?.chain().focus().toggleItalic().run(),
        active: () => editor.value?.isActive('italic'),
    },
    {
        label: 'Lista',
        icon: List,
        run: () => editor.value?.chain().focus().toggleBulletList().run(),
        active: () => editor.value?.isActive('bulletList'),
    },
    {
        label: 'Lista numerada',
        icon: ListOrdered,
        run: () => editor.value?.chain().focus().toggleOrderedList().run(),
        active: () => editor.value?.isActive('orderedList'),
    },
    {
        label: 'Citação',
        icon: Quote,
        run: () => editor.value?.chain().focus().toggleBlockquote().run(),
        active: () => editor.value?.isActive('blockquote'),
    },
    {
        label: 'Link',
        icon: Link2,
        run: setLink,
        active: () => editor.value?.isActive('link'),
    },
    {
        label: 'Desfazer',
        icon: Undo2,
        run: () => editor.value?.chain().focus().undo().run(),
        active: () => false,
    },
    {
        label: 'Refazer',
        icon: Redo2,
        run: () => editor.value?.chain().focus().redo().run(),
        active: () => false,
    },
];

onBeforeUnmount(() => editor.value?.destroy());
</script>

<template>
    <div class="overflow-hidden rounded-md border bg-background">
        <div
            class="flex flex-wrap gap-1 border-b bg-muted/40 p-1"
            role="toolbar"
            aria-label="Formatação do texto"
        >
            <button
                v-for="tool in tools"
                :key="tool.label"
                type="button"
                class="rounded p-2 hover:bg-muted"
                :class="
                    tool.active()
                        ? 'bg-primary text-primary-foreground hover:bg-primary'
                        : ''
                "
                :aria-label="tool.label"
                :aria-pressed="tool.active() ? 'true' : 'false'"
                :title="tool.label"
                @click="tool.run()"
            >
                <component :is="tool.icon" class="size-4" />
            </button>
        </div>
        <EditorContent :editor="editor" />
        <input type="hidden" :name="name" :value="html" />
    </div>
</template>

<style scoped>
@reference '../../../css/app.css';

:deep(.prose-editor h2) {
    @apply mt-6 mb-2 text-2xl font-bold;
}
:deep(.prose-editor h3) {
    @apply mt-5 mb-2 text-xl font-bold;
}
:deep(.prose-editor h4) {
    @apply mt-4 mb-1 font-bold;
}
:deep(.prose-editor p) {
    @apply mb-3;
}
:deep(.prose-editor ul) {
    @apply mb-3 list-disc pl-6;
}
:deep(.prose-editor ol) {
    @apply mb-3 list-decimal pl-6;
}
:deep(.prose-editor blockquote) {
    @apply my-3 border-l-4 border-primary pl-4 italic;
}
:deep(.prose-editor a) {
    @apply text-primary underline;
}
</style>
