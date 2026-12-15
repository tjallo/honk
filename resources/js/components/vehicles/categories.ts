import { t } from '@/lib/i18n';

type Cost = App.Modules.Vehicles.Data.CategoryCostData;

export type CategoryGroup = {
    name: string;
    cents: number;
    /** A CSS colour. */
    color: string;
    /** The categories folded into this group; empty for a category on its own. */
    includes: string[];
};

const COLORS = 8;

/**
 * The categories of the chart and of the lifetime list, biggest first, with
 * their colour. Only when there are more than there are colours are the smallest
 * folded into "Other".
 */
export function categoryGroups(costs: Cost[]): CategoryGroup[] {
    const rows = costs.map((cost) => ({
        name: cost.category,
        cents: cost.amount_cents,
        includes: [] as string[],
    }));

    if (rows.length > COLORS) {
        const own = rows.findIndex((row) => row.name === t('Other'));
        const other = own === -1 ? [] : rows.splice(own, 1);
        const rest = [...rows.splice(COLORS - 1), ...other];

        rows.push({
            name: t('Other'),
            cents: rest.reduce((sum, row) => sum + row.cents, 0),
            includes: rest.map((row) => row.name),
        });
    }

    return rows.map((row, index) => ({
        ...row,
        color: `var(--chart-${index + 1})`,
    }));
}
