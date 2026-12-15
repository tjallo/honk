<script lang="ts">
    import { msg, t } from '@/lib/i18n';
    import type { Snippet } from 'svelte';
    import {
        Tooltip,
        TooltipContent,
        TooltipTrigger,
    } from '@/components/ui/tooltip';

    let { kind, children }: { kind: 'cost' | 'paid'; children: Snippet } =
        $props();

    const texts = {
        cost: msg('Spread over the period each payment covers. A yearly insurance counts 1/12 in each month.'),
        paid: msg('What actually left your account in this period.'),
    };
</script>

<Tooltip>
    <TooltipTrigger>
        {#snippet child({ props }: { props: Record<string, unknown> })}
            <!-- A span, because a summary card is a link and cannot hold a button. -->
            <span {...props} class="underline decoration-dotted underline-offset-4">
                {@render children()}
            </span>
        {/snippet}
    </TooltipTrigger>
    <TooltipContent class="max-w-64">{t(texts[kind])}</TooltipContent>
</Tooltip>
