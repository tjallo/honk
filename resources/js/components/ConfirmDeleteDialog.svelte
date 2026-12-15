<script lang="ts">
    import { t } from '@/lib/i18n';
    import { Form } from '@inertiajs/svelte';
    import InputError from '@/components/InputError.svelte';
    import { Button } from '@/components/ui/button';
    import {
        Dialog,
        DialogContent,
        DialogDescription,
        DialogFooter,
        DialogTitle,
    } from '@/components/ui/dialog';
    import type { RouteFormDefinition } from '@/wayfinder';

    let {
        title,
        description,
        form,
        onClose,
        confirmLabel = t('Delete'),
    }: {
        title: string;
        description: string;
        form: RouteFormDefinition<'post'>;
        onClose: () => void;
        confirmLabel?: string;
    } = $props();
</script>

<Dialog open onOpenChange={(open) => !open && onClose()}>
    <DialogContent class="mx-4">
        <Form
            {...form}
            class="space-y-4"
            options={{ preserveScroll: true }}
            onSuccess={onClose}
        >
            {#snippet children({ errors, processing })}
                <DialogTitle>{title}</DialogTitle>
                <DialogDescription>{description}</DialogDescription>

                {#each Object.values(errors) as error (error)}
                    <InputError message={error} />
                {/each}

                <DialogFooter class="gap-2">
                    <Button variant="secondary" onclick={onClose}>{t('Cancel')}</Button>
                    <Button
                        type="submit"
                        variant="destructive"
                        disabled={processing}
                    >
                        {confirmLabel}
                    </Button>
                </DialogFooter>
            {/snippet}
        </Form>
    </DialogContent>
</Dialog>
