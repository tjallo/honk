<script lang="ts">
    import Ellipsis from '@lucide/svelte/icons/ellipsis';
    import type { Component } from 'svelte';
    import { Button } from '@/components/ui/button';
    import {
        Popover,
        PopoverContent,
        PopoverTrigger,
    } from '@/components/ui/popover';

    let {
        label,
        items,
    }: {
        label: string;
        items: {
            label: string;
            icon: Component<{ class?: string }>;
            onSelect: () => void;
            destructive?: boolean;
        }[];
    } = $props();

    let open = $state(false);
</script>

<!-- A popover: the dropdown menu is clipped by a table's scroll box. -->
<Popover bind:open>
    <PopoverTrigger>
        {#snippet child({ props }: { props: Record<string, unknown> })}
            <Button {...props} variant="ghost" size="icon" aria-label={label}>
                <Ellipsis class="size-4" />
            </Button>
        {/snippet}
    </PopoverTrigger>
    <PopoverContent
        align="end"
        collisionPadding={8}
        class="w-44 gap-0 p-1 font-normal"
    >
        {#each items as item (item.label)}
            <Button
                variant="ghost"
                class="justify-start {item.destructive
                    ? 'text-destructive'
                    : ''}"
                onclick={() => {
                    open = false;
                    item.onSelect();
                }}
            >
                <item.icon class="size-4" />
                {item.label}
            </Button>
        {/each}
    </PopoverContent>
</Popover>
