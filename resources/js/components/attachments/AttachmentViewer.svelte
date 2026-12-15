<script lang="ts">
    import { t } from '@/lib/i18n';
    import { Button } from '@/components/ui/button';
    import {
        Dialog,
        DialogContent,
        DialogTitle,
    } from '@/components/ui/dialog';
    import { show } from '@/routes/attachments';

    let {
        attachment,
        onClose,
    }: {
        attachment: App.Modules.Vehicles.Data.AttachmentData;
        onClose: () => void;
    } = $props();

    const src = $derived(show.url(attachment.id));
    // Most browsers cannot draw these, so they are only offered as a download.
    const viewable = $derived(!/^image\/hei[cf]$/.test(attachment.mime_type));
</script>

<Dialog open onOpenChange={(open) => !open && onClose()}>
    <DialogContent class="mx-4 max-h-[90dvh] max-w-4xl space-y-3 overflow-y-auto">
        <DialogTitle class="break-all">{attachment.name}</DialogTitle>
        {#if attachment.kind === 'image' && viewable}
            <img {src} alt={attachment.name} class="mx-auto max-h-[65dvh]" />
        {:else if attachment.kind === 'video'}
            <!-- svelte-ignore a11y_media_has_caption -->
            <video {src} controls playsinline class="max-h-[65dvh] w-full">
            </video>
        {:else if attachment.kind === 'audio'}
            <audio {src} controls class="w-full"></audio>
        {:else}
            <p class="text-sm text-muted-foreground">
                {t('This browser cannot show this photo. Download it to open it.')}
            </p>
        {/if}
        <div class="flex justify-end gap-2">
            <Button variant="outline" asChild>
                {#snippet children(props)}
                    <a {...props} href="{src}?download=1">{t('Download')}</a>
                {/snippet}
            </Button>
            <Button variant="secondary" onclick={onClose}>{t('Close')}</Button>
        </div>
    </DialogContent>
</Dialog>
