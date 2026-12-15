<script module lang="ts">
    import { msg, t } from '@/lib/i18n';
    import { index } from '@/routes/vehicles';

    export const layout = {
        breadcrumbs: [{ title: msg('Vehicles'), href: index() }],
    };
</script>

<script lang="ts">
    import Plus from '@lucide/svelte/icons/plus';
    import AppHead from '@/components/AppHead.svelte';
    import FormDialog from '@/components/FormDialog.svelte';
    import TextLink from '@/components/TextLink.svelte';
    import VehicleForm from '@/components/vehicles/VehicleForm.svelte';
    import { Button } from '@/components/ui/button';
    import VehicleSummaryCard from '@/components/vehicles/VehicleSummaryCard.svelte';

    let { vehicles, archived }: App.Modules.Vehicles.Data.VehiclesPageData =
        $props();

    let adding = $state(false);
</script>

<AppHead title={archived ? t('Archived vehicles') : t('Vehicles')} />

<div class="flex flex-1 flex-col gap-4 p-4">
    <div class="flex items-center justify-between">
        <h1 class="text-xl font-semibold">
            {archived ? t('Archived vehicles') : t('Vehicles')}
        </h1>
        {#if !archived}
            <Button onclick={() => (adding = true)}>
                <Plus class="size-4" />
                {t('Add vehicle')}
            </Button>
        {/if}
    </div>

    {#if vehicles.length === 0}
        <p class="text-muted-foreground">
            {archived
                ? t('No archived vehicles.')
                : t('No vehicles yet. Add your car or motorcycle to start tracking fuel, maintenance and costs.')}
        </p>
    {/if}

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
        {#each vehicles as summary (summary.vehicle.id)}
            <VehicleSummaryCard {summary} detailed />
        {/each}
    </div>

    <TextLink href={archived ? index() : index({ query: { archived: 1 } })}>
        {archived ? t('Back to active vehicles') : t('Show archived vehicles')}
    </TextLink>
</div>

{#if adding}
    <FormDialog title={t('Add vehicle')} onClose={() => (adding = false)}>
        <VehicleForm vehicle={null} onDone={() => (adding = false)} />
    </FormDialog>
{/if}
