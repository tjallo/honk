import { t, tc } from '@/lib/i18n';
import { formatDate, formatMonthRange, formatNumber } from '@/lib/format';

type Interval = App.Modules.Vehicles.Data.ServiceIntervalData;

function duration(days: number): string {
    const amount = Math.abs(days);

    return amount >= 60
        ? t(':count mo', { count: Math.round(amount / 30.44) })
        : tc(':count day|:count days', amount);
}

/**
 * What is left of the limit that is reached first, why, and the other limit for
 * a tooltip.
 */
export function serviceLeft(interval: Interval): {
    value: string;
    reason: string;
    other: string | null;
} {
    const { remaining_km: km, remaining_days: days } = interval;
    const byKm =
        km === null
            ? null
            : km <= 0
              ? t(':km km over', { km: formatNumber(Math.abs(km)) })
              : `${formatNumber(Math.abs(km))} km`;
    const byTime =
        days === null
            ? null
            : days <= 0
              ? t(':time over', { time: duration(days) })
              : duration(days);

    if (interval.limit === 'distance' && byKm !== null) {
        const estimate =
            interval.estimate_from && interval.estimate_to
                ? `≈ ${formatMonthRange(interval.estimate_from, interval.estimate_to)} · `
                : '';

        return {
            value: byKm,
            reason: `${estimate}${t('by distance')}`,
            other:
                byTime && interval.next_due_date
                    ? t('By time: :left, :date', {
                          left: byTime,
                          date: formatDate(interval.next_due_date),
                      })
                    : null,
        };
    }

    if (interval.limit === 'time' && byTime !== null) {
        const date = interval.next_due_date
            ? `${formatDate(interval.next_due_date)} · `
            : '';

        return {
            value: byTime,
            reason: `${date}${t('by time')}`,
            other: byKm ? t('By distance: :left', { left: byKm }) : null,
        };
    }

    return { value: '–', reason: '', other: null };
}
