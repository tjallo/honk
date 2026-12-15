<script lang="ts">
    import FileText from '@lucide/svelte/icons/file-text';
    import Image from '@lucide/svelte/icons/image';
    import Music from '@lucide/svelte/icons/music';
    import Video from '@lucide/svelte/icons/video';

    let {
        kind,
        class: className = 'size-5',
    }: {
        kind: App.Modules.Vehicles.Enums.AttachmentKind;
        class?: string;
    } = $props();

    const Icon = $derived(
        { image: Image, video: Video, audio: Music, pdf: FileText }[kind],
    );
</script>

<Icon class="{className} shrink-0 text-muted-foreground" />
