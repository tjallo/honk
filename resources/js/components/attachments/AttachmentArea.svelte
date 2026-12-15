<script lang="ts">
    import { page } from '@inertiajs/svelte';
    import { formatBytes } from '@/lib/format';
    import type { UploadTarget } from '@/lib/uploads';
    import AttachmentLink from './AttachmentLink.svelte';
    import AttachmentThumb from './AttachmentThumb.svelte';
    import DeleteAttachment from './DeleteAttachment.svelte';
    import UploadButtons from './UploadButtons.svelte';

    let {
        target,
        attachments,
    }: {
        target: UploadTarget;
        attachments: App.Modules.Vehicles.Data.AttachmentData[];
    } = $props();
</script>

<div class="space-y-3">
    {#if attachments.length > 0}
        <ul class="space-y-1">
            {#each attachments as attachment (attachment.id)}
                <li class="flex items-center gap-2 text-sm">
                    <AttachmentThumb {attachment} />
                    <AttachmentLink
                        {attachment}
                        class="min-w-0 flex-1 truncate text-left underline"
                    >
                        {attachment.name}
                    </AttachmentLink>
                    <span class="shrink-0 text-muted-foreground">
                        {formatBytes(attachment.size_bytes)}
                    </span>
                    <DeleteAttachment {attachment} />
                </li>
            {/each}
        </ul>
    {/if}

    {#if page.props.uploadsEnabled}
        <UploadButtons {target} />
    {/if}
</div>
