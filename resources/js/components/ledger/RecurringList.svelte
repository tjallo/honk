<script lang="ts">
    import { toUrl } from '@/lib/utils';
    import { index as vehiclesIndex } from '@/routes/vehicles';
    import { Link } from '@inertiajs/svelte';
    import { t } from '@/lib/i18n';
    import AttachmentArea from '@/components/attachments/AttachmentArea.svelte';
    import AttachmentButton from '@/components/attachments/AttachmentButton.svelte';
    import Pencil from '@lucide/svelte/icons/pencil';
    import Plus from '@lucide/svelte/icons/plus';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import ConfirmDeleteDialog from '@/components/ConfirmDeleteDialog.svelte';
    import FormDialog from '@/components/FormDialog.svelte';
    import ReminderSummary from '@/components/reminders/ReminderSummary.svelte';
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
    import { formatDate, formatMoney } from '@/lib/format';
    import { destroy } from '@/routes/recurring';
    import { intervalLabels } from './intervals';
    import RecurringForm from './RecurringForm.svelte';

    type Recurring = App.Modules.Ledger.Data.RecurringExpenseData;

    let {
        items,
        categories,
        vehicles = [],
        vehicleId = null,
    }: {
        items: Recurring[];
        categories: App.Modules.Ledger.Data.CategoryData[];
        vehicles?: App.Modules.Vehicles.Data.VehicleOptionData[];
        vehicleId?: number | null;
    } = $props();

    const noVehicles = $derived(vehicleId === null && vehicles.length === 0);
    let editing = $state<Recurring | 'new' | null>(null);
    let deleting = $state<Recurring | null>(null);
    const showVehicle = $derived(vehicleId === null);

    function next(item: Recurring): string {
        return item.next_date ? formatDate(item.next_date) : t('Ended');
    }
</script>

{#snippet timing(item: Recurring)}
    {#if item.paid === 'afterwards'}
        <Badge variant="outline">{t('afterwards')}</Badge>
    {/if}
{/snippet}

{#snippet actions(item: Recurring)}
    <AttachmentButton
        target={{ type: 'recurring_expense', id: item.id }}
        attachments={item.attachments}
    />
    <Button
        variant="ghost"
        size="icon"
        aria-label={t('Edit :name', { name: item.description })}
        onclick={() => (editing = item)}
    >
        <Pencil class="size-4" />
    </Button>
    <Button
        variant="ghost"
        size="icon"
        aria-label={t('Delete :name', { name: item.description })}
        onclick={() => (deleting = item)}
    >
        <Trash2 class="size-4" />
    </Button>
{/snippet}

<div class="space-y-3">
    <div class="flex justify-end">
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
                {t('Add recurring')}
            </Button>
        {/if}
    </div>

    {#if items.length === 0}
        <p class="text-muted-foreground">{t('No recurring expenses yet.')}</p>
    {:else}
        <div class="grid grid-cols-1 gap-2 md:hidden">
            {#each items as item (item.id)}
                <Card class="py-0">
                    <CardContent class="p-4">
                        <div class="flex justify-between gap-2 font-medium">
                            <span class="min-w-0 truncate">
                                {item.description}
                            </span>
                            <span class="shrink-0">
                                {formatMoney(item.amount_cents)}
                            </span>
                        </div>
                        <p class="truncate text-sm text-muted-foreground">
                            {t(intervalLabels[item.interval])}
                            {@render timing(item)} ·
                            {item.category_name}
                            {#if showVehicle && item.vehicle_name}
                                · {item.vehicle_name}
                            {/if}
                        </p>
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-sm">
                                {t('Next: :date', { date: next(item) })}
                                <ReminderSummary reminders={item.reminders} />
                            </p>
                            <div class="flex shrink-0">
                                {@render actions(item)}
                            </div>
                        </div>
                    </CardContent>
                </Card>
            {/each}
        </div>

        <div class="hidden md:block">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>{t('Description')}</TableHead>
                        <TableHead>{t('Category')}</TableHead>
                        {#if showVehicle}<TableHead>{t('Vehicle')}</TableHead>{/if}
                        <TableHead>{t('Repeats')}</TableHead>
                        <TableHead>{t('Next')}</TableHead>
                        <TableHead class="text-right">{t('Amount')}</TableHead>
                        <TableHead class="text-right">{t('Actions')}</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {#each items as item (item.id)}
                        <TableRow>
                            <TableCell>{item.description}</TableCell>
                            <TableCell>{item.category_name}</TableCell>
                            {#if showVehicle}
                                <TableCell>{item.vehicle_name}</TableCell>
                            {/if}
                            <TableCell>
                                {t(intervalLabels[item.interval])}
                                {@render timing(item)}
                            </TableCell>
                            <TableCell>
                                {next(item)}
                                <ReminderSummary reminders={item.reminders} />
                            </TableCell>
                            <TableCell class="text-right tabular-nums">
                                {formatMoney(item.amount_cents)}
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
        title={editing === 'new'
            ? t('Add recurring expense')
            : t('Edit recurring expense')}
        onClose={() => (editing = null)}
    >
        <RecurringForm
            recurring={editing === 'new' ? null : editing}
            {categories}
            {vehicles}
            {vehicleId}
            onDone={() => (editing = null)}
        />
        {#if editing !== 'new'}
            <AttachmentArea
                target={{ type: 'recurring_expense', id: editing.id }}
                attachments={items.find((other) => other.id === (editing as { id: number }).id)?.attachments ?? []}
            />
        {/if}
    </FormDialog>
{/if}

{#if deleting}
    <ConfirmDeleteDialog
        title={t('Delete :name?', { name: deleting.description })}
        description={t('No new entries will be created. Entries that already exist are kept.')}
        form={destroy.form(deleting.id)}
        onClose={() => (deleting = null)}
    />
{/if}
