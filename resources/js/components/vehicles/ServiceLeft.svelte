<script lang="ts">
    import {
        Tooltip,
        TooltipContent,
        TooltipTrigger,
    } from '@/components/ui/tooltip';
    import { serviceLeft } from './serviceLeft';

    let {
        interval,
    }: { interval: App.Modules.Vehicles.Data.ServiceIntervalData } = $props();

    const left = $derived(serviceLeft(interval));
</script>

<span class="block">
    {#if left.other}
        <Tooltip>
            <TooltipTrigger>
                {#snippet child({ props }: { props: Record<string, unknown> })}
                    <span
                        {...props}
                        class="underline decoration-dotted underline-offset-4"
                    >
                        {left.value}
                    </span>
                {/snippet}
            </TooltipTrigger>
            <TooltipContent>{left.other}</TooltipContent>
        </Tooltip>
    {:else}
        {left.value}
    {/if}
</span>
<span class="block text-xs text-muted-foreground">{left.reason}</span>
