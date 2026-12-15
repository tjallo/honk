<script lang="ts">
    import { t } from '@/lib/i18n';
    import StatusBadge from '@/components/StatusBadge.svelte';
    import {
        Card,
        CardContent,
        CardHeader,
        CardTitle,
    } from '@/components/ui/card';
    import { serviceLeft } from './serviceLeft';

    let {
        intervals,
        onOpen,
    }: {
        /** Most urgent first. */
        intervals: App.Modules.Vehicles.Data.ServiceIntervalData[];
        onOpen: () => void;
    } = $props();

    const next = $derived(
        intervals.filter((item) => item.status !== 'never').slice(0, 3),
    );
</script>

{#if next.length > 0}
    <Card class="gap-2">
        <CardHeader>
            <CardTitle>{t('Up next')}</CardTitle>
        </CardHeader>
        <CardContent>
            <ul class="divide-y text-sm">
                {#each next as item (item.id)}
                    {@const left = serviceLeft(item)}
                    <li>
                        <button
                            type="button"
                            class="flex w-full cursor-pointer items-center gap-3 py-2 text-left hover:bg-muted"
                            onclick={onOpen}
                        >
                            <span class="min-w-0 flex-1 truncate font-medium">
                                {item.name}
                            </span>
                            <span class="shrink-0 text-right tabular-nums">
                                <span class="block">{left.value}</span>
                                <span
                                    class="block text-xs text-muted-foreground"
                                >
                                    {left.reason}
                                </span>
                            </span>
                            <StatusBadge status={item.status} />
                        </button>
                    </li>
                {/each}
            </ul>
        </CardContent>
    </Card>
{/if}
