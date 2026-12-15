<script lang="ts">
    import { t } from '@/lib/i18n';
    import { Form, Link } from '@inertiajs/svelte';
    import InputError from '@/components/InputError.svelte';
    import { Button } from '@/components/ui/button';
    import { Checkbox } from '@/components/ui/checkbox';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import {
        Select,
        SelectContent,
        SelectItem,
        SelectTrigger,
    } from '@/components/ui/select';
    import { Textarea } from '@/components/ui/textarea';
    import { centsToInput, today } from '@/lib/format';
    import { update } from '@/routes/fuel-entries';
    import { index as fuelGradesPage } from '@/routes/fuel-grades';
    import { store } from '@/routes/vehicles/fuel-entries';
    import OdometerInput from './OdometerInput.svelte';

    let {
        vehicles,
        selectedId,
        entry = null,
        fuelGrades,
        stations,
        onDone,
        onVehicleChange,
    }: {
        /** The vehicles to choose from; one means there is nothing to choose. */
        vehicles: App.Modules.Vehicles.Data.VehicleData[];
        selectedId: number;
        entry?: App.Modules.Vehicles.Data.FuelEntryData | null;
        fuelGrades: App.Modules.Vehicles.Data.FuelGradeData[];
        stations: string[];
        onDone?: () => void;
        onVehicleChange?: (vehicleId: number) => void;
    } = $props();

    // The form is remounted each time it is shown.
    // svelte-ignore state_referenced_locally
    let vehicleId = $state(selectedId.toString());
    // svelte-ignore state_referenced_locally
    let missed = $state(entry?.missed_previous ?? false);
    // svelte-ignore state_referenced_locally
    let full = $state(entry?.is_full ?? true);
    // svelte-ignore state_referenced_locally
    let gradeId = $state(
        gradeValue(
            entry
                ? entry.fuel_grade_id
                : vehicles.find((option) => option.id === selectedId)
                      ?.last_fuel_grade_id,
        ),
    );
    // svelte-ignore state_referenced_locally
    let showNotes = $state(Boolean(entry?.notes));

    const vehicle = $derived(
        vehicles.find((option) => option.id.toString() === vehicleId),
    );
    // Grades for this vehicle's fuel, the ones for every fuel, and the one already on the entry.
    const grades = $derived(
        fuelGrades.filter(
            (grade) =>
                grade.fuel_type === null ||
                grade.fuel_type === vehicle?.fuel_type ||
                grade.id === entry?.fuel_grade_id,
        ),
    );
    // A grade left over from another vehicle or fuel is not sent.
    const chosenGrade = $derived(
        grades.some((grade) => grade.id.toString() === gradeId)
            ? gradeId
            : 'none',
    );
    const gradeName = $derived(
        grades.find((grade) => grade.id.toString() === gradeId)?.name,
    );
    const big = 'h-12 text-lg';

    function gradeValue(id: number | null | undefined): string {
        return id?.toString() ?? 'none';
    }

    function changeVehicle(value: string) {
        onVehicleChange?.(Number(value));

        if (!entry) {
            gradeId = gradeValue(
                vehicles.find((option) => option.id.toString() === value)
                    ?.last_fuel_grade_id,
            );
        }
    }
</script>

<Form
    {...entry ? update.form(entry.id) : store.form(Number(vehicleId))}
    class="space-y-4"
    options={{ preserveScroll: true }}
    onSuccess={onDone}
>
    {#snippet children({ errors, processing })}
        {#if vehicles.length > 1}
            <div class="grid gap-2">
                <Label for="vehicle">{t('Vehicle')}</Label>
                <Select bind:value={vehicleId} onValueChange={changeVehicle}>
                    <SelectTrigger id="vehicle" class="w-full">
                        {vehicle?.name}
                    </SelectTrigger>
                    <SelectContent>
                        {#each vehicles as option (option.id)}
                            <SelectItem
                                value={option.id.toString()}
                                label={option.name}
                            />
                        {/each}
                    </SelectContent>
                </Select>
            </div>
        {/if}

        <div class="grid gap-2">
            <Label for="date">{t('Date')}</Label>
            <Input
                id="date"
                name="date"
                type="date"
                class={big}
                value={entry?.date ?? today()}
                required
            />
            <InputError message={errors.date} />
        </div>

        <OdometerInput
            class={big}
            initial={entry?.odometer_km}
            required={false}
            warnBelow={entry ? null : (vehicle?.current_odometer_km ?? null)}
            error={errors.odometer_km}
        />

        <div class="grid grid-cols-2 gap-3">
            <div class="grid content-start gap-2">
                <Label for="litres">{t('Litres')}</Label>
                <Input
                    id="litres"
                    name="litres"
                    class={big}
                    inputmode="decimal"
                    placeholder="12,50"
                    value={entry?.litres?.toString().replace('.', ',') ?? ''}
                />
                <InputError message={errors.litres} />
            </div>
            <div class="grid content-start gap-2">
                <Label for="amount">{t('Total price (€)')}</Label>
                <Input
                    id="amount"
                    name="amount"
                    class={big}
                    inputmode="decimal"
                    placeholder="25,00"
                    value={entry && entry.amount_cents !== null
                        ? centsToInput(entry.amount_cents)
                        : ''}
                />
                <InputError message={errors.amount} />
            </div>
        </div>

        <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
            {#if grades.length > 0}
                <div class="grid content-start gap-2">
                    <Label for="fuel_grade_id">{t('Grade')}</Label>
                    <Select bind:value={gradeId}>
                        <SelectTrigger id="fuel_grade_id" class="w-full">
                            {gradeName ?? t('No grade')}
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="none" label={t('No grade')} />
                            {#each grades as grade (grade.id)}
                                <SelectItem
                                    value={grade.id.toString()}
                                    label={grade.name}
                                />
                            {/each}
                        </SelectContent>
                    </Select>
                    <InputError message={errors.fuel_grade_id} />
                </div>
            {/if}
            <input
                type="hidden"
                name="fuel_grade_id"
                value={chosenGrade === 'none' ? '' : chosenGrade}
            />
            <div class="grid content-start gap-2">
                <Label for="station">{t('Station')}</Label>
                <Input
                    id="station"
                    name="station"
                    list="stations"
                    autocomplete="off"
                    value={entry?.station ?? ''}
                />
                <datalist id="stations">
                    {#each stations as station (station)}
                        <option value={station}></option>
                    {/each}
                </datalist>
                <InputError message={errors.station} />
            </div>
        </div>
        {#if grades.length === 0}
            <Link
                href={fuelGradesPage()}
                class="block text-sm text-muted-foreground underline"
            >
                {t('Add fuel grades in Settings')}
            </Link>
        {/if}

        <Label for="is_full" class="flex items-center gap-3 py-1">
            <Checkbox id="is_full" class="size-6" bind:checked={full} />
            <span class="grid gap-1">
                <span>{t('Full tank')}</span>
                <span class="text-xs font-normal text-muted-foreground">
                    {t("Untick if you didn't fill up completely.")}
                </span>
            </span>
        </Label>
        <input type="hidden" name="is_full" value={full ? 1 : 0} />

        <Label for="missed_previous" class="flex items-center gap-3 py-1">
            <Checkbox
                id="missed_previous"
                class="size-6"
                bind:checked={missed}
            />
            <span>{t('I missed logging a fill-up before this one')}</span>
        </Label>
        <input type="hidden" name="missed_previous" value={missed ? 1 : 0} />

        {#if showNotes}
            <div class="grid gap-2">
                <Label for="notes">{t('Notes')}</Label>
                <Textarea id="notes" name="notes" value={entry?.notes ?? ''} />
                <InputError message={errors.notes} />
            </div>
        {:else}
            <Button variant="link" class="px-0" onclick={() => (showNotes = true)}>
                {t('Add notes')}
            </Button>
        {/if}

        <Button
            type="submit"
            size="lg"
            class="h-12 w-full text-base"
            disabled={processing}
        >
            {t('Save fill-up')}
        </Button>
        <p class="text-center text-sm text-muted-foreground">
            {t('Leave fields empty to save as a draft and finish later.')}
        </p>
    {/snippet}
</Form>
