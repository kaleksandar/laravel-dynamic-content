import { t } from '../i18n';
import { inputValue } from './types';
import type { FieldInputProps } from './types';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';

export default function RangeInput({
    field,
    value,
    onChange,
    id,
    invalid,
}: FieldInputProps) {
    const limits = {
        min: Number(field.settings?.min ?? 0),
        max: Number(field.settings?.max ?? 100),
        step: Number(field.settings?.step ?? 1),
    };
    const isEmpty = value == null || value === '';

    return (
        <div className="flex items-center gap-3">
            <input
                id={id}
                type="range"
                {...limits}
                value={isEmpty ? limits.min : inputValue(value)}
                aria-invalid={invalid || undefined}
                className={cn(
                    'h-9 min-w-0 flex-1 cursor-pointer accent-primary',
                    isEmpty && 'opacity-50',
                )}
                onChange={(event) => onChange(Number(event.target.value))}
            />
            {/* Shows the exact value, and can be emptied. */}
            <Input
                type="number"
                {...limits}
                value={inputValue(value)}
                aria-label={t('inputs.fieldValue', { name: field.name })}
                aria-invalid={invalid || undefined}
                className="w-24"
                onChange={(event) =>
                    onChange(
                        event.target.value === ''
                            ? null
                            : Number(event.target.value),
                    )
                }
            />
        </div>
    );
}
