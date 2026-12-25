import { ChevronDown, X } from 'lucide-react';
import { useRef, useState } from 'react';
import { flushSync } from 'react-dom';
import { ComboboxList, leaves, useListbox } from './combobox';
import type { ComboboxOption } from './combobox';
import { t } from './i18n';
import type { ValidationRuleMeta } from './types';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

export type SelectedRule = { name: string; parameters: string };

/** "max:255" typed in the search box selects "max" with parameters "255". */
function parseSearch(search: string): {
    name: string;
    parameters: string | null;
} {
    const [name, ...rest] = search.trim().split(':');

    return {
        name: name
            .trim()
            .toLowerCase()
            .replace(/[\s-]+/g, '_'),
        parameters: rest.length ? rest.join(':') : null,
    };
}

export default function ValidationRulesInput({
    id,
    rules,
    value,
    onChange,
    errors = {},
}: {
    id?: string;
    rules: ValidationRuleMeta[];
    value: SelectedRule[];
    onChange: (value: SelectedRule[]) => void;
    errors?: Record<string, string | undefined>;
}) {
    const root = useRef<HTMLDivElement>(null);
    const input = useRef<HTMLInputElement>(null);
    const [search, setSearch] = useState('');
    const [open, setOpen] = useState(false);

    const typed = parseSearch(search);
    const text = search.trim().toLowerCase();

    const available = rules.filter(
        (rule) =>
            !value.some((selected) => selected.name === rule.name) &&
            (typed.name === '' ||
                rule.name.includes(typed.name) ||
                (typed.parameters === null &&
                    rule.description.toLowerCase().includes(text))),
    );

    const options = available.map((rule) => ({
        value: rule.name,
        label: rule.name,
        content: (
            <span className="grid gap-0.5">
                <span className="font-mono">
                    {rule.name}
                    {rule.parameters !== 'none' && (
                        <span className="text-muted-foreground">
                            :{rule.placeholder}
                        </span>
                    )}
                </span>
                <span className="text-xs text-muted-foreground">
                    {rule.description}
                </span>
            </span>
        ),
    }));

    const listbox = useListbox(options, open, add, setOpen);

    function add({ value: name }: ComboboxOption): void {
        const takesParameters = meta(name)?.parameters !== 'none';
        const parameters =
            takesParameters && typed.name === name
                ? (typed.parameters ?? '')
                : '';

        // Render now, so the input for the parameters exists.
        flushSync(() => {
            onChange([...value, { name, parameters }]);
            setSearch('');
            setOpen(false);
            listbox.setActive(0);
        });

        if (meta(name)?.parameters === 'required' && parameters === '') {
            root.current
                ?.querySelector<HTMLInputElement>(`[data-rule-param="${name}"]`)
                ?.focus();
        }
    }

    function meta(name: string): ValidationRuleMeta | undefined {
        return rules.find((rule) => rule.name === name);
    }

    return (
        <div ref={root} className="grid gap-2">
            <div
                className="relative flex h-9 w-full items-center rounded-md border border-input bg-transparent shadow-xs transition-[color,box-shadow] focus-within:border-ring focus-within:ring-[3px] focus-within:ring-ring/50 dark:bg-input/30"
                onBlur={(event) => {
                    if (leaves(event)) {
                        setOpen(false);
                    }
                }}
            >
                <input
                    {...listbox.inputProps}
                    ref={input}
                    id={id}
                    value={search}
                    placeholder={t('fields.rulesPlaceholder')}
                    className="h-full min-w-0 flex-1 bg-transparent px-3 text-base outline-none placeholder:text-muted-foreground md:text-sm"
                    onClick={() => setOpen(true)}
                    onChange={(event) => {
                        setSearch(event.target.value);
                        setOpen(true);
                        listbox.setActive(0);
                    }}
                />
                <button
                    type="button"
                    tabIndex={-1}
                    className="flex h-full items-center px-2 text-muted-foreground"
                    aria-label={t('fields.rulesShow')}
                    onMouseDown={(event) => event.preventDefault()}
                    onClick={() => {
                        setOpen(!open);
                        input.current?.focus();
                    }}
                >
                    <ChevronDown className="size-4" />
                </button>

                {open && (
                    <ComboboxList
                        listId={listbox.listId}
                        label={t('fields.rules')}
                        options={options}
                        active={listbox.active}
                        onActive={listbox.setActive}
                        onPick={add}
                        empty={t('fields.rulesEmpty')}
                    />
                )}
            </div>

            {value.length > 0 && (
                <ul className="grid gap-1.5">
                    {value.map((rule, index) => {
                        const error = errors[`validation.${index}`];

                        return (
                            <li key={rule.name} className="grid gap-1">
                                <div className="flex items-center gap-2">
                                    <span
                                        className="inline-flex h-8 shrink-0 items-center rounded-md border bg-muted px-2 font-mono text-sm"
                                        title={meta(rule.name)?.description}
                                    >
                                        {rule.name}
                                    </span>
                                    {meta(rule.name)?.parameters !== 'none' ? (
                                        <>
                                            <span className="text-muted-foreground">
                                                :
                                            </span>
                                            <Input
                                                value={rule.parameters}
                                                data-rule-param={rule.name}
                                                placeholder={
                                                    meta(rule.name)
                                                        ?.placeholder ??
                                                    t('fields.ruleParameters')
                                                }
                                                aria-label={t(
                                                    'fields.ruleParametersOf',
                                                    { name: rule.name },
                                                )}
                                                aria-invalid={
                                                    !!error || undefined
                                                }
                                                className="h-8 flex-1 font-mono"
                                                onChange={(event) =>
                                                    onChange(
                                                        value.map((r, i) =>
                                                            i === index
                                                                ? {
                                                                      ...r,
                                                                      parameters:
                                                                          event
                                                                              .target
                                                                              .value,
                                                                  }
                                                                : r,
                                                        ),
                                                    )
                                                }
                                            />
                                        </>
                                    ) : (
                                        <span className="flex-1" />
                                    )}
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        className="size-8"
                                        aria-label={t('common.removeNamed', {
                                            name: rule.name,
                                        })}
                                        onClick={() =>
                                            onChange(
                                                value.filter(
                                                    (_, i) => i !== index,
                                                ),
                                            )
                                        }
                                    >
                                        <X />
                                    </Button>
                                </div>
                                {error && (
                                    <p className="text-sm text-destructive">
                                        {error}
                                    </p>
                                )}
                            </li>
                        );
                    })}
                </ul>
            )}
        </div>
    );
}
