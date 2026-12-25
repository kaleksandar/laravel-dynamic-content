<script setup lang="ts">
import {
    Bold,
    Code,
    Heading2,
    Italic,
    Link,
    List,
    ListOrdered,
    Quote,
} from '@lucide/vue';
import { ref, useTemplateRef } from 'vue';
import { request } from '../http';
import { t } from '../i18n';
import Textarea from '../Textarea.vue';
import type { CollectionField } from '../types';
import { Button } from '@/components/ui/button';
import { preview as previewRoute } from '@/routes/dynamic-content/markdown';

defineProps<{ field: CollectionField; id?: string; invalid?: boolean }>();
const model = defineModel<string | null>();

const editor = useTemplateRef<InstanceType<typeof Textarea>>('editor');

/* ---------------- Toolbar ---------------- */

/** Insert through the browser so undo / redo keeps working. */
function replaceSelection(text: string, from: number, to: number): void {
    const el = editor.value?.$el as HTMLTextAreaElement;
    const start = el.selectionStart;

    el.focus();

    if (!document.execCommand('insertText', false, text)) {
        el.setRangeText(text);
        el.dispatchEvent(new Event('input', { bubbles: true }));
    }

    el.setSelectionRange(start + from, start + to);
}

function selection(): string {
    const el = editor.value?.$el as HTMLTextAreaElement;

    return el.value.slice(el.selectionStart, el.selectionEnd);
}

function wrap(before: string, after: string, placeholder: string): void {
    const text = selection() || placeholder;

    replaceSelection(
        before + text + after,
        before.length,
        before.length + text.length,
    );
}

function prefixLines(prefix: (index: number) => string): void {
    const el = editor.value?.$el as HTMLTextAreaElement;
    const lineStart = el.value.lastIndexOf('\n', el.selectionStart - 1) + 1;
    el.setSelectionRange(lineStart, el.selectionEnd);

    const text = selection()
        .split('\n')
        .map((line, index) => prefix(index) + line)
        .join('\n');

    replaceSelection(text, text.length, text.length);
}

const tools = [
    {
        label: t('markdown.heading'),
        icon: Heading2,
        run: () => prefixLines(() => '## '),
    },
    {
        label: t('markdown.bold'),
        icon: Bold,
        run: () => wrap('**', '**', t('markdown.boldText')),
    },
    {
        label: t('markdown.italic'),
        icon: Italic,
        run: () => wrap('_', '_', t('markdown.italicText')),
    },
    {
        label: t('markdown.link'),
        icon: Link,
        run: () => wrap('[', '](https://)', t('markdown.linkText')),
    },
    {
        label: t('markdown.code'),
        icon: Code,
        run: () => wrap('`', '`', t('markdown.codeText')),
    },
    {
        label: t('markdown.quote'),
        icon: Quote,
        run: () => prefixLines(() => '> '),
    },
    {
        label: t('markdown.list'),
        icon: List,
        run: () => prefixLines(() => '- '),
    },
    {
        label: t('markdown.numberedList'),
        icon: ListOrdered,
        run: () => prefixLines((index) => `${index + 1}. `),
    },
];

/* ---------------- Preview (rendered and sanitized by the server) ---------------- */

const previewing = ref(false);
const loading = ref(false);
const html = ref('');
const error = ref<string | null>(null);

async function showPreview(): Promise<void> {
    previewing.value = true;
    loading.value = true;
    error.value = null;

    try {
        const response = await request<{ html: string }>(previewRoute.url(), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ markdown: model.value ?? '' }),
        });
        html.value = response.html;
    } catch (e) {
        error.value =
            e instanceof Error ? e.message : t('markdown.previewFailed');
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <div class="grid gap-2">
        <div class="flex flex-wrap items-center gap-1">
            <Button
                type="button"
                size="sm"
                :variant="previewing ? 'ghost' : 'secondary'"
                :aria-pressed="!previewing"
                @click="previewing = false"
            >
                {{ t('markdown.write') }}
            </Button>
            <Button
                type="button"
                size="sm"
                :variant="previewing ? 'secondary' : 'ghost'"
                :aria-pressed="previewing"
                :disabled="loading"
                @click="showPreview"
            >
                {{ t('markdown.preview') }}
            </Button>
            <div v-show="!previewing" class="ml-auto flex flex-wrap">
                <Button
                    v-for="tool in tools"
                    :key="tool.label"
                    type="button"
                    variant="ghost"
                    size="icon-sm"
                    :aria-label="tool.label"
                    :title="tool.label"
                    @click="tool.run"
                >
                    <component :is="tool.icon" />
                </Button>
            </div>
        </div>

        <!-- Hidden instead of removed, so the undo history survives a preview. -->
        <Textarea
            v-show="!previewing"
            :id="id"
            ref="editor"
            v-model="model"
            rows="10"
            class="font-mono"
            :aria-invalid="invalid || undefined"
        />

        <div
            v-if="previewing"
            class="min-h-20 rounded-md border border-input px-3 py-2 text-sm"
            aria-live="polite"
        >
            <p v-if="loading" class="text-muted-foreground">
                {{ t('markdown.previewLoading') }}
            </p>
            <p v-else-if="error" class="text-destructive">{{ error }}</p>
            <p v-else-if="!html.trim()" class="text-muted-foreground">
                {{ t('markdown.previewEmpty') }}
            </p>
            <div v-else class="markdown-preview" v-html="html" />
        </div>
    </div>
</template>

<style scoped>
.markdown-preview {
    overflow-wrap: anywhere;
}
.markdown-preview :deep(> * + *) {
    margin-top: 0.75rem;
}
.markdown-preview :deep(:is(h1, h2, h3, h4, h5, h6)) {
    font-weight: 600;
    line-height: 1.3;
}
.markdown-preview :deep(h1) {
    font-size: 1.5rem;
}
.markdown-preview :deep(h2) {
    font-size: 1.25rem;
}
.markdown-preview :deep(h3) {
    font-size: 1.125rem;
}
.markdown-preview :deep(:is(ul, ol)) {
    padding-left: 1.5rem;
}
.markdown-preview :deep(ul) {
    list-style: disc;
}
.markdown-preview :deep(ol) {
    list-style: decimal;
}
.markdown-preview :deep(a) {
    text-decoration: underline;
}
.markdown-preview :deep(blockquote) {
    border-left: 3px solid var(--border);
    padding-left: 0.75rem;
    color: var(--muted-foreground);
}
.markdown-preview :deep(:is(code, pre)) {
    border-radius: 0.25rem;
    background: var(--muted);
    font-family: ui-monospace, monospace;
    font-size: 0.85em;
}
.markdown-preview :deep(code) {
    padding: 0.1rem 0.3rem;
}
.markdown-preview :deep(pre) {
    overflow-x: auto;
    padding: 0.75rem;
}
.markdown-preview :deep(pre code) {
    padding: 0;
    font-size: inherit;
}
.markdown-preview :deep(:is(th, td)) {
    border: 1px solid var(--border);
    padding: 0.25rem 0.5rem;
}
</style>
