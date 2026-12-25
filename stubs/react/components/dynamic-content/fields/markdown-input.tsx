import {
    Bold,
    Code,
    Heading2,
    Italic,
    Link,
    List,
    ListOrdered,
    Quote,
} from 'lucide-react';
import { useRef, useState } from 'react';
import { request } from '../http';
import { t } from '../i18n';
import Textarea from '../textarea';
import { inputValue } from './types';
import type { FieldInputProps } from './types';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { preview as previewRoute } from '@/routes/dynamic-content/markdown';

/* ---------------- Toolbar ---------------- */

/** Insert through the browser so undo / redo keeps working. */
function replaceSelection(
    el: HTMLTextAreaElement,
    text: string,
    from: number,
    to: number,
): void {
    const start = el.selectionStart;

    el.focus();

    if (!document.execCommand('insertText', false, text)) {
        el.setRangeText(text);
        el.dispatchEvent(new Event('input', { bubbles: true }));
    }

    el.setSelectionRange(start + from, start + to);
}

function selection(el: HTMLTextAreaElement): string {
    return el.value.slice(el.selectionStart, el.selectionEnd);
}

function wrap(before: string, after: string, placeholder: string) {
    return (el: HTMLTextAreaElement): void => {
        const text = selection(el) || placeholder;

        replaceSelection(
            el,
            before + text + after,
            before.length,
            before.length + text.length,
        );
    };
}

function prefixLines(prefix: (index: number) => string) {
    return (el: HTMLTextAreaElement): void => {
        const lineStart = el.value.lastIndexOf('\n', el.selectionStart - 1) + 1;
        el.setSelectionRange(lineStart, el.selectionEnd);

        const text = selection(el)
            .split('\n')
            .map((line, index) => prefix(index) + line)
            .join('\n');

        replaceSelection(el, text, text.length, text.length);
    };
}

const tools = [
    {
        label: t('markdown.heading'),
        icon: Heading2,
        run: prefixLines(() => '## '),
    },
    {
        label: t('markdown.bold'),
        icon: Bold,
        run: wrap('**', '**', t('markdown.boldText')),
    },
    {
        label: t('markdown.italic'),
        icon: Italic,
        run: wrap('_', '_', t('markdown.italicText')),
    },
    {
        label: t('markdown.link'),
        icon: Link,
        run: wrap('[', '](https://)', t('markdown.linkText')),
    },
    {
        label: t('markdown.code'),
        icon: Code,
        run: wrap('`', '`', t('markdown.codeText')),
    },
    {
        label: t('markdown.quote'),
        icon: Quote,
        run: prefixLines(() => '> '),
    },
    {
        label: t('markdown.list'),
        icon: List,
        run: prefixLines(() => '- '),
    },
    {
        label: t('markdown.numberedList'),
        icon: ListOrdered,
        run: prefixLines((index) => `${index + 1}. `),
    },
];

const previewStyles =
    '[overflow-wrap:anywhere] [&_:is(code,pre)]:rounded [&_:is(code,pre)]:bg-muted [&_:is(code,pre)]:font-mono [&_:is(code,pre)]:text-[0.85em] [&_:is(h1,h2,h3,h4,h5,h6)]:leading-[1.3] [&_:is(h1,h2,h3,h4,h5,h6)]:font-semibold [&_:is(th,td)]:border [&_:is(th,td)]:px-2 [&_:is(th,td)]:py-1 [&_:is(ul,ol)]:pl-6 [&_a]:underline [&_blockquote]:border-l-3 [&_blockquote]:pl-3 [&_blockquote]:text-muted-foreground [&_code]:px-1.5 [&_code]:py-0.5 [&_h1]:text-2xl [&_h2]:text-xl [&_h3]:text-lg [&_ol]:list-decimal [&_pre]:overflow-x-auto [&_pre]:p-3 [&_pre_code]:p-0 [&_pre_code]:text-[length:inherit] [&_ul]:list-disc [&>*+*]:mt-3';

export default function MarkdownInput({
    value,
    onChange,
    id,
    invalid,
}: FieldInputProps) {
    const editor = useRef<HTMLTextAreaElement>(null);

    /* ---------------- Preview (rendered and sanitized by the server) ---------------- */

    const [previewing, setPreviewing] = useState(false);
    const [loading, setLoading] = useState(false);
    const [html, setHtml] = useState('');
    const [error, setError] = useState<string | null>(null);

    function showPreview(): void {
        setPreviewing(true);
        setLoading(true);
        setError(null);

        request<{ html: string }>(previewRoute.url(), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ markdown: value ?? '' }),
        })
            .then((response) => setHtml(response.html))
            .catch((e: unknown) =>
                setError(
                    e instanceof Error
                        ? e.message
                        : t('markdown.previewFailed'),
                ),
            )
            .finally(() => setLoading(false));
    }

    return (
        <div className="grid gap-2">
            <div className="flex flex-wrap items-center gap-1">
                <Button
                    type="button"
                    size="sm"
                    variant={previewing ? 'ghost' : 'secondary'}
                    aria-pressed={!previewing}
                    onClick={() => setPreviewing(false)}
                >
                    {t('markdown.write')}
                </Button>
                <Button
                    type="button"
                    size="sm"
                    variant={previewing ? 'secondary' : 'ghost'}
                    aria-pressed={previewing}
                    disabled={loading}
                    onClick={showPreview}
                >
                    {t('markdown.preview')}
                </Button>
                {!previewing && (
                    <div className="ml-auto flex flex-wrap">
                        {tools.map((tool) => (
                            <Button
                                key={tool.label}
                                type="button"
                                variant="ghost"
                                size="icon"
                                className="size-8"
                                aria-label={tool.label}
                                title={tool.label}
                                onClick={() => tool.run(editor.current!)}
                            >
                                <tool.icon />
                            </Button>
                        ))}
                    </div>
                )}
            </div>

            {/* Hidden instead of removed, so the undo history survives a preview. */}
            <Textarea
                ref={editor}
                id={id}
                value={inputValue(value)}
                rows={10}
                className={cn('font-mono', previewing && 'hidden')}
                aria-invalid={invalid || undefined}
                onChange={(event) => onChange(event.target.value)}
            />

            {previewing && (
                <div
                    className="min-h-20 rounded-md border border-input px-3 py-2 text-sm"
                    aria-live="polite"
                >
                    {loading ? (
                        <p className="text-muted-foreground">
                            {t('markdown.previewLoading')}
                        </p>
                    ) : error ? (
                        <p className="text-destructive">{error}</p>
                    ) : !html.trim() ? (
                        <p className="text-muted-foreground">
                            {t('markdown.previewEmpty')}
                        </p>
                    ) : (
                        <div
                            className={previewStyles}
                            dangerouslySetInnerHTML={{ __html: html }}
                        />
                    )}
                </div>
            )}
        </div>
    );
}
