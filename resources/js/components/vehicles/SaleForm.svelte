<script lang="ts">
    import { t } from '@/lib/i18n';
    import { Form } from '@inertiajs/svelte';
    import InputError from '@/components/InputError.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { centsToInput, today } from '@/lib/format';
    import { store, update } from '@/routes/vehicles/sale';
    import OdometerInput from './OdometerInput.svelte';

    let {
        vehicle,
        onDone,
    }: {
        vehicle: App.Modules.Vehicles.Data.VehicleData;
        onDone: () => void;
    } = $props();
</script>

<Form
    {...vehicle.sold_date ? update.form(vehicle.id) : store.form(vehicle.id)}
    class="space-y-4"
    options={{ preserveScroll: true }}
    onSuccess={onDone}
>
    {#snippet children({ errors, processing })}
        <div class="grid gap-2">
            <Label for="sold_date">{t('Sold on')}</Label>
            <Input
                id="sold_date"
                name="sold_date"
                type="date"
                value={vehicle.sold_date ?? today()}
                required
            />
            <InputError message={errors.sold_date} />
        </div>

        <div class="grid gap-2">
            <Label for="sale_price">{t('Sold for')}</Label>
            <div class="relative">
                <span
                    class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-muted-foreground"
                >
                    €
                </span>
                <Input
                    id="sale_price"
                    name="sale_price"
                    class="pl-7"
                    inputmode="decimal"
                    value={vehicle.sale_price_cents === null
                        ? ''
                        : centsToInput(vehicle.sale_price_cents)}
                />
            </div>
            <InputError message={errors.sale_price} />
        </div>

        <OdometerInput
            label={t('Final odometer (km)')}
            initial={vehicle.sale_odometer_km ?? vehicle.current_odometer_km}
            error={errors.odometer_km}
        />

        <div class="flex justify-end gap-2">
            <Button variant="secondary" onclick={onDone}>{t('Cancel')}</Button>
            <Button type="submit" disabled={processing}>{t('Save')}</Button>
        </div>
    {/snippet}
</Form>
