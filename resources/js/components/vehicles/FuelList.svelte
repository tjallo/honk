<script lang="ts">
    import { t } from '@/lib/i18n';
    import AttachmentArea from '@/components/attachments/AttachmentArea.svelte';
    import AttachmentButton from '@/components/attachments/AttachmentButton.svelte';
    import Pencil from '@lucide/svelte/icons/pencil';
    import Plus from '@lucide/svelte/icons/plus';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import ConfirmDeleteDialog from '@/components/ConfirmDeleteDialog.svelte';
    import FormDialog from '@/components/FormDialog.svelte';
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
    import {
        formatDate,
        formatMoney,
        formatNumber,
        formatRate,
    } from '@/lib/format';
    import { destroy } from '@/routes/fuel-entries';
    import ConsumptionFigure from './ConsumptionFigure.svelte';
    import FuelForm from './FuelForm.svelte';

    type Entry = App.Modules.Vehicles.Data.FuelEntryData;

    let {
        vehicle,
        entries,
        average,
        fuelGrades,
        stations,
    }: {
        vehicle: App.Modules.Vehicles.Data.VehicleData;
        entries: Entry[];
        average: App.Modules.Vehicles.Data.ConsumptionData | null;
        fuelGrades: App.Modules.Vehicles.Data.FuelGradeData[];
        stations: string[];
    } = $props();

    let editing = $state<Entry | 'new' | null>(null);

    const none = '–';
    const formatKm = (km: number | null): string =>
        km === null ? none : `${formatNumber(km)} km`;
    const formatLitres = (litres: number | null): string =>
        litres === null ? none : `${formatNumber(litres, 1)} l`;
    const formatPrice = (cents: number | null): string =>
        cents === null ? none : formatMoney(cents);
    const formatPerLitre = (entry: Entry): string =>
        entry.litres === null || entry.amount_cents === null
            ? none
            : formatRate(entry.amount_cents / entry.litres);
    const gradeAndStation = (entry: Entry): string =>
        [entry.fuel_grade_name, entry.station].filter(Boolean).join(' · ');
    let deleting = $state<Entry | null>(null);
</script>

{#snippet badges(entry: Entry)}
    {#if entry.is_draft}
        <Badge variant="secondary">{t('Incomplete')}</Badge>
    {/if}
    {#if !entry.is_full}
        <Badge variant="outline">{t('Partial')}</Badge>
    {/if}
    {#if entry.missed_previous}
        <Badge variant="outline">{t('Gap')}</Badge>
    {/if}
{/snippet}

{#snippet actions(entry: Entry)}
    <AttachmentButton
        target={{ type: 'fuel_entry', id: entry.id }}
        attachments={entry.attachments}
    />
    <Button
        variant="ghost"
        size="icon"
        aria-label={t('Edit fill-up')}
        onclick={() => (editing = entry)}
    >
        <Pencil class="size-4" />
    </Button>
    <Button
        variant="ghost"
        size="icon"
        aria-label={t('Delete fill-up')}
        onclick={() => (deleting = entry)}
    >
        <Trash2 class="size-4" />
    </Button>
{/snippet}

<div class="space-y-3">
    <div class="flex items-start justify-between gap-2">
        <div>
            <p class="text-sm text-muted-foreground">{t('3-month average')}</p>
            <ConsumptionFigure consumption={average} />
        </div>
        <Button class="shrink-0" onclick={() => (editing = 'new')}>
            <Plus class="size-4" />
            {t('Add fill-up')}
        </Button>
    </div>

    {#if entries.length === 0}
        <p class="text-muted-foreground">{t('No fill-ups yet.')}</p>
    {:else}
        <div class="grid grid-cols-1 gap-2 md:hidden">
            {#each entries as entry (entry.id)}
                <Card class="py-0">
                    <CardContent class="p-4">
                        <div class="flex justify-between gap-2">
                            <div class="min-w-0">
                                <p class="flex flex-wrap items-center gap-1">
                                    <span class="font-medium">
                                        {formatDate(entry.date)}
                                    </span>
                                    {@render badges(entry)}
                                </p>
                                <p class="text-sm text-muted-foreground">
                                    {formatKm(entry.odometer_km)}
                                    {#if gradeAndStation(entry)}
                                        · {gradeAndStation(entry)}
                                    {/if}
                                </p>
                            </div>
                            <div class="text-right">
                                <ConsumptionFigure
                                    consumption={entry.consumption}
                                />
                            </div>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-sm">
                                {formatLitres(entry.litres)} ·
                                {formatPrice(entry.amount_cents)} ·
                                {formatPerLitre(entry)}
                            </p>
                            <div class="flex shrink-0">
                                {@render actions(entry)}
                            </div>
                        </div>
                        {#if entry.notes}
                            <p
                                class="text-sm break-words whitespace-pre-wrap text-muted-foreground"
                            >
                                {entry.notes}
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
                        <TableHead class="text-right">{t('Litres')}</TableHead>
                        <TableHead class="text-right">{t('Price')}</TableHead>
                        <TableHead class="text-right">€/l</TableHead>
                        <TableHead class="text-right">{t('Consumption')}</TableHead>
                        <TableHead>{t('Grade · station')}</TableHead>
                        <TableHead>{t('Notes')}</TableHead>
                        <TableHead class="text-right">{t('Actions')}</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {#each entries as entry (entry.id)}
                        <TableRow>
                            <TableCell>
                                {formatDate(entry.date)}
                                {@render badges(entry)}
                            </TableCell>
                            <TableCell class="text-right tabular-nums">
                                {formatKm(entry.odometer_km)}
                            </TableCell>
                            <TableCell class="text-right tabular-nums">
                                {formatLitres(entry.litres)}
                            </TableCell>
                            <TableCell class="text-right tabular-nums">
                                {formatPrice(entry.amount_cents)}
                            </TableCell>
                            <TableCell class="text-right tabular-nums">
                                {formatPerLitre(entry)}
                            </TableCell>
                            <TableCell class="text-right">
                                <ConsumptionFigure
                                    consumption={entry.consumption}
                                />
                            </TableCell>
                            <TableCell class="text-muted-foreground">
                                {gradeAndStation(entry)}
                            </TableCell>
                            <TableCell
                                class="max-w-xs break-words whitespace-pre-wrap"
                            >
                                {entry.notes}
                            </TableCell>
                            <TableCell class="text-right">
                                {@render actions(entry)}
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
        title={editing === 'new' ? t('Add fill-up') : t('Edit fill-up')}
        onClose={() => (editing = null)}
    >
        <FuelForm
            vehicles={[vehicle]}
            selectedId={vehicle.id}
            entry={editing === 'new' ? null : editing}
            {fuelGrades}
            {stations}
            onDone={() => (editing = null)}
        />
        {#if editing !== 'new'}
            <AttachmentArea
                target={{ type: 'fuel_entry', id: editing.id }}
                attachments={entries.find((other) => other.id === (editing as { id: number }).id)?.attachments ?? []}
            />
        {/if}
    </FormDialog>
{/if}

{#if deleting}
    <ConfirmDeleteDialog
        title={t('Delete this fill-up?')}
        description={deleting.is_draft
            ? t(':date. The draft and its files are deleted.', { date: formatDate(deleting.date) })
            : t(':date, :price. Its expense and odometer reading are deleted too.', { date: formatDate(deleting.date), price: formatPrice(deleting.amount_cents) })}
        form={destroy.form(deleting.id)}
        onClose={() => (deleting = null)}
    />
{/if}
