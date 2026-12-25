import en from './lang/en';

/** One text per plural category the language uses. "other" is always needed. */
type Plural = Partial<Record<Intl.LDMLPluralRule, string>> & { other: string };

type Texts<T> = {
    [K in keyof T]: T[K] extends string
        ? string
        : T[K] extends { other: string }
          ? Plural
          : Texts<T[K]>;
};

type Keys<T> = {
    [K in keyof T & string]: T[K] extends string | { other: string }
        ? K
        : `${K}.${Keys<T[K]>}`;
}[keyof T & string];

/** What a language file has to contain. */
export type Messages = Texts<typeof en>;
export type MessageKey = Keys<typeof en>;

/** To add a language, copy lang/en.ts, translate it and add it here. */
const languages: Record<string, Messages> = { en };

/** The language of the page: <html lang="…">, which Laravel sets to the app's locale. */
function language(): string {
    const lang =
        typeof document === 'undefined' ? '' : document.documentElement.lang;

    return [lang, lang.split('-')[0]].find((code) => code in languages) ?? 'en';
}

function message(key: MessageKey, count?: number | string): string {
    const lang = language();
    const text = key
        .split('.')
        .reduce<unknown>(
            (texts, part) => (texts as Record<string, unknown>)[part],
            languages[lang],
        ) as string | Plural;

    if (typeof text === 'string') {
        return text;
    }

    return text[new Intl.PluralRules(lang).select(Number(count))] ?? text.other;
}

/** The text for a key, e.g. t('entries.count', { count: 3 }). "count" also picks the plural form. */
export function t(
    key: MessageKey,
    values: Record<string, string | number | null | undefined> = {},
): string {
    return message(key, values.count ?? undefined).replace(
        /\{(\w+)\}/g,
        (placeholder, name: string) =>
            name in values ? String(values[name] ?? '') : placeholder,
    );
}

/** A text split at its {placeholders}, for <Trans>, which puts elements in their place. */
export function messageParts(
    key: MessageKey,
): { text: string; placeholder?: string }[] {
    return message(key)
        .split(/(\{\w+\})/)
        .map((text) =>
            /^\{\w+\}$/.test(text)
                ? { text, placeholder: text.slice(1, -1) }
                : { text },
        );
}
