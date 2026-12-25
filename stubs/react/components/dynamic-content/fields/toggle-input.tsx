import type { FieldInputProps } from './types';

export default function ToggleInput({
    value,
    onChange,
    id,
    invalid,
}: FieldInputProps) {
    const state = value ? 'checked' : 'unchecked';

    return (
        <button
            id={id}
            type="button"
            role="switch"
            aria-checked={!!value}
            aria-invalid={invalid || undefined}
            data-state={state}
            className="inline-flex h-5 w-9 shrink-0 items-center rounded-full border border-transparent shadow-xs transition-colors outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive data-[state=checked]:bg-primary data-[state=unchecked]:bg-input dark:data-[state=unchecked]:bg-input/80"
            onClick={() => onChange(!value)}
        >
            <span
                data-state={state}
                className="pointer-events-none block size-4 rounded-full bg-background transition-transform data-[state=checked]:translate-x-[calc(100%+1px)] data-[state=unchecked]:translate-x-px dark:data-[state=checked]:bg-primary-foreground dark:data-[state=unchecked]:bg-foreground"
            />
        </button>
    );
}
