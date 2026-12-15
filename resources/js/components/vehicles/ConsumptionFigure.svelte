<script lang="ts">
    import { formatNumber } from '@/lib/format';

    let {
        consumption,
    }: {
        consumption: App.Modules.Vehicles.Data.ConsumptionData | null;
    } = $props();
</script>

{#if consumption}
    <span class="block font-semibold tabular-nums">
        {formatNumber(consumption.litres_per_100km, 1)} l/100km
    </span>
    <span class="block text-xs text-muted-foreground tabular-nums">
        {formatNumber(consumption.km_per_litre, 1)} km/l
    </span>
{:else}
    <span class="text-muted-foreground">–</span>
{/if}
