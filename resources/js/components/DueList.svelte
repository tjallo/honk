<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import StatusBadge from '@/components/StatusBadge.svelte';

    let {
        items,
        linked = false,
    }: {
        items: App.Modules.Vehicles.Data.DueItemData[];
        /** Off inside a card that is already a link; the vehicle is then left out too. */
        linked?: boolean;
    } = $props();
</script>

{#snippet row(item: App.Modules.Vehicles.Data.DueItemData)}
    <span class="min-w-0">
        <span class="block truncate">{item.title}</span>
        <span class="block text-muted-foreground">
            {linked && item.vehicle_name
                ? `${item.vehicle_name} · `
                : ''}{item.detail}
        </span>
    </span>
    <StatusBadge status={item.status} />
{/snippet}

<ul class={linked ? 'divide-y' : 'space-y-2'}>
    {#each items as item, index (index)}
        <li>
            {#if linked}
                <Link
                    href={item.url}
                    class="flex items-center justify-between gap-2 py-3 hover:underline"
                >
                    {@render row(item)}
                </Link>
            {:else}
                <div class="flex items-center justify-between gap-2">
                    {@render row(item)}
                </div>
            {/if}
        </li>
    {/each}
</ul>
