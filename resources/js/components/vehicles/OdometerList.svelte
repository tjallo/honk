<script lang="ts">
    import { t } from '@/lib/i18n';
    import AttachmentArea from '@/components/attachments/AttachmentArea.svelte';
    import AttachmentButton from '@/components/attachments/AttachmentButton.svelte';
    import Fuel from '@lucide/svelte/icons/fuel';
    import HandCoins from '@lucide/svelte/icons/hand-coins';
    import KeyRound from '@lucide/svelte/icons/key-round';
    import Pencil from '@lucide/svelte/icons/pencil';
    import Plus from '@lucide/svelte/icons/plus';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import Wrench from '@lucide/svelte/icons/wrench';
    import ConfirmDeleteDialog from '@/components/ConfirmDeleteDialog.svelte';
    import FormDialog from '@/components/FormDialog.svelte';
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
    import { formatDate, formatNumber } from '@/lib/format';
    import { destroy } from '@/routes/odometer-readings';
    import ReadingForm from './ReadingForm.svelte';

    type Reading = App.Modules.Vehicles.Data.OdometerReadingData;

    let {
        vehicle,
        readings,
    }: {
        vehicle: App.Modules.Vehicles.Data.VehicleData;
        readings: Reading[];
    } = $props();

    let editing = $state<Reading | 'new' | null>(null);
    let deleting = $state<Reading | null>(null);

    const purchase = $derived({
        date: vehicle.purchase_date,
        odometer_km: vehicle.starting_odometer_km,
    });
</script>

{#snippet source(reading: Reading)}
    {#if reading.source_type === 'fuel_entry'}
        <span title={t('Fuel entry')}>
            <Fuel class="size-4 text-muted-foreground" aria-label={t('Fuel entry')} />
        </span>
    {:else if reading.source_type === 'sale'}
        <span title={t('Sale')}>
            <HandCoins
                class="size-4 text-muted-foreground"
                aria-label={t('Sale')}
            />
        </span>
    {:else if reading.source_type === 'maintenance_record'}
        <span title={t('Maintenance')}>
            <Wrench
                class="size-4 text-muted-foreground"
                aria-label={t('Maintenance')}
            />
        </span>
    {/if}
{/snippet}

{#snippet purchaseSource()}
    <span title={t('Purchase')}>
        <KeyRound class="size-4 text-muted-foreground" aria-label={t('Purchase')} />
    </span>
{/snippet}

{#snippet actions(reading: Reading)}
    {#if reading.source_type === null}
        <AttachmentButton
            target={{ type: 'odometer_reading', id: reading.id }}
            attachments={reading.attachments}
        />
        <Button
            variant="ghost"
            size="icon"
            aria-label={t('Edit reading')}
            onclick={() => (editing = reading)}
        >
            <Pencil class="size-4" />
        </Button>
        <Button
            variant="ghost"
            size="icon"
            aria-label={t('Delete reading')}
            onclick={() => (deleting = reading)}
        >
            <Trash2 class="size-4" />
        </Button>
    {/if}
{/snippet}

<div class="space-y-3">
    <div class="flex justify-end">
        <Button onclick={() => (editing = 'new')}>
            <Plus class="size-4" />
            {t('Add reading')}
        </Button>
    </div>

    {#if readings.length === 0 && vehicle.starting_odometer_km === 0}
        <p class="text-muted-foreground">{t('No readings yet.')}</p>
    {:else}
        <div class="grid grid-cols-1 gap-2 md:hidden">
            {#each readings as reading (reading.id)}
                <Card class="py-0">
                    <CardContent class="flex min-h-17 items-center gap-2 p-4">
                        <div class="min-w-0 flex-1">
                            <p class="flex items-center gap-2 font-medium">
                                {formatNumber(reading.odometer_km)} km
                                {@render source(reading)}
                            </p>
                            <p class="text-sm text-muted-foreground">
                                {formatDate(reading.date)}
                            </p>
                            {#if reading.notes}
                                <p
                                    class="text-sm break-words whitespace-pre-wrap text-muted-foreground"
                                >
                                    {reading.notes}
                                </p>
                            {/if}
                        </div>
                        <div class="flex shrink-0">
                            {@render actions(reading)}
                        </div>
                    </CardContent>
                </Card>
            {/each}
            <Card class="py-0">
                <CardContent class="flex min-h-17 items-center gap-2 p-4">
                    <div class="min-w-0 flex-1">
                        <p class="flex items-center gap-2 font-medium">
                            {formatNumber(purchase.odometer_km)} km
                            {@render purchaseSource()}
                        </p>
                        <p class="text-sm text-muted-foreground">
                            {purchase.date === null
                                ? '–'
                                : formatDate(purchase.date)}
                        </p>
                        <p class="text-sm text-muted-foreground">
                            {t('Starting odometer · change it under Edit vehicle')}
                        </p>
                    </div>
                </CardContent>
            </Card>
        </div>

        <div class="hidden md:block">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>{t('Date')}</TableHead>
                        <TableHead class="text-right">{t('Odometer')}</TableHead>
                        <TableHead>{t('Source')}</TableHead>
                        <TableHead>{t('Notes')}</TableHead>
                        <TableHead class="text-right">{t('Actions')}</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {#each readings as reading (reading.id)}
                        <TableRow class="h-13">
                            <TableCell>{formatDate(reading.date)}</TableCell>
                            <TableCell class="text-right tabular-nums">
                                {formatNumber(reading.odometer_km)} km
                            </TableCell>
                            <TableCell>{@render source(reading)}</TableCell>
                            <TableCell
                                class="max-w-xs break-words whitespace-pre-wrap"
                            >
                                {reading.notes}
                            </TableCell>
                            <TableCell class="text-right">
                                {@render actions(reading)}
                            </TableCell>
                        </TableRow>
                    {/each}
                    <TableRow class="h-13">
                        <TableCell>
                            {purchase.date === null
                                ? '–'
                                : formatDate(purchase.date)}
                        </TableCell>
                        <TableCell class="text-right tabular-nums">
                            {formatNumber(purchase.odometer_km)} km
                        </TableCell>
                        <TableCell>{@render purchaseSource()}</TableCell>
                        <TableCell>
                            <span class="text-muted-foreground">
                                {t('Starting odometer · change it under Edit vehicle')}
                            </span>
                        </TableCell>
                        <TableCell></TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>
    {/if}
</div>

{#if editing}
    <FormDialog
        title={editing === 'new' ? t('Add reading') : t('Edit reading')}
        onClose={() => (editing = null)}
    >
        <ReadingForm
            reading={editing === 'new' ? null : editing}
            {vehicle}
            onDone={() => (editing = null)}
        />
        {#if editing !== 'new'}
            <AttachmentArea
                target={{ type: 'odometer_reading', id: editing.id }}
                attachments={readings.find((other) => other.id === (editing as { id: number }).id)?.attachments ?? []}
            />
        {/if}
    </FormDialog>
{/if}

{#if deleting}
    <ConfirmDeleteDialog
        title={t('Delete this reading?')}
        description={t(':km km on :date. This cannot be undone.', { km: formatNumber(deleting.odometer_km), date: formatDate(deleting.date) })}
        form={destroy.form(deleting.id)}
        onClose={() => (deleting = null)}
    />
{/if}
