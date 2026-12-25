import { useId } from 'react';
import { t } from '../i18n';
import type { FieldInputProps } from './types';
import { Button } from '@/components/ui/button';

export default function RadioInput({
    field,
    value,
    onChange,
    id,
    invalid,
}: FieldInputProps) {
    const name = useId();
    const canClear = !!value && !field.validation?.includes('required');

    return (
        <div>
            <div
                id={id}
                role="radiogroup"
                aria-label={field.name}
                className="grid gap-2"
            >
                {(field.options ?? []).map((option) => (
                    <label
                        key={option.value}
                        className="flex w-fit items-center gap-2 text-sm"
                    >
                        <input
                            type="radio"
                            name={name}
                            value={option.value}
                            checked={value === option.value}
                            aria-invalid={invalid || undefined}
                            className="size-4 shrink-0 rounded-full accent-primary outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                            onChange={() => onChange(option.value)}
                        />
                        {option.label}
                    </label>
                ))}
            </div>
            {canClear && (
                <Button
                    type="button"
                    variant="link"
                    size="sm"
                    className="h-auto px-0 pt-2 text-muted-foreground"
                    aria-label={t('common.clearNamed', { name: field.name })}
                    onClick={() => onChange(null)}
                >
                    {t('common.clear')}
                </Button>
            )}
        </div>
    );
}
