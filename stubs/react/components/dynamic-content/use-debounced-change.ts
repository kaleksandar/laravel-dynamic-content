import { useEffect, useEffectEvent, useRef } from 'react';

/** Calls "onChange" when the value has stopped changing, e.g. to search after typing. */
export function useDebouncedChange(
    value: string,
    onChange: (value: string) => void,
    delay = 300,
): void {
    const settled = useRef(value);
    const notify = useEffectEvent(onChange);

    useEffect(() => {
        if (value === settled.current) {
            return;
        }

        const timer = setTimeout(() => {
            settled.current = value;
            notify(value);
        }, delay);

        return () => clearTimeout(timer);
    }, [value, delay]);
}
