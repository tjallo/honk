import { page } from '@inertiajs/svelte';
import { dateLocale, t, tc } from '@/lib/i18n';

/** The user's currency; only the symbol changes, numbers keep their Dutch layout. */
function currency(): string {
    return page.props.auth.user?.currency ?? 'EUR';
}

const formatters = new Map<string, Intl.NumberFormat>();

function currencyFormat(
    code: string,
    digits: number | null,
): Intl.NumberFormat {
    const key = `${code}:${digits}`;
    let format = formatters.get(key);

    if (!format) {
        format = new Intl.NumberFormat('nl-NL', {
            style: 'currency',
            currency: code,
            ...(digits === null
                ? {}
                : {
                      minimumFractionDigits: digits,
                      maximumFractionDigits: digits,
                  }),
        });
        formatters.set(key, format);
    }

    return format;
}

export function formatMoney(cents: number): string {
    return currencyFormat(currency(), null).format(cents / 100);
}

/** A rate in cents, e.g. per litre or per km: 209,9 -> "€ 2,099". */
export function formatRate(cents: number): string {
    return currencyFormat(currency(), 3).format(cents / 100);
}

export function formatNumber(value: number, decimals = 0): string {
    return value.toLocaleString('nl-NL', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
    });
}

/** Cents as the text a user would type, e.g. 1250 -> "12,50". */
export function centsToInput(cents: number): string {
    return `${Math.trunc(cents / 100)},${String(Math.abs(cents % 100)).padStart(2, '0')}`;
}

/** "2026-03-14" -> "14-03-2026", without going through a timezone. */
export function formatDate(date: string): string {
    return date.split('-').reverse().join('-');
}

export function today(): string {
    return new Date().toLocaleDateString('sv-SE');
}

/** The last day of `months` months starting on `from`, without going through a timezone. */
export function periodEnd(from: string, months: number): string {
    const [year, month, day] = from.split('-').map(Number);
    const daysInTarget = new Date(
        Date.UTC(year, month - 1 + months + 1, 0),
    ).getUTCDate();

    return new Date(
        Date.UTC(year, month - 1 + months, Math.min(day, daysInTarget) - 1),
    )
        .toISOString()
        .slice(0, 10);
}

/** "Apr 2027", "Apr–Jun 2027" or "Dec 2026–Feb 2027" from two dates. */
export function formatMonthRange(from: string, to: string): string {
    const month = new Intl.DateTimeFormat(dateLocale(), {
        month: 'short',
        timeZone: 'UTC',
    });
    const name = (date: string) => month.format(new Date(date));
    const year = (date: string) => date.slice(0, 4);

    if (from.slice(0, 7) === to.slice(0, 7)) {
        return `${name(from)} ${year(from)}`;
    }

    return year(from) === year(to)
        ? `${name(from)}–${name(to)} ${year(to)}`
        : `${name(from)} ${year(from)}–${name(to)} ${year(to)}`;
}

/** "today", "in 23 days" or "3 days ago". */
export function formatDaysLeft(days: number): string {
    if (days === 0) {
        return t('today');
    }

    const time = tc(':count day|:count days', Math.abs(days), {
        count: formatNumber(Math.abs(days)),
    });

    return days > 0 ? t('in :time', { time }) : t(':time ago', { time });
}

export function formatBytes(bytes: number): string {
    const units = ['B', 'kB', 'MB', 'GB'];
    const unit = Math.min(
        units.length - 1,
        Math.floor(Math.log(Math.max(1, bytes)) / Math.log(1024)),
    );

    return `${formatNumber(bytes / 1024 ** unit, unit < 2 ? 0 : 1)} ${units[unit]}`;
}

/** A cost per km, in cents so it can't be read as thousands: 25,2 -> "25,2 ct/km". */
export function formatPerKm(cents: number): string {
    return `${cents.toLocaleString('nl-NL', { maximumFractionDigits: 1 })} ct/km`;
}
