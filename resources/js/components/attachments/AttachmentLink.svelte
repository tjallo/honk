<script lang="ts">
    import type { Snippet } from 'svelte';
    import { show } from '@/routes/attachments';
    import AttachmentViewer from './AttachmentViewer.svelte';

    let {
        attachment,
        class: className = '',
        children,
    }: {
        attachment: App.Modules.Vehicles.Data.AttachmentData;
        class?: string;
        children: Snippet;
    } = $props();

    let viewing = $state(false);
</script>

<!-- PDFs open in their own tab; everything else opens in the app. -->
{#if attachment.kind === 'pdf'}
    <a
        href={show.url(attachment.id)}
        target="_blank"
        rel="noreferrer"
        aria-label={attachment.name}
        class={className}
    >
        {@render children()}
    </a>
{:else}
    <button
        type="button"
        aria-label={attachment.name}
        class={className}
        onclick={() => (viewing = true)}
    >
        {@render children()}
    </button>
{/if}

{#if viewing}
    <AttachmentViewer {attachment} onClose={() => (viewing = false)} />
{/if}
