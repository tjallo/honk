<script module lang="ts">
    import { msg, t } from '@/lib/i18n';
    import { edit } from '@/routes/storage';

    export const layout = {
        breadcrumbs: [{ title: msg('Storage'), href: edit() }],
    };
</script>

<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import AppHead from '@/components/AppHead.svelte';
    import Heading from '@/components/Heading.svelte';
    import { Button } from '@/components/ui/button';
    import { Progress } from '@/components/ui/progress';
    import { formatBytes, formatDate } from '@/lib/format';
    import { remove } from '@/lib/uploads';

    let {
        used_bytes,
        quota_bytes,
        kinds,
        largest,
    }: App.Data.StoragePageData = $props();

    let confirming = $state<number | null>(null);

    const kindLabels: Record<string, string> = {
        image: msg('Photos'),
        video: msg('Videos'),
        audio: msg('Audio'),
        pdf: msg('PDFs'),
    };

    async function destroy(id: number) {
        await remove(id);
        confirming = null;
        router.reload();
    }
</script>

<AppHead title={t('Storage')} />

<h1 class="sr-only">{t('Storage')}</h1>

<div class="space-y-6">
    <Heading
        variant="small"
        title={t('Storage')}
        description={t('The files you attached to your vehicles, costs and documents')}
    />

    <div class="space-y-2">
        <Progress value={used_bytes} max={quota_bytes} />
        <p class="text-sm text-muted-foreground">
            {t(':used of :quota used', {
                used: formatBytes(used_bytes),
                quota: formatBytes(quota_bytes),
            })}
        </p>
    </div>

    {#if kinds.length > 0}
        <ul class="divide-y rounded-lg border">
            {#each kinds as row (row.kind)}
                <li class="flex items-center justify-between gap-2 px-4 py-2">
                    <span>{t(kindLabels[row.kind])}</span>
                    <span class="text-sm text-muted-foreground tabular-nums">
                        {row.count} · {formatBytes(row.bytes)}
                    </span>
                </li>
            {/each}
        </ul>

        <div class="space-y-2">
            <h2 class="font-medium">{t('Largest files')}</h2>
            <ul class="divide-y rounded-lg border">
                {#each largest as file (file.id)}
                    <li class="flex items-center gap-2 py-2 pr-2 pl-4">
                        <div class="min-w-0 flex-1">
                            <p class="truncate">{file.name}</p>
                            <p class="text-sm text-muted-foreground">
                                {formatBytes(file.size_bytes)} · {formatDate(file.added_on)}
                            </p>
                        </div>
                        {#if confirming === file.id}
                            <Button
                                variant="destructive"
                                size="sm"
                                onclick={() => destroy(file.id)}
                            >
                                {t('Delete')}
                            </Button>
                        {:else}
                            <Button
                                variant="ghost"
                                size="icon"
                                aria-label={t('Delete :name', { name: file.name })}
                                onclick={() => (confirming = file.id)}
                            >
                                <Trash2 class="size-4" />
                            </Button>
                        {/if}
                    </li>
                {/each}
            </ul>
        </div>
    {:else}
        <p class="text-muted-foreground">{t('You have not attached any files yet.')}</p>
    {/if}
</div>
