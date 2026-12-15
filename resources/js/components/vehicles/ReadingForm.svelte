<script lang="ts">
    import { t } from '@/lib/i18n';
    import { Form } from '@inertiajs/svelte';
    import InputError from '@/components/InputError.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Textarea } from '@/components/ui/textarea';
    import { today } from '@/lib/format';
    import { update } from '@/routes/odometer-readings';
    import { store } from '@/routes/vehicles/odometer-readings';
    import OdometerInput from './OdometerInput.svelte';

    let {
        reading,
        vehicle,
        onDone,
    }: {
        reading: App.Modules.Vehicles.Data.OdometerReadingData | null;
        vehicle: App.Modules.Vehicles.Data.VehicleData;
        onDone: () => void;
    } = $props();
</script>

<Form
    {...reading ? update.form(reading.id) : store.form(vehicle.id)}
    class="space-y-4"
    options={{ preserveScroll: true }}
    onSuccess={onDone}
>
    {#snippet children({ errors, processing })}
        <OdometerInput
            initial={reading?.odometer_km}
            warnBelow={reading ? null : vehicle.current_odometer_km}
            error={errors.odometer_km}
        />

        <div class="grid gap-2">
            <Label for="date">{t('Date')}</Label>
            <Input
                id="date"
                name="date"
                type="date"
                value={reading?.date ?? today()}
                required
            />
            <InputError message={errors.date} />
        </div>

        <div class="grid gap-2">
            <Label for="notes">{t('Notes')}</Label>
            <Textarea id="notes" name="notes" value={reading?.notes ?? ''} />
            <InputError message={errors.notes} />
        </div>

        <div class="flex justify-end gap-2">
            <Button variant="secondary" onclick={onDone}>{t('Cancel')}</Button>
            <Button type="submit" disabled={processing}>{t('Save')}</Button>
        </div>
    {/snippet}
</Form>
