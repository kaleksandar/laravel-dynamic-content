import type { FunctionalComponent } from 'vue';
import { messageParts } from './i18n';
import type { MessageKey } from './i18n';

/** A text with elements in it: every {placeholder} is filled by the slot with that name. */
export const Trans: FunctionalComponent<{ message: MessageKey }> = (
    props,
    { slots },
) =>
    messageParts(props.message).map(({ text, placeholder }) =>
        placeholder ? (slots[placeholder]?.() ?? text) : text,
    );

Trans.props = ['message'];
