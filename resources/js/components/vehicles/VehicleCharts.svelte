<script lang="ts">
    import { dateLocale, t } from '@/lib/i18n';
    import { BarChart, LineChart, Points, Spline } from 'layerchart';
    import InfoHint from '@/components/InfoHint.svelte';
    import {
        Card,
        CardContent,
        CardHeader,
        CardTitle,
    } from '@/components/ui/card';
    import { ChartContainer, type ChartConfig } from '@/components/ui/chart';
    import {
        formatDate,
        formatMoney,
        formatNumber,
        formatRate,
        today,
    } from '@/lib/format';
    import { categoryGroups } from './categories';
    import ChartValues from './ChartValues.svelte';

    let {
        stats,
        vehicle,
    }: {
        stats: App.Modules.Vehicles.Data.VehicleStatsData;
        vehicle: App.Modules.Vehicles.Data.VehicleData;
    } = $props();

    const groups = $derived(categoryGroups(stats.costs_by_category));
    // Keys end up in CSS variable names, so category names can't be used.
    const costSeries = $derived(
        groups.map((group, index) => ({
            key: `category${index}`,
            label: group.name,
            color: group.color,
        })),
    );
    const costConfig: ChartConfig = $derived(
        Object.fromEntries(
            costSeries.map(({ key, label, color }) => [key, { label, color }]),
        ),
    );

    /** "Other" names what it holds. */
    function withContents({ label }: { label: string }): string {
        const includes = groups.find((group) => group.name === label)?.includes;

        return includes?.length ? `${label} (${includes.join(', ')})` : label;
    }

    const currentMonth = today().slice(0, 7);

    const months = $derived(
        stats.monthly_costs.map((month) => {
            const cents = groups.map(() => 0);

            for (const cost of month.categories) {
                const index = groups.findIndex(
                    (group) =>
                        group.name === cost.category ||
                        group.includes.includes(cost.category),
                );

                if (index !== -1) {
                    cents[index] += cost.amount_cents;
                }
            }

            const row: Record<string, string | number> = {
                month: new Date(`${month.month}-15`).toLocaleDateString(
                    dateLocale(),
                    { month: 'short', year: '2-digit' },
                ),
                paid: month.paid_cents,
                cost: cents.reduce((sum, value) => sum + value, 0),
                partial:
                    month.month === currentMonth && !vehicle.sold_date ? 1 : 0,
            };
            cents.forEach((value, index) => (row[`category${index}`] = value));

            return row;
        }),
    );
    // The paid line is not part of the stacks, so it has to fit by hand.
    const costAxis = $derived(
        axisTicks(
            Math.max(
                1,
                ...months.map((row) =>
                    Math.max(Number(row.cost), Number(row.paid)),
                ),
            ),
        ),
    );

    /** Round steps up to the first one at or above the largest value. */
    function axisTicks(max: number): number[] {
        const rough = max / 4;
        const magnitude = 10 ** Math.floor(Math.log10(rough));
        const step =
            magnitude *
            ([1, 2, 2.5, 5, 10].find((n) => n * magnitude >= rough) ?? 10);

        return Array.from(
            { length: Math.ceil(max / step) + 1 },
            (_, index) => index * step,
        );
    }

    // Both line charts run from the start of ownership to today.
    const domain = $derived.by(() => {
        const first = [
            ...stats.consumption_series.map((point) => point.date),
            ...stats.price_series.map((point) => point.date),
            ...(vehicle.purchase_date ? [vehicle.purchase_date] : []),
        ].sort()[0];

        return first
            ? [new Date(first), new Date(vehicle.sold_date ?? today())]
            : undefined;
    });

    const consumption = $derived(
        stats.consumption_series.map((point) => ({
            day: new Date(point.date),
            date: point.date,
            litres: point.litres_per_100km,
            average: point.average_3m,
        })),
    );
    const prices = $derived(
        stats.price_series.map((point) => ({
            day: new Date(point.date),
            date: point.date,
            price: point.price_per_litre_cents,
        })),
    );

    // Grey and white: the colours of the cost chart mean categories.
    const perFillUp = 'var(--muted-foreground)';
    const average = 'var(--foreground)';
    const consumptionConfig: ChartConfig = {
        litres: { label: t('Per fill-up'), color: perFillUp },
        average: { label: t('3-month average'), color: average },
    };
    const priceConfig: ChartConfig = {
        price: { label: '€/l', color: average },
    };

    const tick = (date: Date) =>
        date.toLocaleDateString(dateLocale(), { day: 'numeric', month: 'short' });
    const padding = { top: 8, right: 8, bottom: 20, left: 52 };
    const height = 'aspect-auto h-56 w-full';
</script>

{#snippet empty()}
    <p class="text-sm text-muted-foreground">{t('Not enough data yet')}</p>
{/snippet}

<div class="grid grid-cols-1 gap-4 md:grid-cols-2">
    <Card class="min-w-0 gap-3 md:col-span-2">
        <CardHeader>
            <CardTitle class="flex items-center gap-2">
                {t('Monthly cost')}
                <InfoHint
                    title={t('Monthly cost')}
                    text={t("Cost spread over the period each payment covers; the line is what you paid. The current month is faded because it isn't over yet.")}
                />
            </CardTitle>
        </CardHeader>
        <CardContent class="space-y-2">
            {#if months.length < 2}
                {@render empty()}
            {:else}
                <ChartContainer config={costConfig} class={height}>
                    <BarChart
                        data={months}
                        x="month"
                        series={costSeries}
                        seriesLayout="stack"
                        yDomain={[0, costAxis.at(-1) ?? 1]}
                        {padding}
                        props={{
                            xAxis: { tickSpacing: 56 },
                            yAxis: {
                                ticks: costAxis,
                                format: (cents: number) =>
                                    `€ ${formatNumber(cents / 100)}`,
                            },
                            bars: {
                                radius: 0,
                                strokeWidth: 0,
                                opacity: (row: Record<string, number>) =>
                                    row.partial ? 0.4 : 1,
                            },
                        }}
                    >
                        {#snippet aboveMarks()}
                            <Spline
                                y="paid"
                                class="stroke-foreground stroke-2"
                            />
                            <!-- Dots would merge into a blob over many years. -->
                            {#if months.length <= 24}
                                <Points y="paid" r={2.5} class="fill-foreground" />
                            {/if}
                        {/snippet}
                        {#snippet tooltip()}
                            <ChartValues
                                describe={(row: Record<string, string | number>) => ({
                                    title: row.partial
                                        ? t(':month · in progress', { month: row.month })
                                        : String(row.month),
                                    lines: [
                                        ...costSeries
                                            .filter((series) => Number(row[series.key]) !== 0)
                                            .map((series) => ({
                                                label: withContents(series),
                                                value: formatMoney(Number(row[series.key])),
                                                color: series.color,
                                            })),
                                        { label: t('Cost'), value: formatMoney(Number(row.cost)) },
                                        { label: t('Paid'), value: formatMoney(Number(row.paid)) },
                                    ],
                                })}
                            />
                        {/snippet}
                    </BarChart>
                </ChartContainer>
                <ul class="flex flex-wrap gap-x-4 gap-y-1 text-xs">
                    {#each costSeries as series (series.key)}
                        <li class="flex items-center gap-1.5">
                            <span
                                class="size-2.5 rounded-[2px]"
                                style:background={series.color}
                            ></span>
                            {series.label}
                        </li>
                    {/each}
                    <li class="flex items-center gap-1.5">
                        <span class="h-0.5 w-3 bg-foreground"></span>
                        {t('Paid')}
                    </li>
                </ul>
            {/if}
        </CardContent>
    </Card>

    <Card class="min-w-0 gap-3">
        <CardHeader>
            <CardTitle class="flex items-center gap-2">
                {t('Consumption')}
                <InfoHint
                    title={t('Consumption')}
                    text={t('l/100km per full tank, with the average of the three months before each point.')}
                />
            </CardTitle>
        </CardHeader>
        <CardContent>
            {#if consumption.length < 2}
                {@render empty()}
            {:else}
                <ChartContainer config={consumptionConfig} class={height}>
                    <LineChart
                        data={consumption}
                        x="day"
                        xDomain={domain}
                        series={[
                            { key: 'litres', label: t('Per fill-up'), color: 'var(--color-litres)' },
                            { key: 'average', label: t('3-month average'), color: 'var(--color-average)' },
                        ]}
                        points={{ r: 2.5 }}
                        yBaseline={null}
                        yNice
                        {padding}
                        props={{
                            xAxis: { format: tick, tickSpacing: 64 },
                            yAxis: { format: (value: number) => formatNumber(value, 1) },
                            spline: { class: 'stroke-2' },
                        }}
                    >
                        {#snippet tooltip()}
                            <ChartValues
                                describe={(point: (typeof consumption)[number]) => ({
                                    title: formatDate(point.date),
                                    lines: [
                                        { label: 'l/100km', value: formatNumber(point.litres, 1), color: perFillUp },
                                        ...(point.average === null
                                            ? []
                                            : [{ label: t('3-month average'), value: formatNumber(point.average, 1), color: average }]),
                                    ],
                                })}
                            />
                        {/snippet}
                    </LineChart>
                </ChartContainer>
                <ul class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs">
                    <li class="flex items-center gap-1.5">
                        <span class="h-0.5 w-3 bg-muted-foreground"></span>
                        {t('Per fill-up')}
                    </li>
                    <li class="flex items-center gap-1.5">
                        <span class="h-0.5 w-3 bg-foreground"></span>
                        {t('3-month average')}
                    </li>
                </ul>
            {/if}
        </CardContent>
    </Card>

    <Card class="min-w-0 gap-3">
        <CardHeader>
            <CardTitle class="flex items-center gap-2">
                {t('Fuel price')}
                <InfoHint title={t('Fuel price')} text={t('€ per litre at each fill-up.')} />
            </CardTitle>
        </CardHeader>
        <CardContent>
            {#if prices.length < 2}
                {@render empty()}
            {:else}
                <ChartContainer config={priceConfig} class={height}>
                    <LineChart
                        data={prices}
                        x="day"
                        xDomain={domain}
                        series={[{ key: 'price', label: '€/l', color: 'var(--color-price)' }]}
                        points={{ r: 2.5 }}
                        yBaseline={null}
                        yNice
                        {padding}
                        props={{
                            xAxis: { format: tick, tickSpacing: 64 },
                            yAxis: { format: (cents: number) => formatNumber(cents / 100, 2) },
                            spline: { class: 'stroke-2' },
                        }}
                    >
                        {#snippet tooltip()}
                            <ChartValues
                                describe={(point: (typeof prices)[number]) => ({
                                    title: formatDate(point.date),
                                    lines: [{ label: '€/l', value: formatRate(point.price) }],
                                })}
                            />
                        {/snippet}
                    </LineChart>
                </ChartContainer>
            {/if}
        </CardContent>
    </Card>
</div>
