import { inputValue } from './types';
import type { FieldInputProps } from './types';
import { Input } from '@/components/ui/input';

export default function StringInput({
    field,
    value,
    onChange,
    id,
    invalid,
}: FieldInputProps) {
    const type = String(field.settings?.input_type ?? 'text');

    return (
        <Input
            id={id}
            type={type}
            step={type === 'number' ? 'any' : undefined}
            value={inputValue(value)}
            aria-invalid={invalid || undefined}
            className={type === 'color' ? 'w-20 p-1' : undefined}
            onChange={(event) => onChange(event.target.value)}
        />
    );
}
