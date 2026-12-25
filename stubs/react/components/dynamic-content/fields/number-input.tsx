import { inputValue } from './types';
import type { FieldInputProps } from './types';
import { Input } from '@/components/ui/input';

export default function NumberInput({
    field,
    value,
    onChange,
    id,
    invalid,
}: FieldInputProps) {
    return (
        <Input
            id={id}
            type="number"
            step={field.type === 'integer' ? 1 : 'any'}
            value={inputValue(value)}
            aria-invalid={invalid || undefined}
            onChange={(event) =>
                onChange(
                    event.target.value === ''
                        ? null
                        : Number(event.target.value),
                )
            }
        />
    );
}
