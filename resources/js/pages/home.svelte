<script module lang="ts">
    import { msg, t, tc } from '@/lib/i18n';
    import { home } from '@/routes';

    export const layout = {
        breadcrumbs: [
            {
                title: msg('Home'),
                href: home(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import DueList from '@/components/DueList.svelte';
    import TextLink from '@/components/TextLink.svelte';
    import {
        Card,
        CardContent,
        CardHeader,
        CardTitle,
    } from '@/components/ui/card';
    import VehicleSummaryCard from '@/components/vehicles/VehicleSummaryCard.svelte';
    import { formatDate } from '@/lib/format';
    import { index, show } from '@/routes/vehicles';

    let { vehicles, drafts, due }: App.Modules.Vehicles.Data.HomePageData = $props();
</script>

<AppHead title={t('Home')} />

<div class="flex flex-1 flex-col gap-4 p-4">
    {#if drafts.length > 0}
        <Card class="gap-2">
            <CardHeader>
                <CardTitle>{t('To finish')}</CardTitle>
            </CardHeader>
            <CardContent>
                <ul class="divide-y text-sm">
                    {#each drafts as draft (draft.id)}
                        <li>
                            <Link
                                href={show(draft.vehicle_id, {
                                    query: { tab: 'fuel' },
                                })}
                                class="block py-3 hover:underline"
                            >
                                {formatDate(draft.date)} · {draft.vehicle_name} ·
                                {tc(':count photo|:count photos', draft.photo_count)}
                            </Link>
                        </li>
                    {/each}
                </ul>
            </CardContent>
        </Card>
    {/if}

    {#if due.length > 0}
        <Card class="gap-2">
            <CardHeader>
                <CardTitle>{t('Due')}</CardTitle>
            </CardHeader>
            <CardContent class="text-sm">
                <DueList items={due} linked />
            </CardContent>
        </Card>
    {/if}

    <h1 class="text-xl font-semibold">{t('Vehicles')}</h1>

    {#if vehicles.length === 0}
        <Card>
            <CardHeader>
                <CardTitle>{t('Welcome to Honk')}</CardTitle>
            </CardHeader>
            <CardContent class="space-y-3 text-sm">
                <p class="text-muted-foreground">
                    {t('Add your car or motorcycle to log fuel, keep the service history, track costs and get reminders before something is due.')}
                </p>
                <TextLink href={index()}>{t('Add your first vehicle')}</TextLink>
            </CardContent>
        </Card>
    {:else}
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
            {#each vehicles as summary (summary.vehicle.id)}
                <VehicleSummaryCard {summary} />
            {/each}
        </div>
    {/if}
</div>
