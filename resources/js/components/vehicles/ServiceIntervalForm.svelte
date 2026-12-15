<script lang="ts">
    import { t } from '@/lib/i18n';
    import { Form } from '@inertiajs/svelte';
    import InputError from '@/components/InputError.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Textarea } from '@/components/ui/textarea';
    import { update } from '@/routes/service-intervals';
    import { store } from '@/routes/vehicles/service-intervals';

    let {
        vehicleId,
        interval,
        onDone,
    }: {
        vehicleId: number;
        interval: App.Modules.Vehicles.Data.ServiceIntervalData | null;
        onDone: () => void;
    } = $props();

    const noSpinner =
        '[appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none';
</script>

<Form
    {...interval ? update.form(interval.id) : store.form(vehicleId)}
    class="space-y-4"
    options={{ preserveScroll: true }}
    onSuccess={onDone}
>
    {#snippet children({ errors, processing })}
        <div class="grid gap-2">
            <Label for="name">{t('Name')}</Label>
            <Input
                id="name"
                name="name"
                placeholder={t('Engine oil')}
                value={interval?.name}
                required
            />
            <InputError message={errors.name} />
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div class="grid min-w-0 grid-cols-1 content-start gap-2">
                <Label for="every_km">{t('Every (km)')}</Label>
                <Input
                    id="every_km"
                    name="every_km"
                    type="number"
                    inputmode="numeric"
                    min="1"
                    class={noSpinner}
                    value={interval?.every_km ?? ''}
                />
                <InputError message={errors.every_km} />
            </div>
            <div class="grid min-w-0 grid-cols-1 content-start gap-2">
                <Label for="every_months">{t('Every (months)')}</Label>
                <Input
                    id="every_months"
                    name="every_months"
                    type="number"
                    inputmode="numeric"
                    min="1"
                    class={noSpinner}
                    value={interval?.every_months ?? ''}
                />
                <InputError message={errors.every_months} />
            </div>
        </div>

        <div class="grid gap-2">
            <Label for="notes">{t('Notes')}</Label>
            <Textarea id="notes" name="notes" value={interval?.notes ?? ''} />
            <InputError message={errors.notes} />
        </div>

        <div class="flex justify-end gap-2">
            <Button variant="secondary" onclick={onDone}>{t('Cancel')}</Button>
            <Button type="submit" disabled={processing}>{t('Save')}</Button>
        </div>
    {/snippet}
</Form>
