<script setup lang="ts">
import { ref, onMounted, onBeforeUnmount } from 'vue'
import { useEditor, EditorContent } from '@tiptap/vue-3'
import StarterKit from '@tiptap/starter-kit'
import { TextStyle } from '@tiptap/extension-text-style'
import { Color } from '@tiptap/extension-color'
import { TextAlign } from '@tiptap/extension-text-align'
import { Underline } from '@tiptap/extension-underline'
import { Link } from '@tiptap/extension-link'
import { 
    Bold, 
    Italic, 
    Underline as UnderlineIcon, 
    Strikethrough, 
    Code, 
    Heading1, 
    Heading2, 
    Heading3, 
    List, 
    ListOrdered, 
    Quote, 
    Undo, 
    Redo,
    AlignLeft,
    AlignCenter,
    AlignRight,
    AlignJustify,
    Link as LinkIcon,
    Unlink
} from 'lucide-vue-next'

interface Props {
    modelValue?: string
    placeholder?: string
    class?: string
}

const props = withDefaults(defineProps<Props>(), {
    modelValue: '',
    placeholder: 'Start writing...',
    class: ''
})

const emit = defineEmits<{
    'update:modelValue': [value: string]
}>()

const editor = useEditor({
    content: props.modelValue,
    extensions: [
        StarterKit,
        TextStyle,
        Color,
        TextAlign.configure({
            types: ['heading', 'paragraph'],
        }),
        Underline,
        Link.configure({
            openOnClick: false,
        }),
    ],
    editorProps: {
        attributes: {
            class: `prose prose-sm sm:prose lg:prose-lg xl:prose-2xl mx-auto focus:outline-none min-h-[200px] ${props.class}`,
        },
    },
    onUpdate: ({ editor }) => {
        emit('update:modelValue', editor.getHTML())
    },
})

onMounted(() => {
    if (editor.value && props.modelValue) {
        editor.value.commands.setContent(props.modelValue)
    }
})

onBeforeUnmount(() => {
    if (editor.value) {
        editor.value.destroy()
    }
})

const toggleBold = () => editor.value?.chain().focus().toggleBold().run()
const toggleItalic = () => editor.value?.chain().focus().toggleItalic().run()
const toggleUnderline = () => editor.value?.chain().focus().toggleUnderline().run()
const toggleStrike = () => editor.value?.chain().focus().toggleStrike().run()
const toggleCode = () => editor.value?.chain().focus().toggleCode().run()

const setHeading = (level: 1 | 2 | 3) => editor.value?.chain().focus().toggleHeading({ level }).run()
const toggleBulletList = () => editor.value?.chain().focus().toggleBulletList().run()
const toggleOrderedList = () => editor.value?.chain().focus().toggleOrderedList().run()
const toggleBlockquote = () => editor.value?.chain().focus().toggleBlockquote().run()

const setTextAlign = (alignment: 'left' | 'center' | 'right' | 'justify') => 
    editor.value?.chain().focus().setTextAlign(alignment).run()

const setLink = () => {
    const url = window.prompt('Enter URL:')
    if (url) {
        editor.value?.chain().focus().setLink({ href: url }).run()
    }
}

const unsetLink = () => editor.value?.chain().focus().unsetLink().run()

const undo = () => editor.value?.chain().focus().undo().run()
const redo = () => editor.value?.chain().focus().redo().run()

const isActive = (name: string, attributes?: Record<string, any>) => {
    return editor.value?.isActive(name, attributes) || false
}

</script>

<template>
    <div class="border border-gray-300 rounded-lg overflow-hidden">
        <!-- Toolbar -->
        <div class="border-b border-gray-200 bg-gray-50 p-2 flex flex-wrap gap-1">
            <!-- Text Formatting -->
            <div class="flex items-center gap-1 border-r border-gray-300 pr-2 mr-2">
                <button
                    @click="toggleBold"
                    :class="[
                        'p-2 rounded hover:bg-gray-200 transition-colors',
                        isActive('bold') ? 'bg-gray-300' : ''
                    ]"
                    title="Bold"
                >
                    <Bold class="h-4 w-4" />
                </button>
                <button
                    @click="toggleItalic"
                    :class="[
                        'p-2 rounded hover:bg-gray-200 transition-colors',
                        isActive('italic') ? 'bg-gray-300' : ''
                    ]"
                    title="Italic"
                >
                    <Italic class="h-4 w-4" />
                </button>
                <button
                    @click="toggleUnderline"
                    :class="[
                        'p-2 rounded hover:bg-gray-200 transition-colors',
                        isActive('underline') ? 'bg-gray-300' : ''
                    ]"
                    title="Underline"
                >
                    <UnderlineIcon class="h-4 w-4" />
                </button>
                <button
                    @click="toggleStrike"
                    :class="[
                        'p-2 rounded hover:bg-gray-200 transition-colors',
                        isActive('strike') ? 'bg-gray-300' : ''
                    ]"
                    title="Strikethrough"
                >
                    <Strikethrough class="h-4 w-4" />
                </button>
                <button
                    @click="toggleCode"
                    :class="[
                        'p-2 rounded hover:bg-gray-200 transition-colors',
                        isActive('code') ? 'bg-gray-300' : ''
                    ]"
                    title="Code"
                >
                    <Code class="h-4 w-4" />
                </button>
            </div>

            <!-- Headings -->
            <div class="flex items-center gap-1 border-r border-gray-300 pr-2 mr-2">
                <button
                    @click="setHeading(1)"
                    :class="[
                        'p-2 rounded hover:bg-gray-200 transition-colors',
                        isActive('heading', { level: 1 }) ? 'bg-gray-300' : ''
                    ]"
                    title="Heading 1"
                >
                    <Heading1 class="h-4 w-4" />
                </button>
                <button
                    @click="setHeading(2)"
                    :class="[
                        'p-2 rounded hover:bg-gray-200 transition-colors',
                        isActive('heading', { level: 2 }) ? 'bg-gray-300' : ''
                    ]"
                    title="Heading 2"
                >
                    <Heading2 class="h-4 w-4" />
                </button>
                <button
                    @click="setHeading(3)"
                    :class="[
                        'p-2 rounded hover:bg-gray-200 transition-colors',
                        isActive('heading', { level: 3 }) ? 'bg-gray-300' : ''
                    ]"
                    title="Heading 3"
                >
                    <Heading3 class="h-4 w-4" />
                </button>
            </div>

            <!-- Lists -->
            <div class="flex items-center gap-1 border-r border-gray-300 pr-2 mr-2">
                <button
                    @click="toggleBulletList"
                    :class="[
                        'p-2 rounded hover:bg-gray-200 transition-colors',
                        isActive('bulletList') ? 'bg-gray-300' : ''
                    ]"
                    title="Bullet List"
                >
                    <List class="h-4 w-4" />
                </button>
                <button
                    @click="toggleOrderedList"
                    :class="[
                        'p-2 rounded hover:bg-gray-200 transition-colors',
                        isActive('orderedList') ? 'bg-gray-300' : ''
                    ]"
                    title="Numbered List"
                >
                    <ListOrdered class="h-4 w-4" />
                </button>
                <button
                    @click="toggleBlockquote"
                    :class="[
                        'p-2 rounded hover:bg-gray-200 transition-colors',
                        isActive('blockquote') ? 'bg-gray-300' : ''
                    ]"
                    title="Quote"
                >
                    <Quote class="h-4 w-4" />
                </button>
            </div>

            <!-- Alignment -->
            <div class="flex items-center gap-1 border-r border-gray-300 pr-2 mr-2">
                <button
                    @click="setTextAlign('left')"
                    :class="[
                        'p-2 rounded hover:bg-gray-200 transition-colors',
                        isActive({ textAlign: 'left' }) ? 'bg-gray-300' : ''
                    ]"
                    title="Align Left"
                >
                    <AlignLeft class="h-4 w-4" />
                </button>
                <button
                    @click="setTextAlign('center')"
                    :class="[
                        'p-2 rounded hover:bg-gray-200 transition-colors',
                        isActive({ textAlign: 'center' }) ? 'bg-gray-300' : ''
                    ]"
                    title="Align Center"
                >
                    <AlignCenter class="h-4 w-4" />
                </button>
                <button
                    @click="setTextAlign('right')"
                    :class="[
                        'p-2 rounded hover:bg-gray-200 transition-colors',
                        isActive({ textAlign: 'right' }) ? 'bg-gray-300' : ''
                    ]"
                    title="Align Right"
                >
                    <AlignRight class="h-4 w-4" />
                </button>
                <button
                    @click="setTextAlign('justify')"
                    :class="[
                        'p-2 rounded hover:bg-gray-200 transition-colors',
                        isActive({ textAlign: 'justify' }) ? 'bg-gray-300' : ''
                    ]"
                    title="Justify"
                >
                    <AlignJustify class="h-4 w-4" />
                </button>
            </div>

            <!-- Links -->
            <div class="flex items-center gap-1 border-r border-gray-300 pr-2 mr-2">
                <button
                    @click="setLink"
                    :class="[
                        'p-2 rounded hover:bg-gray-200 transition-colors',
                        isActive('link') ? 'bg-gray-300' : ''
                    ]"
                    title="Add Link"
                >
                    <LinkIcon class="h-4 w-4" />
                </button>
                <button
                    @click="unsetLink"
                    :class="[
                        'p-2 rounded hover:bg-gray-200 transition-colors',
                        !isActive('link') ? 'opacity-50' : ''
                    ]"
                    title="Remove Link"
                    :disabled="!isActive('link')"
                >
                    <Unlink class="h-4 w-4" />
                </button>
            </div>

            <!-- History -->
            <div class="flex items-center gap-1">
                <button
                    @click="undo"
                    class="p-2 rounded hover:bg-gray-200 transition-colors"
                    title="Undo"
                >
                    <Undo class="h-4 w-4" />
                </button>
                <button
                    @click="redo"
                    class="p-2 rounded hover:bg-gray-200 transition-colors"
                    title="Redo"
                >
                    <Redo class="h-4 w-4" />
                </button>
            </div>
        </div>

        <!-- Editor Content -->
        <div class="p-4">
            <EditorContent :editor="editor" />
        </div>
    </div>
</template>

<style>
/* Tiptap Editor Styles */
.ProseMirror {
    outline: none;
    min-height: 200px;
}

.ProseMirror p.is-editor-empty:first-child::before {
    color: #adb5bd;
    content: attr(data-placeholder);
    float: left;
    height: 0;
    pointer-events: none;
}

.ProseMirror h1 {
    font-size: 1.875rem;
    font-weight: 700;
    line-height: 1.2;
    margin-top: 1.5rem;
    margin-bottom: 0.5rem;
}

.ProseMirror h2 {
    font-size: 1.5rem;
    font-weight: 600;
    line-height: 1.3;
    margin-top: 1.25rem;
    margin-bottom: 0.5rem;
}

.ProseMirror h3 {
    font-size: 1.25rem;
    font-weight: 600;
    line-height: 1.4;
    margin-top: 1rem;
    margin-bottom: 0.5rem;
}

.ProseMirror p {
    margin-bottom: 1rem;
}

.ProseMirror ul, .ProseMirror ol {
    margin-bottom: 1rem;
    padding-left: 1.5rem;
}

.ProseMirror li {
    margin-bottom: 0.25rem;
}

.ProseMirror blockquote {
    border-left: 4px solid #e5e7eb;
    padding-left: 1rem;
    margin: 1rem 0;
    font-style: italic;
    color: #6b7280;
}

.ProseMirror code {
    background-color: #f3f4f6;
    padding: 0.125rem 0.25rem;
    border-radius: 0.25rem;
    font-size: 0.875rem;
    font-family: ui-monospace, SFMono-Regular, "SF Mono", Consolas, "Liberation Mono", Menlo, monospace;
}

.ProseMirror a {
    color: #2563eb;
    text-decoration: underline;
}

.ProseMirror a:hover {
    color: #1d4ed8;
}

.ProseMirror strong {
    font-weight: 700;
}

.ProseMirror em {
    font-style: italic;
}

.ProseMirror u {
    text-decoration: underline;
}

.ProseMirror s {
    text-decoration: line-through;
}

</style>
