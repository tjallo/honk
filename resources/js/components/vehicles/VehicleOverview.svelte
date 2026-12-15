<script lang="ts">
    import { t } from '@/lib/i18n';
    import CostHint from '@/components/CostHint.svelte';
    import InfoHint from '@/components/InfoHint.svelte';
    import { categoryGroups } from './categories';
    import UpNext from './UpNext.svelte';
    import VehicleCharts from './VehicleCharts.svelte';
    import {
        Card,
        CardContent,
        CardHeader,
        CardTitle,
    } from '@/components/ui/card';
    import {
        Table,
        TableBody,
        TableCell,
        TableHead,
        TableHeader,
        TableRow,
    } from '@/components/ui/table';
    import {
        formatMoney,
        formatNumber,
        formatPerKm,
        formatRate,
    } from '@/lib/format';

    let {
        stats,
        vehicle,
        intervals,
        onOpenMaintenance,
    }: {
        stats: App.Modules.Vehicles.Data.VehicleStatsData;
        vehicle: App.Modules.Vehicles.Data.VehicleData;
        intervals: App.Modules.Vehicles.Data.ServiceIntervalData[];
        onOpenMaintenance: () => void;
    } = $props();

    const categories = $derived(categoryGroups(stats.costs_by_category));
    const share = (cents: number) =>
        stats.cost_to_date_cents > 0
            ? (cents / stats.cost_to_date_cents) * 100
            : 0;

    const totals = $derived({
        km: stats.years.reduce((sum, year) => sum + (year.km ?? 0), 0),
        litres: stats.years.reduce((sum, year) => sum + year.litres, 0),
        cost: stats.years.reduce((sum, year) => sum + year.cost_cents, 0),
        paid: stats.years.reduce((sum, year) => sum + year.spend_cents, 0),
    });

    const isSold = $derived(vehicle.sold_date !== null);
    const isProjected = $derived(
        !isSold && stats.days_owned !== null && stats.days_owned < 365,
    );

    const none = '–';

    function show<T>(value: T | null, format: (value: T) => string): string {
        return value === null ? none : format(value);
    }

    const km = (value: number) => `${formatNumber(value)} km`;
    const consumption = (value: number) =>
        `${formatNumber(value, 1)} l/100km`;
    const litres = (value: number) => `${formatNumber(value, 1)} l`;
    const groups = $derived([
        {
            title: t('Distance'),
            description: isProjected
                ? t('Per month and per year are projected from the days owned so far.')
                : null,
            rows: [
                [t('Driven'), km(stats.distance_km)],
                [t('Days owned'), show(stats.days_owned, formatNumber)],
                [t('Per month'), show(stats.km_per_month, km)],
                [
                    isProjected ? t('Per year (projected)') : t('Per year'),
                    show(stats.km_per_year, km),
                ],
            ],
        },
        {
            title: t('Fuel'),
            description: t('Range is tank size ÷ 3-month average consumption.'),
            rows: [
                [t('Fill-ups'), formatNumber(stats.fill_up_count)],
                [t('Total litres'), litres(stats.total_litres)],
                [
                    t('Consumption'),
                    show(stats.consumption, (value) =>
                        consumption(value.litres_per_100km),
                    ),
                ],
                [
                    t('km per litre'),
                    show(stats.consumption, (value) =>
                        `${formatNumber(value.km_per_litre, 1)} km/l`,
                    ),
                ],
                [t('Best'), show(stats.best_litres_per_100km, consumption)],
                [t('Worst'), show(stats.worst_litres_per_100km, consumption)],
                [
                    t('Average between fill-ups'),
                    show(stats.average_km_between_fill_ups, km),
                ],
                [t('Range on a full tank'), show(stats.range_km, km)],
                [t('Average €/l'), show(stats.price_per_litre_cents, formatRate)],
                [
                    t('Cheapest €/l'),
                    show(stats.cheapest_price_per_litre_cents, formatRate),
                ],
                [
                    t('Dearest €/l'),
                    show(stats.dearest_price_per_litre_cents, formatRate),
                ],
            ],
        },
        {
            title: t('Cost'),
            description:
                t('All-in counts every expense. Running leaves out categories marked Fixed (set on the Categories page). Cost is spread over the period a payment covers, up to this month; Paid is what has left your account, including what is paid ahead.'),
            headline: {
                label: t('Cost to date'),
                value: formatMoney(stats.cost_to_date_cents),
                note: t('Paid :amount', {
                    amount: formatMoney(stats.total_spend_cents),
                }),
            },
            rows: [
                [t('All-in per km'), show(stats.cost_per_km_cents, formatPerKm)],
                [t('Fuel per km'), show(stats.fuel_cost_per_km_cents, formatPerKm)],
                [
                    t('Running per km'),
                    show(stats.running_cost_per_km_cents, formatPerKm),
                ],
                [t('Per month'), show(stats.cost_per_month_cents, formatMoney)],
            ],
        },
        {
            title: t('Total cost of ownership'),
            description: isSold
                ? t('Purchase plus cost, minus what it sold for.')
                : vehicle.estimated_value_cents === null
                  ? t('Includes the full purchase price, so per km and per month drop the longer you own it. Set an estimated value on the vehicle to count only the loss in value.')
                  : t('Counts the purchase price minus the estimated value on the vehicle, plus cost.'),
            rows: [
                [
                    isSold
                        ? t('Purchase + cost − sale')
                        : vehicle.estimated_value_cents === null
                          ? t('Purchase + cost')
                          : t('Purchase + cost − value'),
                    show(stats.ownership_cost_cents, formatMoney),
                ],
                [t('Per km'), show(stats.ownership_cost_per_km_cents, formatPerKm)],
                [
                    t('Per month'),
                    show(stats.ownership_cost_per_month_cents, formatMoney),
                ],
            ],
        },
    ]);
</script>

<div class="space-y-4">
    <UpNext {intervals} onOpen={onOpenMaintenance} />

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
        {#each groups as group (group.title)}
            <Card class="gap-3">
                <CardHeader>
                    <CardTitle class="flex items-center gap-2">
                        {group.title}
                        {#if group.description !== null}
                            <InfoHint
                                title={group.title}
                                text={group.description}
                            />
                        {/if}
                    </CardTitle>
                </CardHeader>
                <CardContent class="space-y-3">
                    {#if group.headline}
                        <div>
                            <p class="text-sm text-muted-foreground">
                                {group.headline.label}
                            </p>
                            <p class="text-2xl font-semibold tabular-nums">
                                {group.headline.value}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                {group.headline.note}
                            </p>
                        </div>
                    {/if}
                    <dl class="space-y-1 text-sm">
                        {#each group.rows as [label, value] (label)}
                            <div class="flex justify-between gap-2">
                                <dt class="text-muted-foreground">{label}</dt>
                                <dd
                                    class="text-right font-medium whitespace-nowrap tabular-nums"
                                >
                                    {value}
                                </dd>
                            </div>
                        {/each}
                    </dl>
                </CardContent>
            </Card>
        {/each}
    </div>

    <VehicleCharts {stats} {vehicle} />

    {#if categories.length > 0}
        <Card class="gap-3">
            <CardHeader>
                <CardTitle class="flex items-center gap-2">
                    {t('Lifetime cost by category')}
                    <InfoHint
                        title={t('Lifetime cost by category')}
                        text={t('Cost to date, with payments spread over the period they cover.')}
                    />
                </CardTitle>
            </CardHeader>
            <CardContent>
                <ul class="space-y-2 text-sm">
                    {#each categories as category (category.name)}
                        <li
                            class="grid grid-cols-[1fr_auto_auto] items-center gap-x-3 gap-y-1 md:grid-cols-[12rem_1fr_3rem_6rem]"
                        >
                            <span
                                class="truncate"
                                title={category.includes.join(', ')}
                            >
                                {category.name}
                            </span>
                            <span
                                class="order-last col-span-3 h-1.5 overflow-hidden rounded-full bg-muted md:order-none md:col-span-1"
                            >
                                <span
                                    class="block h-full rounded-full"
                                    style:width="{share(category.cents)}%"
                                    style:background={category.color}
                                ></span>
                            </span>
                            <span
                                class="text-right text-muted-foreground tabular-nums"
                            >
                                {formatNumber(share(category.cents))}%
                            </span>
                            <span class="text-right tabular-nums">
                                {formatMoney(category.cents)}
                            </span>
                        </li>
                    {/each}
                </ul>
            </CardContent>
        </Card>
    {/if}

    {#if stats.years.length > 0}
        <Card class="gap-3">
            <CardHeader>
                <CardTitle class="flex items-center gap-2">
                    {t('Per year')}
                    <InfoHint
                        title={t('Per year')}
                        text={t('Cost is spread over the period a payment covers, up to this month; Paid is when you paid it. Per km uses Cost.')}
                    />
                </CardTitle>
            </CardHeader>
            <CardContent class="overflow-x-auto">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>{t('Year')}</TableHead>
                        <TableHead class="text-right">km</TableHead>
                        <TableHead class="hidden text-right md:table-cell">{t('Litres')}</TableHead>
                        <TableHead class="hidden text-right md:table-cell">l/100km</TableHead>
                        <TableHead class="text-right">
                            <CostHint kind="cost">{t('Cost')}</CostHint>
                        </TableHead>
                        <TableHead class="hidden text-right md:table-cell">
                            <CostHint kind="paid">{t('Paid')}</CostHint>
                        </TableHead>
                        <TableHead class="text-right">{t('Per km')}</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {#each stats.years as year (year.year)}
                        <TableRow>
                            <TableCell>{year.year}</TableCell>
                            <TableCell class="text-right tabular-nums">
                                {show(year.km, formatNumber)}
                            </TableCell>
                            <TableCell class="hidden text-right tabular-nums md:table-cell">
                                {formatNumber(year.litres, 1)}
                            </TableCell>
                            <TableCell class="hidden text-right tabular-nums md:table-cell">
                                {show(year.litres_per_100km, (value) =>
                                    formatNumber(value, 1),
                                )}
                            </TableCell>
                            <TableCell class="text-right tabular-nums">
                                {formatMoney(year.cost_cents)}
                                {#if year.spend_cents !== year.cost_cents}
                                    <span
                                        class="block text-xs text-muted-foreground md:hidden"
                                    >
                                        {t('Paid :amount', {
                                            amount: formatMoney(year.spend_cents),
                                        })}
                                    </span>
                                {/if}
                            </TableCell>
                            <TableCell
                                class="hidden text-right text-muted-foreground tabular-nums md:table-cell"
                            >
                                {formatMoney(year.spend_cents)}
                            </TableCell>
                            <TableCell class="text-right tabular-nums">
                                {show(year.cost_per_km_cents, formatPerKm)}
                            </TableCell>
                        </TableRow>
                    {/each}
                    {#if stats.years.length > 1}
                        <TableRow class="font-medium">
                            <TableCell>{t('Total')}</TableCell>
                            <TableCell class="text-right tabular-nums">
                                {formatNumber(totals.km)}
                            </TableCell>
                            <TableCell class="hidden text-right tabular-nums md:table-cell">
                                {formatNumber(totals.litres, 1)}
                            </TableCell>
                            <TableCell class="hidden text-right tabular-nums md:table-cell">
                                {show(stats.consumption, (value) =>
                                    formatNumber(value.litres_per_100km, 1),
                                )}
                            </TableCell>
                            <TableCell class="text-right tabular-nums">
                                {formatMoney(totals.cost)}
                            </TableCell>
                            <TableCell
                                class="hidden text-right text-muted-foreground tabular-nums md:table-cell"
                            >
                                {formatMoney(totals.paid)}
                            </TableCell>
                            <TableCell class="text-right tabular-nums">
                                {show(stats.cost_per_km_cents, formatPerKm)}
                            </TableCell>
                        </TableRow>
                    {/if}
                </TableBody>
            </Table>
            </CardContent>
        </Card>
    {/if}
</div>
