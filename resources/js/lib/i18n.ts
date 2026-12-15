import { page } from '@inertiajs/svelte';

type Params = Record<string, string | number>;

export function locale(): string {
    return page.props.locale;
}

/** The locale for Intl formatters that spell out words, such as month names. */
export function dateLocale(): string {
    return locale() === 'nl' ? 'nl-NL' : 'en-GB';
}

function lookup(key: string): string {
    const lines = page.props[`translations_${locale()}`] as
        | Record<string, string>
        | undefined;

    return lines?.[key] ?? key;
}

function fill(line: string, params: Params): string {
    return Object.entries(params).reduce(
        (text, [name, value]) =>
            text.replaceAll(`:${name}`, () => String(value)),
        line,
    );
}

/** The English text is the key; lang/nl.json holds the Dutch. */
export function t(key: string, params: Params = {}): string {
    return fill(lookup(key), params);
}

/** A "one|many" line, picked by count. `:count` is filled in. */
export function tc(key: string, count: number, params: Params = {}): string {
    const [one, many] = lookup(key).split('|');

    return fill(count === 1 ? one : (many ?? one), { count, ...params });
}

/** Marks text that is translated later with t(), e.g. in a `<script module>`. */
export function msg(key: string): string {
    return key;
}
