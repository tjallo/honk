<script lang="ts" generics="T">
    import { Tooltip } from 'layerchart';

    let {
        describe,
    }: {
        /** The heading and lines shown for the hovered data point. */
        describe: (data: T) => {
            title: string;
            lines: { label: string; value: string; color?: string }[];
        };
    } = $props();
</script>

<Tooltip.Root variant="none">
    {#snippet children({ data })}
        {@const shown = describe(data as T)}
        <div
            class="grid min-w-32 gap-1.5 rounded-lg border bg-background px-2.5 py-1.5 text-xs shadow-xl"
        >
            <div class="font-medium">{shown.title}</div>
            {#each shown.lines as line (line.label)}
                <div class="flex items-center gap-2">
                    {#if line.color}
                        <span
                            class="size-2.5 shrink-0 rounded-[2px]"
                            style:background={line.color}
                        ></span>
                    {/if}
                    <span class="text-muted-foreground">{line.label}</span>
                    <span class="ml-auto pl-2 font-medium tabular-nums">
                        {line.value}
                    </span>
                </div>
            {/each}
        </div>
    {/snippet}
</Tooltip.Root>
