import { Check, ChevronDown, Search, X } from 'lucide-react';
import {
    Fragment,
    useEffect,
    useEffectEvent,
    useId,
    useLayoutEffect,
    useRef,
    useState,
} from 'react';
import type { FocusEvent, KeyboardEvent, ReactNode } from 'react';
import { t } from './i18n';
import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';

/**
 * A searchable list. The starter kit has no combobox, and this needs no extra packages:
 * Combobox is a complete select, useListbox() and ComboboxList are its parts.
 */

export type ComboboxOption = {
    value: string;
    label: string;
    /** Options with the same heading have to follow each other. */
    heading?: string | null;
    /** Shown instead of the label. */
    content?: ReactNode;
};

/** Which option is highlighted, and the keys to move it and pick it from a search box. */
export function useListbox(
    options: ComboboxOption[],
    open: boolean,
    onPick: (option: ComboboxOption) => void,
    onOpenChange: (open: boolean) => void,
) {
    const listId = useId();
    const [active, setActive] = useState(0);
    const index = Math.min(active, options.length - 1);

    const close = useEffectEvent(() => onOpenChange(false));

    // On the window, to come before the dialog that would close as well.
    useEffect(() => {
        if (!open) {
            return;
        }

        const onEscape = (event: globalThis.KeyboardEvent) => {
            if (event.key === 'Escape') {
                event.preventDefault();
                event.stopPropagation();
                close();
            }
        };

        window.addEventListener('keydown', onEscape, true);

        return () => window.removeEventListener('keydown', onEscape, true);
    }, [open]);

    function onKeyDown(event: KeyboardEvent): void {
        if (event.nativeEvent.isComposing) {
            return;
        }

        if (event.key === 'Enter') {
            // Never submit the form from the search box.
            event.preventDefault();

            if (open && options[index]) {
                onPick(options[index]);
            }
        } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();

            if (!open) {
                onOpenChange(true);
            } else if (options.length > 0) {
                const step = event.key === 'ArrowDown' ? 1 : -1;
                setActive((index + step + options.length) % options.length);
            }
        }
    }

    return {
        listId,
        active: index,
        setActive,
        /** For the search box. */
        inputProps: {
            role: 'combobox',
            autoComplete: 'off',
            'aria-autocomplete': 'list',
            'aria-expanded': open,
            'aria-controls': open ? listId : undefined,
            'aria-activedescendant':
                open && index >= 0 ? `${listId}-${index}` : undefined,
            onKeyDown,
        } as const,
    };
}

/** The panel with options, below its (relative) parent, or above it when there is more room. */
export function ComboboxList({
    listId,
    label,
    options,
    selected = [],
    multiple = false,
    active,
    onActive,
    onPick,
    header,
    footer,
    empty,
}: {
    listId: string;
    label: string;
    options: ComboboxOption[];
    selected?: string[];
    multiple?: boolean;
    active: number;
    onActive: (index: number) => void;
    onPick: (option: ComboboxOption) => void;
    header?: ReactNode;
    footer?: ReactNode;
    /** Shown when there are no options. */
    empty: ReactNode;
}) {
    const panel = useRef<HTMLDivElement>(null);
    const [above, setAbove] = useState(false);

    useLayoutEffect(() => {
        const el = panel.current!;
        const area = (
            el.closest('[role="dialog"], main') ?? document.documentElement
        ).getBoundingClientRect();
        const list = el.getBoundingClientRect();
        const anchor = el.parentElement!.getBoundingClientRect();

        if (
            list.bottom > Math.min(area.bottom, window.innerHeight) &&
            anchor.top - list.height > Math.max(area.top, 0)
        ) {
            setAbove(true);
        } else {
            el.scrollIntoView({ block: 'nearest' });
        }
    }, []);

    useEffect(() => {
        document
            .getElementById(`${listId}-${active}`)
            ?.scrollIntoView({ block: 'nearest' });
    }, [listId, active]);

    return (
        <div
            ref={panel}
            className={cn(
                'absolute left-0 z-50 w-full overflow-hidden rounded-md border bg-popover text-popover-foreground shadow-md',
                above ? 'bottom-full mb-1' : 'top-full mt-1',
            )}
        >
            {header}
            <div
                id={listId}
                role="listbox"
                aria-label={label}
                aria-multiselectable={multiple || undefined}
                className="max-h-64 overflow-y-auto p-1"
                // Keep the focus in the search box.
                onMouseDown={(event) => event.preventDefault()}
            >
                {options.length === 0 && (
                    <p className="py-4 text-center text-sm text-muted-foreground">
                        {empty}
                    </p>
                )}
                {options.map((option, index) => {
                    const isSelected = selected.includes(option.value);

                    return (
                        <Fragment key={option.value}>
                            {option.heading &&
                                option.heading !==
                                    options[index - 1]?.heading && (
                                    <div
                                        role="presentation"
                                        className="px-2 py-1.5 text-xs text-muted-foreground"
                                    >
                                        {option.heading}
                                    </div>
                                )}
                            <div
                                id={`${listId}-${index}`}
                                role="option"
                                aria-selected={isSelected}
                                className={cn(
                                    'relative flex w-full cursor-default items-center rounded-sm py-1.5 pr-8 pl-2 text-sm select-none',
                                    index === active &&
                                        'bg-accent text-accent-foreground',
                                )}
                                onMouseMove={() => onActive(index)}
                                onClick={() => onPick(option)}
                            >
                                {option.content ?? (
                                    <span className="truncate">
                                        {option.label}
                                    </span>
                                )}
                                {isSelected && (
                                    <Check className="absolute right-2 size-4 text-muted-foreground" />
                                )}
                            </div>
                        </Fragment>
                    );
                })}
                {footer}
            </div>
        </div>
    );
}

/** True when the focus moved out of the element that handles the blur event. */
export function leaves(event: FocusEvent): boolean {
    return !event.currentTarget.contains(event.relatedTarget);
}

/** A select with a search box, for one or multiple values. */
export default function Combobox({
    id,
    name,
    placeholder,
    multiple,
    invalid,
    options,
    selected,
    labels,
    onChange,
    search,
    onSearch,
    onOpenChange,
    empty,
    footer,
}: {
    id?: string;
    /** Name of the field, for screen readers. */
    name: string;
    placeholder: string;
    multiple: boolean;
    invalid?: boolean;
    /** The options that match the search. */
    options: ComboboxOption[];
    selected: string[];
    /** Labels of the selected values, which don't have to be in the options. */
    labels: string[];
    onChange: (selected: string[]) => void;
    search: string;
    onSearch: (search: string) => void;
    onOpenChange?: (open: boolean) => void;
    empty: ReactNode;
    footer?: ReactNode;
}) {
    const trigger = useRef<HTMLButtonElement>(null);
    const [open, setOpen] = useState(false);

    function toggle(next: boolean): void {
        if (next === open) {
            return;
        }

        setOpen(next);
        onOpenChange?.(next);

        if (next) {
            onSearch('');
            listbox.setActive(0);
        }
    }

    function closeAndFocus(): void {
        toggle(false);
        trigger.current?.focus();
    }

    function pick(option: ComboboxOption): void {
        if (!multiple) {
            onChange([option.value]);
            closeAndFocus();

            return;
        }

        onChange(
            selected.includes(option.value)
                ? selected.filter((value) => value !== option.value)
                : [...selected, option.value],
        );
    }

    const listbox = useListbox(options, open, pick, (next) =>
        next ? toggle(true) : closeAndFocus(),
    );

    return (
        <div
            className="relative w-full"
            onBlur={(event) => {
                if (leaves(event)) {
                    toggle(false);
                }
            }}
        >
            <button
                ref={trigger}
                id={id}
                type="button"
                aria-haspopup="listbox"
                aria-expanded={open}
                aria-label={`${name}: ${labels.join(', ') || placeholder}`}
                aria-invalid={invalid || undefined}
                className={cn(
                    'flex min-h-9 w-full items-center gap-2 rounded-md border border-input bg-transparent py-1.5 pr-9 pl-3 text-left text-sm shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive aria-invalid:ring-destructive/20 dark:bg-input/30 dark:hover:bg-input/50 dark:aria-invalid:ring-destructive/40',
                    selected.length > 0 && 'pr-15',
                )}
                // Keep the focus inside, so a click on the open select closes it once.
                onMouseDown={(event) => event.preventDefault()}
                onClick={() => (open ? closeAndFocus() : toggle(true))}
                onKeyDown={(event) => {
                    if (event.key === 'ArrowDown') {
                        event.preventDefault();
                        toggle(true);
                    }
                }}
            >
                {selected.length === 0 ? (
                    <span className="text-muted-foreground">{placeholder}</span>
                ) : multiple ? (
                    <span className="flex min-w-0 flex-wrap gap-1">
                        {labels.map((label, index) => (
                            <Badge
                                key={selected[index]}
                                variant="secondary"
                                className="max-w-full"
                            >
                                <span className="truncate">{label}</span>
                            </Badge>
                        ))}
                    </span>
                ) : (
                    <span className="truncate">{labels[0]}</span>
                )}
                <ChevronDown className="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-muted-foreground opacity-50" />
            </button>

            {selected.length > 0 && (
                <button
                    type="button"
                    aria-label={t('common.clearNamed', { name })}
                    className="absolute top-1/2 right-8 -translate-y-1/2 rounded-sm p-1 text-muted-foreground outline-none hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    onClick={() => {
                        onChange([]);
                        // This button disappears, so keep focus on the field.
                        closeAndFocus();
                    }}
                >
                    <X className="size-3.5" />
                </button>
            )}

            {open && (
                <ComboboxList
                    listId={listbox.listId}
                    label={name}
                    options={options}
                    selected={selected}
                    multiple={multiple}
                    active={listbox.active}
                    onActive={listbox.setActive}
                    onPick={pick}
                    empty={empty}
                    footer={footer}
                    header={
                        <div className="flex items-center gap-2 border-b px-3">
                            <Search className="size-4 shrink-0 text-muted-foreground" />
                            <input
                                {...listbox.inputProps}
                                autoFocus
                                value={search}
                                aria-label={t('common.searchNamed', { name })}
                                placeholder={t('common.search')}
                                className="h-9 w-full bg-transparent text-sm outline-none placeholder:text-muted-foreground"
                                onChange={(event) => {
                                    onSearch(event.target.value);
                                    listbox.setActive(0);
                                }}
                            />
                        </div>
                    }
                />
            )}
        </div>
    );
}
