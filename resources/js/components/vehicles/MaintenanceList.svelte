<script lang="ts">
    import { t } from '@/lib/i18n';
    import AttachmentArea from '@/components/attachments/AttachmentArea.svelte';
    import AttachmentButton from '@/components/attachments/AttachmentButton.svelte';
    import { page } from '@inertiajs/svelte';
    import Paperclip from '@lucide/svelte/icons/paperclip';
    import Pencil from '@lucide/svelte/icons/pencil';
    import Plus from '@lucide/svelte/icons/plus';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import ConfirmDeleteDialog from '@/components/ConfirmDeleteDialog.svelte';
    import FormDialog from '@/components/FormDialog.svelte';
    import RowMenu from '@/components/RowMenu.svelte';
    import { Badge } from '@/components/ui/badge';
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
    import { formatDate, formatMoney, formatNumber } from '@/lib/format';
    import { formatParts } from '@/lib/parts';
    import { destroy } from '@/routes/maintenance-records';
    import MaintenanceForm from './MaintenanceForm.svelte';
    import ServiceIntervalList from './ServiceIntervalList.svelte';

    type Item = App.Modules.Vehicles.Data.MaintenanceRecordData;

    let {
        vehicle,
        records,
        intervals,
    }: {
        vehicle: App.Modules.Vehicles.Data.VehicleData;
        records: Item[];
        intervals: App.Modules.Vehicles.Data.ServiceIntervalData[];
    } = $props();

    let editing = $state<Item | 'new' | null>(null);
    let deleting = $state<Item | null>(null);
    /** The intervals ticked in a new record. */
    let preselected = $state<number[]>([]);
    /** A new record that fills in when an interval was last done. */
    let baseline = $state(false);
    /** The record whose first files are being added. */
    let attaching = $state<number | null>(null);
    const attached = $derived(records.find((record) => record.id === attaching));

    function add(ids: number[] = [], setsBaseline = false) {
        preselected = ids;
        baseline = setsBaseline;
        editing = 'new';
    }

    function edit(record: Item) {
        baseline = false;
        editing = record;
    }

    const none = '–';
    const formatCost = (cents: number | null) =>
        cents === null ? none : formatMoney(cents);
    const formatDay = (date: string | null) =>
        date === null ? none : formatDate(date);
</script>

{#snippet details(record: Item)}
    {#if record.by_previous_owner}
        <Badge variant="outline">{t('Previous owner')}</Badge>
    {/if}
    {#if record.service_interval_names.length > 0}
        <p class="text-xs whitespace-normal text-muted-foreground">
            {record.service_interval_names.join(', ')}
        </p>
    {/if}
{/snippet}

{#snippet actions(record: Item)}
    {#if record.attachments.length > 0}
        <AttachmentButton
            target={{ type: 'maintenance_record', id: record.id }}
            attachments={record.attachments}
        />
    {/if}
    <RowMenu
        label={t('Actions for :name', { name: record.title })}
        items={[
            ...(page.props.uploadsEnabled && record.attachments.length === 0
                ? [
                      {
                          label: t('Add files'),
                          icon: Paperclip,
                          onSelect: () => (attaching = record.id),
                      },
                  ]
                : []),
            {
                label: t('Edit'),
                icon: Pencil,
                onSelect: () => edit(record),
            },
            {
                label: t('Delete'),
                icon: Trash2,
                destructive: true,
                onSelect: () => (deleting = record),
            },
        ]}
    />
{/snippet}

<div class="space-y-3">
    <ServiceIntervalList
        vehicleId={vehicle.id}
        {intervals}
        onMarkDone={(id) => add([id])}
        onSetLastDone={(id) => add([id], true)}
    />

    <div class="flex items-center justify-between gap-2 pt-3">
        <h2 class="font-semibold">{t('Records')}</h2>
        <Button onclick={() => add()}>
            <Plus class="size-4" />
            {t('Add maintenance')}
        </Button>
    </div>

    {#if records.length === 0}
        <p class="text-muted-foreground">{t('No maintenance yet.')}</p>
    {:else}
        <div class="grid grid-cols-1 gap-2 md:hidden">
            {#each records as record (record.id)}
                <Card class="py-0">
                    <CardContent class="p-4">
                        <div class="flex justify-between gap-2 font-medium">
                            <span class="min-w-0 truncate">{record.title}</span>
                            <span class="shrink-0">
                                {formatCost(record.amount_cents)}
                            </span>
                        </div>
                        {@render details(record)}
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-sm text-muted-foreground">
                                {formatDay(record.date)} ·
                                {formatNumber(record.odometer_km)} km
                            </p>
                            <div class="flex shrink-0 items-center">
                                {@render actions(record)}
                            </div>
                        </div>
                        {#if record.notes}
                            <p
                                class="text-sm break-words whitespace-pre-wrap text-muted-foreground"
                            >
                                {formatParts(record.notes)}
                            </p>
                        {/if}
                    </CardContent>
                </Card>
            {/each}
        </div>

        <div class="hidden md:block">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>{t('Date')}</TableHead>
                        <TableHead class="text-right">{t('Odometer')}</TableHead>
                        <TableHead>{t('What was done')}</TableHead>
                        <TableHead>{t('Notes')}</TableHead>
                        <TableHead class="text-right">{t('Cost')}</TableHead>
                        <TableHead class="text-right">{t('Actions')}</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {#each records as record (record.id)}
                        <TableRow>
                            <TableCell>{formatDay(record.date)}</TableCell>
                            <TableCell class="text-right tabular-nums">
                                {formatNumber(record.odometer_km)} km
                            </TableCell>
                            <TableCell class="whitespace-normal">
                                {record.title}
                                {@render details(record)}
                            </TableCell>
                            <TableCell
                                class="max-w-xs break-words whitespace-pre-wrap"
                            >
                                {record.notes
                                    ? formatParts(record.notes)
                                    : ''}
                            </TableCell>
                            <TableCell class="text-right tabular-nums">
                                {formatCost(record.amount_cents)}
                            </TableCell>
                            <TableCell class="text-right">
                                <div class="flex items-center justify-end">
                                    {@render actions(record)}
                                </div>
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
        title={baseline
            ? t('Set last done')
            : editing === 'new'
              ? t('Add maintenance')
              : t('Edit maintenance')}
        onClose={() => (editing = null)}
    >
        <MaintenanceForm
            {vehicle}
            record={editing === 'new' ? null : editing}
            {intervals}
            {preselected}
            {baseline}
            onDone={() => (editing = null)}
        />
        {#if editing !== 'new'}
            <AttachmentArea
                target={{ type: 'maintenance_record', id: editing.id }}
                attachments={records.find((other) => other.id === (editing as { id: number }).id)?.attachments ?? []}
            />
        {/if}
    </FormDialog>
{/if}

{#if attached}
    <FormDialog title={t('Files')} onClose={() => (attaching = null)}>
        <AttachmentArea
            target={{ type: 'maintenance_record', id: attached.id }}
            attachments={attached.attachments}
        />
    </FormDialog>
{/if}

{#if deleting}
    <ConfirmDeleteDialog
        title={t('Delete :name?', { name: deleting.title })}
        description={t('Its expense and odometer reading, if it has them, are deleted too.')}
        form={destroy.form(deleting.id)}
        onClose={() => (deleting = null)}
    />
{/if}
