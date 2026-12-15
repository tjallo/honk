<script lang="ts">
    import type { Snippet } from 'svelte';
    import {
        Dialog,
        DialogContent,
        DialogTitle,
    } from '@/components/ui/dialog';

    let {
        title,
        onClose,
        children,
    }: {
        title: string;
        onClose: () => void;
        children: Snippet;
    } = $props();
</script>

<Dialog open onOpenChange={(open) => !open && onClose()}>
    <DialogContent class="mx-4 max-h-[90dvh] space-y-4 overflow-y-auto">
        <DialogTitle>{title}</DialogTitle>
        {@render children()}
    </DialogContent>
</Dialog>
