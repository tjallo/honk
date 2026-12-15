<script lang="ts">
    import { msg, t, tc } from '@/lib/i18n';
    import { page, router } from '@inertiajs/svelte';
    import AttachmentLink from '@/components/attachments/AttachmentLink.svelte';
    import AttachmentThumb from '@/components/attachments/AttachmentThumb.svelte';
    import DeleteAttachment from '@/components/attachments/DeleteAttachment.svelte';
    import UploadButtons from '@/components/attachments/UploadButtons.svelte';
    import { Badge } from '@/components/ui/badge';
    import { Button } from '@/components/ui/button';
    import { Card, CardContent } from '@/components/ui/card';
    import {
        Select,
        SelectContent,
        SelectItem,
        SelectTrigger,
    } from '@/components/ui/select';
    import { formatBytes, formatDate } from '@/lib/format';
    import { primary } from '@/routes/attachments';
    import type { VehicleFile } from './files';

    let {
        vehicleId,
        files,
        onSource,
    }: {
        vehicleId: number;
        files: VehicleFile[];
        onSource: (file: VehicleFile) => void;
    } = $props();

    const kinds = [
        { value: 'all', label: msg('All kinds') },
        { value: 'image', label: msg('Photos') },
        { value: 'video', label: msg('Videos') },
        { value: 'audio', label: msg('Audio') },
        { value: 'pdf', label: msg('PDFs') },
    ];
    const sorts = [
        { value: 'date', label: msg('Newest first') },
        { value: 'name', label: msg('Name') },
        { value: 'size', label: msg('Largest first') },
    ];

    let kind = $state('all');
    let sort = $state('date');

    const shown = $derived(
        files
            .filter(
                (file) => kind === 'all' || file.attachment.kind === kind,
            )
            .toSorted((a, b) => {
                if (sort === 'name') {
                    return a.attachment.name.localeCompare(b.attachment.name);
                }

                if (sort === 'size') {
                    return b.attachment.size_bytes - a.attachment.size_bytes;
                }

                return (
                    b.date.localeCompare(a.date) ||
                    b.attachment.id - a.attachment.id
                );
            }),
    );
    const total = $derived(
        files.reduce((sum, file) => sum + file.attachment.size_bytes, 0),
    );
</script>

<div class="space-y-3">
    {#if page.props.uploadsEnabled}
        <UploadButtons target={{ type: 'vehicle', id: vehicleId }} />
    {/if}

    {#if files.length === 0}
        <p class="text-muted-foreground">{t('No files yet.')}</p>
    {:else}
        <div class="flex flex-wrap items-center gap-2">
            <Select bind:value={kind}>
                <SelectTrigger class="w-36" aria-label={t('Kind')}>
                    {t(kinds.find((option) => option.value === kind)?.label ?? '')}
                </SelectTrigger>
                <SelectContent>
                    {#each kinds as option (option.value)}
                        <SelectItem {...option} label={t(option.label)} />
                    {/each}
                </SelectContent>
            </Select>
            <Select bind:value={sort}>
                <SelectTrigger class="w-40" aria-label={t('Sort by')}>
                    {t(sorts.find((option) => option.value === sort)?.label ?? '')}
                </SelectTrigger>
                <SelectContent>
                    {#each sorts as option (option.value)}
                        <SelectItem {...option} label={t(option.label)} />
                    {/each}
                </SelectContent>
            </Select>
            <p class="ml-auto text-sm text-muted-foreground">
                {tc(':count file|:count files', files.length)} · {formatBytes(total)}
            </p>
        </div>

        <ul class="grid grid-cols-2 gap-3 md:grid-cols-4 xl:grid-cols-5">
            {#each shown as file (file.attachment.id)}
                {@const attachment = file.attachment}
                <li class="min-w-0">
                    <Card class="h-full gap-0 overflow-hidden py-0">
                        <AttachmentLink {attachment} class="block w-full">
                            <AttachmentThumb
                                {attachment}
                                class="aspect-square w-full"
                            />
                        </AttachmentLink>
                        <CardContent class="space-y-1 p-2 text-sm">
                            <p class="truncate" title={attachment.name}>
                                {attachment.name}
                            </p>
                            <button
                                type="button"
                                class="block max-w-full truncate text-muted-foreground underline"
                                onclick={() => onSource(file)}
                            >
                                {t(file.label)}{file.tab === 'files'
                                    ? ''
                                    : ` · ${formatDate(file.date)}`}
                            </button>
                            <div class="flex items-center justify-between gap-1">
                                <span class="text-muted-foreground">
                                    {formatBytes(attachment.size_bytes)}
                                </span>
                                <DeleteAttachment {attachment} />
                            </div>
                            {#if attachment.is_primary}
                                <Badge variant="secondary">{t('Cover')}</Badge>
                            {:else if file.tab === 'files' && attachment.kind === 'image'}
                                <Button
                                    variant="outline"
                                    size="sm"
                                    class="w-full"
                                    onclick={() =>
                                        router.put(
                                            primary.url(attachment.id),
                                            {},
                                            { preserveScroll: true },
                                        )}
                                >
                                    {t('Set as cover')}
                                </Button>
                            {/if}
                        </CardContent>
                    </Card>
                </li>
            {/each}
        </ul>
    {/if}
</div>
