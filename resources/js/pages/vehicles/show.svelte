<script module lang="ts">
    import { msg, t } from '@/lib/i18n';
    import { index } from '@/routes/vehicles';

    export const layout = {
        breadcrumbs: [{ title: msg('Vehicles'), href: index() }],
    };
</script>

<script lang="ts">
    import { Link, page, router, setLayoutProps } from '@inertiajs/svelte';
    import Archive from '@lucide/svelte/icons/archive';
    import ArchiveRestore from '@lucide/svelte/icons/archive-restore';
    import Ellipsis from '@lucide/svelte/icons/ellipsis';
    import HandCoins from '@lucide/svelte/icons/hand-coins';
    import Pencil from '@lucide/svelte/icons/pencil';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import Upload from '@lucide/svelte/icons/upload';
    import Undo2 from '@lucide/svelte/icons/undo-2';
    import { tick } from 'svelte';
    import AppHead from '@/components/AppHead.svelte';
    import ConfirmDeleteDialog from '@/components/ConfirmDeleteDialog.svelte';
    import FormDialog from '@/components/FormDialog.svelte';
    import ExpenseList from '@/components/ledger/ExpenseList.svelte';
    import RecurringList from '@/components/ledger/RecurringList.svelte';
    import {
        fuelTypeLabels,
        vehicleTypeLabels,
    } from '@/components/vehicles/labels';
    import FuelList from '@/components/vehicles/FuelList.svelte';
    import MaintenanceList from '@/components/vehicles/MaintenanceList.svelte';
    import OdometerList from '@/components/vehicles/OdometerList.svelte';
    import SaleForm from '@/components/vehicles/SaleForm.svelte';
    import VehicleForm from '@/components/vehicles/VehicleForm.svelte';
    import VehicleOverview from '@/components/vehicles/VehicleOverview.svelte';
    import FilesTab from '@/components/vehicles/FilesTab.svelte';
    import { filesOf } from '@/components/vehicles/files';
    import type { VehicleFile } from '@/components/vehicles/files';
    import { Badge } from '@/components/ui/badge';
    import { Button } from '@/components/ui/button';
    import {
        DropdownMenu,
        DropdownMenuContent,
        DropdownMenuItem,
        DropdownMenuSeparator,
        DropdownMenuTrigger,
    } from '@/components/ui/dropdown-menu';
    import {
        Tabs,
        TabsContent,
        TabsList,
        TabsTrigger,
    } from '@/components/ui/tabs';
    import { formatNumber } from '@/lib/format';
    import { thumbnail } from '@/routes/attachments';
    import { destroy, show } from '@/routes/vehicles';
    import { destroy as restore, store as archive } from '@/routes/vehicles/archive';
    import { create as importPage } from '@/routes/vehicles/import';
    import { destroy as undoSale } from '@/routes/vehicles/sale';

    let {
        vehicle,
        fuel_entries,
        average_consumption,
        maintenance_records,
        recurring_expenses,
        readings,
        expenses,
        categories,
        stats,
        attachments,
        fuel_grades,
        stations,
        service_intervals,
    }: App.Modules.Vehicles.Data.VehicleShowData = $props();

    const files = $derived<VehicleFile[]>([
        ...attachments.map((attachment) => ({
            attachment,
            label: msg('Gallery'),
            tab: 'files',
            record: `vehicle-${vehicle.id}`,
            date: attachment.added_on,
        })),
        ...filesOf(fuel_entries, 'fuel_entry', 'fuel', msg('Fuel'), (r) => r.date),
        ...filesOf(
            maintenance_records,
            'maintenance_record',
            'maintenance',
            msg('Maintenance'),
            // Undated work by a previous owner sorts as oldest.
            (r) => r.date ?? '',
        ),
        ...filesOf(
            readings,
            'odometer_reading',
            'odometer',
            msg('Odometer'),
            (r) => r.date,
        ),
        ...filesOf(expenses, 'expense', 'expenses', msg('Expense'), (r) => r.date),
        ...filesOf(
            recurring_expenses,
            'recurring_expense',
            'recurring',
            msg('Recurring'),
            (r) => r.start_date,
        ),
    ]);

    /** Opens the record's tab and focuses its paperclip. */
    async function showSource(file: VehicleFile) {
        tab = file.tab;
        await tick();

        const button = [
            ...document.querySelectorAll<HTMLElement>(
                `[data-record="${file.record}"] button`,
            ),
        ].find((element) => element.offsetParent !== null);
        button?.scrollIntoView({ block: 'center' });
        button?.focus({ preventScroll: true });
    }

    $effect(() => {
        setLayoutProps({
            breadcrumbs: [
                { title: msg('Vehicles'), href: index() },
                { title: vehicle.name, href: show(vehicle.id), literal: true },
            ],
        });
    });

    let editing = $state(false);
    let deleting = $state(false);
    let selling = $state(false);
    let undoingSale = $state(false);
    const tabs = [
        { value: 'overview', label: msg('Overview') },
        { value: 'fuel', label: msg('Fuel') },
        { value: 'maintenance', label: msg('Maintenance') },
        { value: 'odometer', label: msg('Odometer') },
        { value: 'expenses', label: msg('Expenses') },
        { value: 'recurring', label: msg('Recurring') },
        { value: 'files', label: msg('Files') },
    ];
    const tabValues = tabs.map((option) => option.value);

    function tabFromUrl(): string {
        const requested = new URL(page.url, 'http://local').searchParams.get(
            'tab',
        );

        return requested !== null && tabValues.includes(requested)
            ? requested
            : 'overview';
    }

    // Read once on mount; switching tabs afterwards is local state.
    // svelte-ignore state_referenced_locally
    let tab = $state(tabFromUrl());
    const subtitle = $derived.by(() => {
        const parts = [
            vehicle.year?.toString(),
            vehicle.make,
            vehicle.model,
        ].filter((part): part is string => Boolean(part));
        const name = vehicle.name.toLowerCase();

        return parts.every((part) => name.includes(part.toLowerCase()))
            ? ''
            : parts.join(' ');
    });

    function toggleArchive() {
        router.visit(
            vehicle.is_archived ? restore(vehicle.id) : archive(vehicle.id),
            { preserveScroll: true, preserveState: true },
        );
    }
</script>

<AppHead title={vehicle.name} />

<div class="flex flex-1 flex-col gap-4 p-4">
    <div class="flex items-start gap-4">
        {#if vehicle.cover_id !== null}
            <img
                src={thumbnail.url(vehicle.cover_id)}
                alt={t(':name cover', { name: vehicle.name })}
                class="h-20 w-28 shrink-0 rounded-lg object-cover md:h-24 md:w-36"
            />
        {/if}
        <div class="min-w-0 flex-1 space-y-1">
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="truncate text-xl font-semibold">{vehicle.name}</h1>
                {#if vehicle.sold_date}
                    <Badge variant="secondary">{t('Sold')}</Badge>
                {/if}
                {#if vehicle.is_archived}
                    <Badge variant="secondary">{t('Archived')}</Badge>
                {/if}
            </div>
            {#if subtitle}
                <p class="text-sm">{subtitle}</p>
            {/if}
            <p class="text-sm text-muted-foreground">
                {t(vehicleTypeLabels[vehicle.type])} ·
                {t(fuelTypeLabels[vehicle.fuel_type])}
                {#if vehicle.license_plate}· {vehicle.license_plate}{/if}
                · {formatNumber(vehicle.current_odometer_km)} km
            </p>
            <div class="flex flex-wrap gap-2">
                <Button
                    variant="outline"
                    size="sm"
                    onclick={() => (editing = true)}
                >
                    <Pencil class="size-4" />
                    {t('Edit')}
                </Button>
                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        {#snippet children(props)}
                            <Button
                                {...props}
                                variant="outline"
                                size="icon"
                                class="size-8"
                                aria-label={t('More actions')}
                            >
                                <Ellipsis class="size-4" />
                            </Button>
                        {/snippet}
                    </DropdownMenuTrigger>
                    <!-- Without a cover the button sits at the left edge of a phone. -->
                    <DropdownMenuContent
                        align={vehicle.cover_id === null ? 'start' : 'end'}
                        sideOffset={4}
                        class="w-max whitespace-nowrap"
                    >
                        <DropdownMenuItem asChild>
                            {#snippet children(props)}
                                <button
                                    type="button"
                                    class={props.class}
                                    onclick={() => {
                                        props.onClick?.();
                                        toggleArchive();
                                    }}
                                >
                                    {#if vehicle.is_archived}
                                        <ArchiveRestore class="mr-2 size-4" />
                                        {t('Restore')}
                                    {:else}
                                        <Archive class="mr-2 size-4" />
                                        {t('Archive')}
                                    {/if}
                                </button>
                            {/snippet}
                        </DropdownMenuItem>
                        <DropdownMenuItem asChild>
                            {#snippet children(props)}
                                <button
                                    type="button"
                                    class={props.class}
                                    onclick={() => {
                                        props.onClick?.();
                                        selling = true;
                                    }}
                                >
                                    <HandCoins class="mr-2 size-4" />
                                    {vehicle.sold_date
                                        ? t('Edit sale')
                                        : t('Mark as sold')}
                                </button>
                            {/snippet}
                        </DropdownMenuItem>
                        <DropdownMenuItem asChild>
                            {#snippet children(props)}
                                <Link {...props} href={importPage(vehicle.id)} class={props.class}>
                                    <Upload class="mr-2 size-4" />
                                    {t('Import fill-ups')}
                                </Link>
                            {/snippet}
                        </DropdownMenuItem>
                        {#if vehicle.sold_date}
                            <DropdownMenuItem asChild>
                                {#snippet children(props)}
                                    <button
                                        type="button"
                                        class={props.class}
                                        onclick={() => {
                                            props.onClick?.();
                                            undoingSale = true;
                                        }}
                                    >
                                        <Undo2 class="mr-2 size-4" />
                                        {t('Undo sale')}
                                    </button>
                                {/snippet}
                            </DropdownMenuItem>
                        {/if}
                        <DropdownMenuSeparator />
                        <DropdownMenuItem asChild class="text-destructive">
                            {#snippet children(props)}
                                <button
                                    type="button"
                                    class={props.class}
                                    onclick={() => {
                                        props.onClick?.();
                                        deleting = true;
                                    }}
                                >
                                    <Trash2 class="mr-2 size-4" />
                                    {t('Delete')}
                                </button>
                            {/snippet}
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
        </div>
    </div>

    <Tabs bind:value={tab}>
        <TabsList class="grid h-auto w-full grid-cols-4 md:flex md:h-9 md:w-fit">
            {#each tabs as option (option.value)}
                <TabsTrigger
                    value={option.value}
                    class="h-8 px-1 text-xs md:h-full md:px-3 md:text-sm"
                >
                    {t(option.label)}
                </TabsTrigger>
            {/each}
        </TabsList>
        <TabsContent value="overview">
            <VehicleOverview
                {stats}
                {vehicle}
                intervals={service_intervals}
                onOpenMaintenance={() => (tab = 'maintenance')}
            />
        </TabsContent>
        <TabsContent value="fuel">
            <FuelList
                {vehicle}
                entries={fuel_entries}
                average={average_consumption}
                fuelGrades={fuel_grades}
                {stations}
            />
        </TabsContent>
        <TabsContent value="maintenance">
            <MaintenanceList
                {vehicle}
                records={maintenance_records}
                intervals={service_intervals}
            />
        </TabsContent>
        <TabsContent value="odometer">
            <OdometerList {vehicle} {readings} />
        </TabsContent>
        <TabsContent value="expenses">
            <ExpenseList {expenses} {categories} vehicleId={vehicle.id} />
        </TabsContent>
        <TabsContent value="recurring">
            <RecurringList
                items={recurring_expenses}
                {categories}
                vehicleId={vehicle.id}
            />
        </TabsContent>
        <TabsContent value="files">
            <FilesTab vehicleId={vehicle.id} {files} onSource={showSource} />
        </TabsContent>
    </Tabs>
</div>

{#if editing}
    <FormDialog title={t('Edit vehicle')} onClose={() => (editing = false)}>
        <VehicleForm {vehicle} onDone={() => (editing = false)} />
    </FormDialog>
{/if}

{#if selling}
    <FormDialog
        title={vehicle.sold_date ? t('Edit sale') : t('Mark as sold')}
        onClose={() => (selling = false)}
    >
        <SaleForm {vehicle} onDone={() => (selling = false)} />
    </FormDialog>
{/if}

{#if undoingSale}
    <ConfirmDeleteDialog
        title={t('Undo the sale?')}
        description={t('The vehicle becomes active again and the final odometer reading is removed.')}
        confirmLabel={t('Undo sale')}
        form={undoSale.form(vehicle.id)}
        onClose={() => (undoingSale = false)}
    />
{/if}

{#if deleting}
    <ConfirmDeleteDialog
        title={t('Delete :name?', { name: vehicle.name })}
        description={t('This also deletes all its entries, readings and expenses. It cannot be undone. Archive it instead to keep the history.')}
        form={destroy.form(vehicle.id)}
        onClose={() => (deleting = false)}
    />
{/if}
