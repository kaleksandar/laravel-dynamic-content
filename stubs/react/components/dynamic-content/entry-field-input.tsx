import { Plus, X } from 'lucide-react';
import { resolveFieldInput } from './fields';
import { t } from './i18n';
import type { CollectionField, EntryValue } from './types';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';

export default function EntryFieldInput({
    field,
    value,
    onChange,
    errors,
}: {
    field: CollectionField;
    value: EntryValue | undefined;
    onChange: (value: EntryValue) => void;
    errors: Record<string, string | undefined>;
}) {
    const { component: Input, handlesMultiple } = resolveFieldInput(field.type);
    const id = `entry-field-${field.handle}`;
    const required = (field.validation ?? []).includes('required');
    const items = Array.isArray(value) ? value : [];

    const messages = Object.entries(errors)
        .filter(
            ([key]) =>
                key === field.handle || key.startsWith(`${field.handle}.`),
        )
        .map(([, message]) => message);

    function setItem(index: number, item: EntryValue): void {
        onChange(items.map((v, i) => (i === index ? String(item ?? '') : v)));
    }

    return (
        <div className="grid gap-2">
            <Label htmlFor={id}>
                {field.name}
                {required && <span className="text-destructive"> *</span>}
            </Label>
            {field.instructions && (
                <p className="-mt-1 text-sm text-muted-foreground">
                    {field.instructions}
                </p>
            )}

            {field.multiple && !handlesMultiple ? (
                <>
                    {items.map((item, index) => (
                        <div key={index} className="flex items-start gap-2">
                            <div className="flex-1">
                                <Input
                                    id={index === 0 ? id : undefined}
                                    field={field}
                                    value={item}
                                    invalid={
                                        !!errors[`${field.handle}.${index}`]
                                    }
                                    onChange={(next) => setItem(index, next)}
                                />
                            </div>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                aria-label={t('entries.removeValue')}
                                onClick={() =>
                                    onChange(
                                        items.filter((_, i) => i !== index),
                                    )
                                }
                            >
                                <X />
                            </Button>
                        </div>
                    ))}
                    <div>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={() => onChange([...items, ''])}
                        >
                            <Plus /> {t('entries.addValue')}
                        </Button>
                    </div>
                </>
            ) : (
                <Input
                    id={id}
                    field={field}
                    value={value}
                    invalid={messages.length > 0}
                    onChange={onChange}
                />
            )}

            {messages.map((message) => (
                <InputError key={message} message={message} />
            ))}
        </div>
    );
}
