<script lang="ts">
    import { t, tc } from '@/lib/i18n';
    import { page } from '@inertiajs/svelte';
    import Paperclip from '@lucide/svelte/icons/paperclip';
    import FormDialog from '@/components/FormDialog.svelte';
    import { Button } from '@/components/ui/button';
    import type { UploadTarget } from '@/lib/uploads';
    import AttachmentArea from './AttachmentArea.svelte';

    let {
        target,
        attachments,
    }: {
        target: UploadTarget;
        attachments: App.Modules.Vehicles.Data.AttachmentData[];
    } = $props();

    let open = $state(false);
    const label = $derived(
        attachments.length === 0
            ? t('Add files')
            : tc(':count file|:count files', attachments.length),
    );
</script>

{#if page.props.uploadsEnabled || attachments.length > 0}
    <span data-record="{target.type}-{target.id}">
        <Button
            variant="ghost"
            size={attachments.length > 0 ? 'sm' : 'icon'}
            class={attachments.length === 0
                ? 'text-muted-foreground/50 hover:text-foreground'
                : ''}
            aria-label={label}
            title={label}
            onclick={() => (open = true)}
        >
            <Paperclip class="size-4" />
            {#if attachments.length > 0}{attachments.length}{/if}
        </Button>
    </span>
{/if}

{#if open}
    <FormDialog title={t('Files')} onClose={() => (open = false)}>
        <AttachmentArea {target} {attachments} />
    </FormDialog>
{/if}
