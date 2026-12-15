<script lang="ts">
    import { t } from '@/lib/i18n';
    import { Form } from '@inertiajs/svelte';
    import InputError from '@/components/InputError.svelte';
    import { Button } from '@/components/ui/button';
    import { Checkbox } from '@/components/ui/checkbox';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Textarea } from '@/components/ui/textarea';
    import { centsToInput, today } from '@/lib/format';
    import { update } from '@/routes/maintenance-records';
    import { store } from '@/routes/vehicles/maintenance-records';
    import OdometerInput from './OdometerInput.svelte';

    let {
        vehicle,
        record,
        intervals,
        preselected = [],
        baseline = false,
        onDone,
    }: {
        vehicle: App.Modules.Vehicles.Data.VehicleData;
        record: App.Modules.Vehicles.Data.MaintenanceRecordData | null;
        intervals: App.Modules.Vehicles.Data.ServiceIntervalData[];
        /** Ticked in a new record. */
        preselected?: number[];
        /** Filling in the past: nothing is assumed about today. */
        baseline?: boolean;
        onDone: () => void;
    } = $props();

    // The form is remounted each time the dialog opens.
    // svelte-ignore state_referenced_locally
    let done = $state<number[]>(record?.service_interval_ids ?? [...preselected]);
    // svelte-ignore state_referenced_locally
    let previousOwner = $state(record?.by_previous_owner ?? false);
    // svelte-ignore state_referenced_locally
    let date = $state(record ? (record.date ?? '') : baseline ? '' : today());

    function toggle(id: number, checked: boolean) {
        done = checked ? [...done, id] : done.filter((other) => other !== id);
    }

    function setPreviousOwner(checked: boolean) {
        previousOwner = checked;

        // Today is a poor guess for work done before you owned it.
        if (!record && !baseline) {
            date = checked ? '' : today();
        }
    }
</script>

<Form
    {...record ? update.form(record.id) : store.form(vehicle.id)}
    class="space-y-4"
    options={{ preserveScroll: true }}
    onSuccess={onDone}
>
    {#snippet children({ errors, processing })}
        {#if intervals.length > 0}
            <fieldset class="grid gap-2">
                <legend class="mb-2 text-sm font-medium">
                    {t('Done in this service')}
                </legend>
                {#each intervals as interval (interval.id)}
                    <Label
                        for="interval-{interval.id}"
                        class="flex items-center gap-3 py-1 font-normal"
                    >
                        <Checkbox
                            id="interval-{interval.id}"
                            class="size-5"
                            checked={done.includes(interval.id)}
                            onclick={() =>
                                toggle(
                                    interval.id,
                                    !done.includes(interval.id),
                                )}
                        />
                        {interval.name}
                    </Label>
                {/each}
                {#each done as id (id)}
                    <input
                        type="hidden"
                        name="service_interval_ids[]"
                        value={id}
                    />
                {/each}
                <InputError message={errors['service_interval_ids.0']} />
            </fieldset>
        {/if}

        <div class="grid gap-2">
            <Label for="title">{t('What was done')}</Label>
            <Input
                id="title"
                name="title"
                value={record?.title}
                placeholder={intervals.length > 0
                    ? t('Filled from the ticked items')
                    : undefined}
            />
            <InputError message={errors.title} />
        </div>

        <div class="space-y-1">
            <Label for="by_previous_owner" class="flex items-center gap-3 py-1">
                <Checkbox
                    id="by_previous_owner"
                    class="size-5"
                    checked={previousOwner}
                    onclick={() => setPreviousOwner(!previousOwner)}
                />
                {baseline ? t('Unknown / previous owner') : t('Done by previous owner')}
            </Label>
            {#if previousOwner}
                <p class="text-xs text-muted-foreground">
                    {t('No cost and no odometer reading are recorded.')}
                </p>
            {/if}
            <input
                type="hidden"
                name="by_previous_owner"
                value={previousOwner ? 1 : 0}
            />
        </div>

        {#if !previousOwner}
            <div class="grid gap-2">
                <Label for="amount">{t('Cost (optional)')}</Label>
                <div class="relative">
                    <span
                        class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-muted-foreground"
                    >
                        €
                    </span>
                    <Input
                        id="amount"
                        name="amount"
                        class="pl-7"
                        inputmode="decimal"
                        placeholder="12,50"
                        value={record && record.amount_cents !== null
                            ? centsToInput(record.amount_cents)
                            : ''}
                    />
                </div>
                <InputError message={errors.amount} />
            </div>
        {/if}

        <OdometerInput
            initial={record?.odometer_km}
            warnBelow={record || previousOwner || baseline
                ? null
                : vehicle.current_odometer_km}
            error={errors.odometer_km}
        />

        <div class="grid gap-2">
            <Label for="date">{t('Date')}</Label>
            <Input
                id="date"
                name="date"
                type="date"
                bind:value={date}
                required={!previousOwner}
            />
            {#if previousOwner}
                <p class="text-xs text-muted-foreground">
                    {t("Leave empty if you don't know.")}
                </p>
            {/if}
            <InputError message={errors.date} />
        </div>

        <div class="grid gap-2">
            <Label for="notes">{t('Notes')}</Label>
            <Textarea id="notes" name="notes" value={record?.notes ?? ''} />
            <InputError message={errors.notes} />
        </div>

        <div class="flex justify-end gap-2">
            <Button variant="secondary" onclick={onDone}>{t('Cancel')}</Button>
            <Button type="submit" disabled={processing}>{t('Save')}</Button>
        </div>
    {/snippet}
</Form>
