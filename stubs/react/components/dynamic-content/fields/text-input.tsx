import Textarea from '../textarea';
import { inputValue } from './types';
import type { FieldInputProps } from './types';

export default function TextInput({
    value,
    onChange,
    id,
    invalid,
}: FieldInputProps) {
    return (
        <Textarea
            id={id}
            value={inputValue(value)}
            rows={4}
            aria-invalid={invalid || undefined}
            onChange={(event) => onChange(event.target.value)}
        />
    );
}
