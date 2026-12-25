import { Fragment } from 'react';
import type { ReactNode } from 'react';
import { messageParts } from './i18n';
import type { MessageKey } from './i18n';

/** A text with elements in it: every {placeholder} is filled by the value with that name. */
export function Trans({
    message,
    values,
}: {
    message: MessageKey;
    values: Record<string, ReactNode>;
}) {
    return messageParts(message).map(({ text, placeholder }, index) => (
        <Fragment key={index}>
            {placeholder ? (values[placeholder] ?? text) : text}
        </Fragment>
    ));
}
