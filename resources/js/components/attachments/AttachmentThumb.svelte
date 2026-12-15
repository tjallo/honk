<script lang="ts">
    import { thumbnail } from '@/routes/attachments';
    import AttachmentIcon from './AttachmentIcon.svelte';

    let {
        attachment,
        class: className = 'size-10',
    }: {
        attachment: App.Modules.Vehicles.Data.AttachmentData;
        class?: string;
    } = $props();
</script>

{#if attachment.has_thumbnail}
    <img
        src={thumbnail.url(attachment.id)}
        alt=""
        loading="lazy"
        class="{className} shrink-0 rounded-md object-cover"
    />
{:else}
    <span
        class="{className} flex shrink-0 items-center justify-center rounded-md bg-muted"
    >
        <AttachmentIcon kind={attachment.kind} />
    </span>
{/if}
