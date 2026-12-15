<script lang="ts">
    import { t } from '@/lib/i18n';
    import { router } from '@inertiajs/svelte';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import { Button } from '@/components/ui/button';
    import { remove } from '@/lib/uploads';

    let {
        attachment,
    }: { attachment: App.Modules.Vehicles.Data.AttachmentData } = $props();

    let confirming = $state(false);

    async function destroy() {
        await remove(attachment.id);
        router.reload();
    }
</script>

{#if confirming}
    <Button variant="destructive" size="sm" onclick={destroy}>{t('Delete')}</Button>
{:else}
    <Button
        variant="ghost"
        size="icon"
        aria-label={t('Delete :name', { name: attachment.name })}
        onclick={() => (confirming = true)}
    >
        <Trash2 class="size-4" />
    </Button>
{/if}
