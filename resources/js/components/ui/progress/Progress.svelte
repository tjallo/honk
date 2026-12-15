<script lang="ts">
    import { cn } from '@/lib/utils';

    let {
        value = 0,
        max = 100,
        class: className = '',
    }: {
        value?: number;
        max?: number;
        class?: string;
    } = $props();

    const percent = $derived(
        max > 0 ? Math.min(100, Math.max(0, (value / max) * 100)) : 0,
    );
</script>

<div
    data-slot="progress"
    role="progressbar"
    aria-valuemin={0}
    aria-valuemax={max}
    aria-valuenow={value}
    class={cn('relative h-2 w-full overflow-hidden rounded-full bg-primary/20', className)}
>
    <div
        class={cn('h-full bg-primary transition-all', percent >= 90 && 'bg-destructive')}
        style:width="{percent}%"
    ></div>
</div>
