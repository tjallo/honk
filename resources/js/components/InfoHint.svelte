<script lang="ts">
    import { t } from '@/lib/i18n';
    import Info from '@lucide/svelte/icons/info';
    import {
        Popover,
        PopoverContent,
        PopoverTrigger,
    } from '@/components/ui/popover';

    let { title, text }: { title: string; text: string } = $props();
</script>

<!-- A popover rather than a tooltip, so it also opens with a tap. -->
<Popover>
    <PopoverTrigger
        class="inline-flex shrink-0 cursor-pointer rounded-full text-muted-foreground hover:text-foreground"
        aria-label={t('About :title', { title })}
    >
        <Info class="size-4" />
    </PopoverTrigger>
    <PopoverContent collisionPadding={8} class="w-64 font-normal">{text}</PopoverContent>
</Popover>
