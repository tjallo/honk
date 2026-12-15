<script lang="ts">
    import { t } from '@/lib/i18n';
    import Pencil from '@lucide/svelte/icons/pencil';
    import Plus from '@lucide/svelte/icons/plus';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import ConfirmDeleteDialog from '@/components/ConfirmDeleteDialog.svelte';
    import FormDialog from '@/components/FormDialog.svelte';
    import RowMenu from '@/components/RowMenu.svelte';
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
    import { formatDate, formatNumber } from '@/lib/format';
    import { destroy } from '@/routes/service-intervals';
    import ServiceIntervalForm from './ServiceIntervalForm.svelte';
    import ServiceLeft from './ServiceLeft.svelte';

    type Interval = App.Modules.Vehicles.Data.ServiceIntervalData;

    let {
        vehicleId,
        intervals,
        onMarkDone,
        onSetLastDone,
    }: {
        vehicleId: number;
        intervals: Interval[];
        onMarkDone: (id: number) => void;
        onSetLastDone: (id: number) => void;
    } = $props();

    let editing = $state<Interval | 'new' | null>(null);
    let deleting = $state<Interval | null>(null);

    const none = '–';

    function every(interval: Interval): string {
        return [
            interval.every_km === null
                ? null
                : `${formatNumber(interval.every_km)} km`,
            interval.every_months === null
                ? null
                : t(':count mo', { count: interval.every_months }),
        ]
            .filter(Boolean)
            .join(' / ');
    }

    function lastDone(interval: Interval): string {
        if (interval.last_done_km === null) {
            return none;
        }

        return [
            `${formatNumber(interval.last_done_km)} km`,
            interval.last_done_date
                ? formatDate(interval.last_done_date)
                : null,
        ]
            .filter(Boolean)
            .join(' · ');
    }

    function nextDue(interval: Interval): string {
        return (
            [
                interval.next_due_km === null
                    ? null
                    : `${formatNumber(interval.next_due_km)} km`,
                interval.next_due_date
                    ? formatDate(interval.next_due_date)
                    : null,
            ]
                .filter(Boolean)
                .join(' · ') || none
        );
    }

    const logged = $derived(
        intervals.filter((interval) => interval.status !== 'never'),
    );
    const groups = $derived(
        [
            { title: null, rows: logged },
            {
                title: t('Needs a baseline'),
                rows: intervals.filter(
                    (interval) => interval.status === 'never',
                ),
            },
        ].filter((group) => group.rows.length > 0),
    );
</script>

{#snippet actions(interval: Interval)}
    {#if interval.status === 'never'}
        <Button
            variant="outline"
            size="sm"
            onclick={() => onSetLastDone(interval.id)}
        >
            {t('Set last done…')}
        </Button>
    {:else}
        <Button
            variant="outline"
            size="sm"
            onclick={() => onMarkDone(interval.id)}
        >
            {t('Mark done')}
        </Button>
    {/if}
    <RowMenu
        label={t('More actions for :name', { name: interval.name })}
        items={[
            {
                label: t('Edit'),
                icon: Pencil,
                onSelect: () => (editing = interval),
            },
            {
                label: t('Delete'),
                icon: Trash2,
                destructive: true,
                onSelect: () => (deleting = interval),
            },
        ]}
    />
{/snippet}

{#snippet previousOwner(interval: Interval)}
    {#if interval.last_done_by_previous_owner}
        <span class="text-muted-foreground">{t('(prev. owner)')}</span>
    {/if}
{/snippet}

<section class="space-y-3">
    <div class="flex items-center justify-between gap-2">
        <h2 class="font-semibold">{t('Intervals')}</h2>
        <Button variant="outline" onclick={() => (editing = 'new')}>
            <Plus class="size-4" />
            {t('Add interval')}
        </Button>
    </div>

    {#if intervals.length === 0}
        <p class="text-muted-foreground">
            {t('No intervals yet. Add them from your service manual, for example Engine oil every 6.000 km or 12 months.')}
        </p>
    {:else}
        <div class="space-y-2 md:hidden">
            {#each groups as group (group.title)}
                {#if group.title}
                    <h3 class="pt-2 text-sm font-medium text-muted-foreground">
                        {t(group.title)}
                    </h3>
                {/if}
                {#each group.rows as interval (interval.id)}
                    <Card class="py-0">
                        <CardContent class="space-y-1 p-4 text-sm">
                            <div class="flex items-center justify-between gap-2">
                                <span
                                    class="min-w-0 truncate text-base font-medium"
                                >
                                    {interval.name}
                                </span>
                                <StatusBadge status={interval.status} />
                            </div>
                            <p class="text-muted-foreground">
                                {t('Every :interval', { interval: every(interval) })}
                                {#if interval.status !== 'never'}
                                    · {t('Last: :done', { done: lastDone(interval) })}
                                    {@render previousOwner(interval)}
                                {/if}
                            </p>
                            {#if interval.status !== 'never'}
                                <div><ServiceLeft {interval} /></div>
                            {/if}
                            <div class="flex items-center justify-end gap-1">
                                {@render actions(interval)}
                            </div>
                        </CardContent>
                    </Card>
                {/each}
            {/each}
        </div>

        <div class="hidden md:block">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>{t('Name')}</TableHead>
                        <TableHead>{t('Every')}</TableHead>
                        <TableHead>{t('Last done')}</TableHead>
                        <TableHead>{t('Next due')}</TableHead>
                        <TableHead>{t('Left')}</TableHead>
                        <TableHead>{t('Status')}</TableHead>
                        <TableHead class="text-right">{t('Actions')}</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {#each groups as group (group.title)}
                        {#if group.title}
                            <TableRow>
                                <TableCell
                                    colspan={7}
                                    class="pt-5 font-medium text-muted-foreground"
                                >
                                    {t(group.title)}
                                </TableCell>
                            </TableRow>
                        {/if}
                        {#each group.rows as interval (interval.id)}
                            <TableRow>
                                <TableCell class="whitespace-normal">
                                    {interval.name}
                                    {#if interval.notes}
                                        <p
                                            class="max-w-xs text-xs break-words whitespace-pre-wrap text-muted-foreground"
                                        >
                                            {interval.notes}
                                        </p>
                                    {/if}
                                </TableCell>
                                <TableCell>{every(interval)}</TableCell>
                                <TableCell class="whitespace-normal">
                                    {lastDone(interval)}
                                    {@render previousOwner(interval)}
                                </TableCell>
                                <TableCell class="whitespace-normal">
                                    {nextDue(interval)}
                                </TableCell>
                                <TableCell><ServiceLeft {interval} /></TableCell>
                                <TableCell>
                                    <StatusBadge status={interval.status} />
                                </TableCell>
                                <TableCell class="text-right">
                                    <div
                                        class="flex items-center justify-end gap-1"
                                    >
                                        {@render actions(interval)}
                                    </div>
                                </TableCell>
                            </TableRow>
                        {/each}
                    {/each}
                </TableBody>
            </Table>
        </div>
    {/if}
</section>

{#if editing}
    <FormDialog
        title={editing === 'new' ? t('Add interval') : t('Edit interval')}
        onClose={() => (editing = null)}
    >
        <ServiceIntervalForm
            {vehicleId}
            interval={editing === 'new' ? null : editing}
            onDone={() => (editing = null)}
        />
    </FormDialog>
{/if}

{#if deleting}
    <ConfirmDeleteDialog
        title={t('Delete :name?', { name: deleting.name })}
        description={t("Maintenance records stay, they just won't be linked to it any more.")}
        form={destroy.form(deleting.id)}
        onClose={() => (deleting = null)}
    />
{/if}
