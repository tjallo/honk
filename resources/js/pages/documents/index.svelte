<script module lang="ts">
    import { msg, t } from '@/lib/i18n';
    import { index } from '@/routes/documents';

    type Item = App.Modules.Documents.Data.DocumentData;

    export const layout = {
        breadcrumbs: [{ title: msg('Documents'), href: index() }],
    };
</script>

<script lang="ts">
    import { toUrl } from '@/lib/utils';
    import { index as vehiclesIndex } from '@/routes/vehicles';
    import { Link } from '@inertiajs/svelte';
    import Pencil from '@lucide/svelte/icons/pencil';
    import Plus from '@lucide/svelte/icons/plus';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import AppHead from '@/components/AppHead.svelte';
    import AttachmentArea from '@/components/attachments/AttachmentArea.svelte';
    import AttachmentButton from '@/components/attachments/AttachmentButton.svelte';
    import ConfirmDeleteDialog from '@/components/ConfirmDeleteDialog.svelte';
    import DocumentForm from '@/components/documents/DocumentForm.svelte';
    import FormDialog from '@/components/FormDialog.svelte';
    import ReminderSummary from '@/components/reminders/ReminderSummary.svelte';
    import StatusBadge from '@/components/StatusBadge.svelte';
    import { Button } from '@/components/ui/button';
    import { Card, CardContent } from '@/components/ui/card';
    import {
        Table,
        TableBody,
        TableCell,
        TableHead,
        TableHeader,
        TableRow,
    } from '@/components/ui/table';
    import { formatDate, formatDaysLeft } from '@/lib/format';
    import { destroy } from '@/routes/documents';

    let {
        documents,
        vehicles,
    }: App.Modules.Documents.Data.DocumentsPageData = $props();

    const noVehicles = $derived(vehicles.length === 0);
    let editing = $state<Item | 'new' | null>(null);
    let deleting = $state<Item | null>(null);
    /** The document being edited as it is now, so new files show up. */
    const current = $derived(
        editing === null || editing === 'new'
            ? null
            : (documents.find(
                  (item) => item.id === (editing as { id: number }).id,
              ) ?? editing),
    );

    const attention = (item: Item) =>
        item.status === 'expired' || item.status === 'expiring';
</script>

{#snippet expiry(item: Item)}
    {#if item.expires_on === null || item.days_left === null}
        <span class="text-muted-foreground">{t('No expiry date')}</span>
    {:else}
        {formatDate(item.expires_on)}
        <span class="text-muted-foreground">
            {formatDaysLeft(item.days_left)}
        </span>
    {/if}
{/snippet}

{#snippet actions(item: Item)}
    <AttachmentButton
        target={{ type: 'document', id: item.id }}
        attachments={item.attachments}
    />
    <Button
        variant="ghost"
        size="icon"
        aria-label={t('Edit :name', { name: item.title })}
        onclick={() => (editing = item)}
    >
        <Pencil class="size-4" />
    </Button>
    <Button
        variant="ghost"
        size="icon"
        aria-label={t('Delete :name', { name: item.title })}
        onclick={() => (deleting = item)}
    >
        <Trash2 class="size-4" />
    </Button>
{/snippet}

<AppHead title={t('Documents')} />

<div class="flex flex-1 flex-col gap-4 p-4">
    <div class="flex items-center justify-between gap-2">
        <h1 class="text-xl font-semibold">{t('Documents')}</h1>
        {#if noVehicles}
            <Button asChild>
                {#snippet children(props)}
                    <Link {...props} href={toUrl(vehiclesIndex())}>
                        <Plus class="size-4" />
                        {t('Add a vehicle first')}
                    </Link>
                {/snippet}
            </Button>
        {:else}
            <Button onclick={() => (editing = 'new')}>
                <Plus class="size-4" />
                {t('Add document')}
            </Button>
        {/if}
    </div>

    {#if documents.length === 0}
        <p class="text-muted-foreground">
            {t('No documents yet. Keep your licence, insurance policy and the like here, with their expiry dates.')}
        </p>
    {:else}
        <div class="grid grid-cols-1 gap-2 md:hidden">
            {#each documents as item (item.id)}
                <Card class="py-0">
                    <CardContent class="space-y-1 p-4 text-sm">
                        <div class="flex items-center justify-between gap-2">
                            <span class="min-w-0 truncate text-base font-medium">
                                {item.title}
                            </span>
                            {#if attention(item)}
                                <StatusBadge status={item.status} />
                            {/if}
                        </div>
                        {#if item.vehicle_name}
                            <p class="truncate text-muted-foreground">
                                {item.vehicle_name}
                            </p>
                        {/if}
                        <p>{@render expiry(item)}</p>
                        {#if item.expires_on}
                            <p><ReminderSummary reminders={item.reminders} /></p>
                        {/if}
                        <div class="flex items-center justify-end">
                            {@render actions(item)}
                        </div>
                    </CardContent>
                </Card>
            {/each}
        </div>

        <div class="hidden md:block">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>{t('Title')}</TableHead>
                        <TableHead>{t('Vehicle')}</TableHead>
                        <TableHead>{t('Expires')}</TableHead>
                        <TableHead>{t('Status')}</TableHead>
                        <TableHead class="text-right">{t('Actions')}</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {#each documents as item (item.id)}
                        <TableRow>
                            <TableCell class="whitespace-normal">
                                {item.title}
                                {#if item.notes}
                                    <p
                                        class="max-w-xs text-xs break-words whitespace-pre-wrap text-muted-foreground"
                                    >
                                        {item.notes}
                                    </p>
                                {/if}
                            </TableCell>
                            <TableCell>{item.vehicle_name}</TableCell>
                            <TableCell>
                                {@render expiry(item)}
                                {#if item.expires_on}
                                    <ReminderSummary reminders={item.reminders} />
                                {/if}
                            </TableCell>
                            <TableCell>
                                {#if attention(item)}
                                    <StatusBadge status={item.status} />
                                {/if}
                            </TableCell>
                            <TableCell class="text-right">
                                {@render actions(item)}
                            </TableCell>
                        </TableRow>
                    {/each}
                </TableBody>
            </Table>
        </div>
    {/if}
</div>

{#if editing}
    <FormDialog
        title={editing === 'new' ? t('Add document') : t('Edit document')}
        onClose={() => (editing = null)}
    >
        <DocumentForm
            document={editing === 'new' ? null : editing}
            {vehicles}
            onDone={() => (editing = null)}
        />
        {#if current}
            <AttachmentArea
                target={{ type: 'document', id: current.id }}
                attachments={current.attachments}
            />
        {/if}
    </FormDialog>
{/if}

{#if deleting}
    <ConfirmDeleteDialog
        title={t('Delete :name?', { name: deleting.title })}
        description={t('Its files are deleted too.')}
        form={destroy.form(deleting.id)}
        onClose={() => (deleting = null)}
    />
{/if}
