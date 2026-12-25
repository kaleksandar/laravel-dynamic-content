import type { FieldInputProps } from './types';
import { Checkbox } from '@/components/ui/checkbox';

export default function CheckboxesInput({
    field,
    value,
    onChange,
    id,
    invalid,
}: FieldInputProps) {
    const options = field.options ?? [];
    const selected = Array.isArray(value) ? value : [];

    function toggle(option: string, checked: boolean): void {
        // Keep the order of the options.
        onChange(
            options
                .map((o) => o.value)
                .filter((o) => (o === option ? checked : selected.includes(o))),
        );
    }

    return (
        <div
            id={id}
            role="group"
            aria-label={field.name}
            className="grid gap-2"
        >
            {options.map((option) => (
                <label
                    key={option.value}
                    className="flex w-fit items-center gap-2 text-sm"
                >
                    <Checkbox
                        checked={selected.includes(option.value)}
                        aria-invalid={invalid || undefined}
                        onCheckedChange={(checked) =>
                            toggle(option.value, checked === true)
                        }
                    />
                    {option.label}
                </label>
            ))}
        </div>
    );
}
