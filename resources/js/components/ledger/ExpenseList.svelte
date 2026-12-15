<script lang="ts">
    import { toUrl } from '@/lib/utils';
    import { index as vehiclesIndex } from '@/routes/vehicles';
    import { t, tc } from '@/lib/i18n';
    import AttachmentArea from '@/components/attachments/AttachmentArea.svelte';
    import AttachmentButton from '@/components/attachments/AttachmentButton.svelte';
    import { Link } from '@inertiajs/svelte';
    import Fuel from '@lucide/svelte/icons/fuel';
    import Pencil from '@lucide/svelte/icons/pencil';
    import Plus from '@lucide/svelte/icons/plus';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import Wrench from '@lucide/svelte/icons/wrench';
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
    import { formatDate, formatMoney } from '@/lib/format';
    import { destroy } from '@/routes/expenses';
    import { show } from '@/routes/vehicles';
    import ExpenseForm from './ExpenseForm.svelte';

    type Expense = App.Modules.Ledger.Data.ExpenseData;

    let {
        expenses,
        categories,
        vehicles = [],
        vehicleId = null,
    }: {
        expenses: Expense[];
        categories: App.Modules.Ledger.Data.CategoryData[];
        vehicles?: App.Modules.Vehicles.Data.VehicleOptionData[];
        /** Set on a vehicle page: the list then belongs to that vehicle. */
        vehicleId?: number | null;
    } = $props();

    const noVehicles = $derived(vehicleId === null && vehicles.length === 0);
    let editing = $state<Expense | 'new' | null>(null);
    let deleting = $state<Expense | null>(null);
    const showVehicle = $derived(vehicleId === null);
    const total = $derived(
        expenses.reduce((sum, expense) => sum + expense.amount_cents, 0),
    );
</script>

{#snippet covers(expense: Expense)}
    {#if expense.covers_from && expense.covers_to}
        <p class="text-xs text-muted-foreground">
            {t('covers :from → :to', { from: formatDate(expense.covers_from), to: formatDate(expense.covers_to) })}
        </p>
    {/if}
{/snippet}

{#snippet actions(expense: Expense)}
    {#if expense.source !== null && expense.vehicle_id !== null}
        <Button asChild variant="ghost" size="icon">
            {#snippet children(props)}
                <Link
                    {...props}
                    href={show(expense.vehicle_id as number, {
                        query: {
                            tab:
                                expense.source === 'fuel'
                                    ? 'fuel'
                                    : 'maintenance',
                        },
                    })}
                    aria-label={expense.source === 'fuel'
                        ? t('Edit in the fill-up')
                        : t('Edit in maintenance')}
                    title={expense.source === 'fuel'
                        ? t('Edit in the fill-up')
                        : t('Edit in maintenance')}
                >
                    {#if expense.source === 'fuel'}
                        <Fuel class="size-4" />
                    {:else}
                        <Wrench class="size-4" />
                    {/if}
                </Link>
            {/snippet}
        </Button>
    {:else}
        <AttachmentButton
            target={{ type: 'expense', id: expense.id }}
            attachments={expense.attachments}
        />
        <Button
            variant="ghost"
            size="icon"
            aria-label={t('Edit expense')}
            onclick={() => (editing = expense)}
        >
            <Pencil class="size-4" />
        </Button>
        <Button
            variant="ghost"
            size="icon"
            aria-label={t('Delete expense')}
            onclick={() => (deleting = expense)}
        >
            <Trash2 class="size-4" />
        </Button>
    {/if}
{/snippet}

<div class="space-y-3">
    <div class="flex items-center justify-between gap-2">
        <p class="text-sm text-muted-foreground">
            {#if expenses.length > 0}
                {tc(':count expense|:count expenses', expenses.length)} ·
                <span class="font-medium text-foreground tabular-nums">
                    {formatMoney(total)}
                </span>
            {/if}
        </p>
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
                {t('Add expense')}
            </Button>
        {/if}
    </div>

    {#if expenses.length === 0}
        <p class="text-muted-foreground">{t('No expenses found.')}</p>
    {:else}
        <div class="grid grid-cols-1 gap-2 md:hidden">
            {#each expenses as expense (expense.id)}
                <Card class="py-0">
                    <CardContent class="p-4">
                        <div class="flex justify-between gap-2 font-medium">
                            <span class="min-w-0 truncate">
                                {expense.category_name}
                                {#if expense.is_auto}
                                    <Badge variant="secondary">{t('auto')}</Badge>
                                {/if}
                            </span>
                            <span class="shrink-0">
                                {formatMoney(expense.amount_cents)}
                            </span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <p
                                class="min-w-0 truncate text-sm text-muted-foreground"
                            >
                                {formatDate(expense.date)}
                                {showVehicle
                                    ? (expense.vehicle_name ?? '')
                                    : ''}
                                {expense.description ?? ''}
                            </p>
                            <div class="flex shrink-0">
                                {@render actions(expense)}
                            </div>
                        </div>
                        {@render covers(expense)}
                    </CardContent>
                </Card>
            {/each}
        </div>

        <div class="hidden md:block">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>{t('Date')}</TableHead>
                        <TableHead>{t('Category')}</TableHead>
                        {#if showVehicle}<TableHead>{t('Vehicle')}</TableHead>{/if}
                        <TableHead>{t('Description')}</TableHead>
                        <TableHead class="text-right">{t('Amount')}</TableHead>
                        <TableHead class="text-right">{t('Actions')}</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {#each expenses as expense (expense.id)}
                        <TableRow>
                            <TableCell>{formatDate(expense.date)}</TableCell>
                            <TableCell>
                                {expense.category_name}
                                {#if expense.is_auto}
                                    <Badge variant="secondary">{t('auto')}</Badge>
                                {/if}
                            </TableCell>
                            {#if showVehicle}
                                <TableCell>{expense.vehicle_name}</TableCell>
                            {/if}
                            <TableCell>
                                {expense.description}
                                {@render covers(expense)}
                            </TableCell>
                            <TableCell class="text-right tabular-nums">
                                {formatMoney(expense.amount_cents)}
                            </TableCell>
                            <TableCell class="text-right">
                                {@render actions(expense)}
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
        title={editing === 'new' ? t('Add expense') : t('Edit expense')}
        onClose={() => (editing = null)}
    >
        <ExpenseForm
            expense={editing === 'new' ? null : editing}
            {categories}
            {vehicles}
            {vehicleId}
            onDone={() => (editing = null)}
        />
        {#if editing !== 'new'}
            <AttachmentArea
                target={{ type: 'expense', id: editing.id }}
                attachments={expenses.find((other) => other.id === (editing as { id: number }).id)?.attachments ?? []}
            />
        {/if}
    </FormDialog>
{/if}

{#if deleting}
    <ConfirmDeleteDialog
        title={t('Delete this expense?')}
        description="{deleting.category_name}, {formatMoney(
            deleting.amount_cents,
        )}. {deleting.is_auto
            ? t('This was created automatically and will come back at the next run while its recurring expense still covers this date.')
            : t('This cannot be undone.')}"
        form={destroy.form(deleting.id)}
        onClose={() => (deleting = null)}
    />
{/if}
