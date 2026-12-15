<script lang="ts">
    import { t } from '@/lib/i18n';
    import { Link } from '@inertiajs/svelte';
    import CostHint from '@/components/CostHint.svelte';
    import DueList from '@/components/DueList.svelte';
    import { Badge } from '@/components/ui/badge';
    import {
        Card,
        CardContent,
        CardHeader,
        CardTitle,
    } from '@/components/ui/card';
    import {
        formatDate,
        formatMoney,
        formatNumber,
        formatPerKm,
    } from '@/lib/format';
    import { thumbnail } from '@/routes/attachments';
    import { show } from '@/routes/vehicles';
    import ConsumptionFigure from './ConsumptionFigure.svelte';

    let {
        summary,
        detailed = false,
    }: {
        summary: App.Modules.Vehicles.Data.VehicleSummaryData;
        detailed?: boolean;
    } = $props();

    const vehicle = $derived(summary.vehicle);
</script>

<Link href={show(vehicle.id)} class="block">
    <Card class="h-full gap-4">
        {#if detailed && vehicle.cover_id !== null}
            <img
                src={thumbnail.url(vehicle.cover_id)}
                alt=""
                class="-mt-6 aspect-[2/1] w-full rounded-t-xl object-cover"
            />
        {/if}
        <CardHeader>
            <div class="flex items-center gap-3">
                {#if !detailed && vehicle.cover_id !== null}
                    <img
                        src={thumbnail.url(vehicle.cover_id)}
                        alt=""
                        class="size-16 shrink-0 rounded-md object-cover"
                    />
                {/if}
                <div class="min-w-0">
                    <CardTitle class="flex flex-wrap items-center gap-2">
                        {vehicle.name}
                        {#if vehicle.sold_date}
                            <Badge variant="secondary">{t('Sold')}</Badge>
                        {/if}
                    </CardTitle>
                    <p class="text-2xl font-semibold tabular-nums">
                        {formatNumber(vehicle.current_odometer_km)} km
                    </p>
                </div>
            </div>
        </CardHeader>
        <CardContent class="space-y-4">
            <dl class="grid grid-cols-2 gap-3 text-sm">
                <div>
                    <dt class="text-muted-foreground">{t('Last consumption')}</dt>
                    <dd>
                        <ConsumptionFigure
                            consumption={summary.last_consumption}
                        />
                    </dd>
                </div>
                {#if detailed}
                    <div>
                        <dt class="text-muted-foreground">{t('3-month average')}</dt>
                        <dd>
                            <ConsumptionFigure
                                consumption={summary.average_consumption}
                            />
                        </dd>
                    </div>
                {/if}
                {#if detailed}
                    <div>
                        <dt class="text-muted-foreground">{t('All-in per km')}</dt>
                        <dd class="font-semibold tabular-nums">
                            {summary.cost_per_km_cents === null
                                ? '–'
                                : formatPerKm(summary.cost_per_km_cents)}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">{t('Range')}</dt>
                        <dd class="font-semibold tabular-nums">
                            {summary.range_km === null
                                ? '–'
                                : `${formatNumber(summary.range_km)} km`}
                        </dd>
                    </div>
                {/if}
                <div>
                    <dt class="text-muted-foreground">
                        <CostHint kind="cost">{t('Cost this year')}</CostHint>
                    </dt>
                    <dd class="font-semibold tabular-nums">
                        {formatMoney(summary.cost_this_year_cents)}
                        {#if summary.paid_this_year_cents !== summary.cost_this_year_cents}
                            <span
                                class="block text-xs font-normal text-muted-foreground"
                            >
                                <CostHint kind="paid">{t('Paid')}</CostHint>
                                {formatMoney(summary.paid_this_year_cents)}
                            </span>
                        {/if}
                    </dd>
                </div>
            </dl>

            {#if detailed && summary.costs_by_category.length > 0}
                <div class="space-y-1 border-t pt-3 text-sm">
                    <p class="text-muted-foreground">{t('This year by category')}</p>
                    <ul class="space-y-1">
                        {#each summary.costs_by_category as cost (cost.category)}
                            <li class="flex justify-between gap-2">
                                <span class="min-w-0 truncate">
                                    {cost.category}
                                </span>
                                <span class="shrink-0 tabular-nums">
                                    {formatMoney(cost.amount_cents)}
                                </span>
                            </li>
                        {/each}
                    </ul>
                </div>
            {/if}

            {#if detailed && summary.due.length > 0}
                <div class="space-y-1 border-t pt-3 text-sm">
                    <p class="text-muted-foreground">{t('Due')}</p>
                    <DueList items={summary.due} />
                </div>
            {/if}

            {#if detailed && summary.upcoming.length > 0}
                <div class="space-y-1 border-t pt-3 text-sm">
                    <p class="text-muted-foreground">{t('Coming up')}</p>
                    <ul class="space-y-1">
                        {#each summary.upcoming as item (item.id)}
                            <li class="flex justify-between gap-2">
                                <span class="min-w-0 truncate">
                                    {formatDate(item.date)}
                                    {item.description}
                                </span>
                                <span class="shrink-0 tabular-nums">
                                    {formatMoney(item.amount_cents)}
                                </span>
                            </li>
                        {/each}
                    </ul>
                </div>
            {/if}
        </CardContent>
    </Card>
</Link>
