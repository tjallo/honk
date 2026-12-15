<script lang="ts">
    import { t } from '@/lib/i18n';
    import { Form } from '@inertiajs/svelte';
    import InputError from '@/components/InputError.svelte';
    import RemindersInput from '@/components/reminders/RemindersInput.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Textarea } from '@/components/ui/textarea';
    import VehicleSelect from '@/components/vehicles/VehicleSelect.svelte';
    import { store, update } from '@/routes/documents';

    let {
        document,
        vehicles,
        onDone,
    }: {
        document: App.Modules.Documents.Data.DocumentData | null;
        vehicles: App.Modules.Vehicles.Data.VehicleOptionData[];
        onDone: () => void;
    } = $props();
</script>

<Form
    {...document ? update.form(document.id) : store.form()}
    class="space-y-4"
    options={{ preserveScroll: true }}
    onSuccess={onDone}
>
    {#snippet children({ errors, processing })}
        <div class="grid gap-2">
            <Label for="title">{t('Title')}</Label>
            <Input
                id="title"
                name="title"
                placeholder={t('Driving licence')}
                value={document?.title}
                required
            />
            <InputError message={errors.title} />
        </div>

        <VehicleSelect
            {vehicles}
            selected={document?.vehicle_id}
            error={errors.vehicle_id}
        />

        <div class="grid gap-2">
            <Label for="expires_on">{t('Expires on (optional)')}</Label>
            <Input
                id="expires_on"
                name="expires_on"
                type="date"
                value={document?.expires_on ?? ''}
            />
            <InputError message={errors.expires_on} />
        </div>

        <RemindersInput initial={document?.reminders ?? null} {errors} />

        <div class="grid gap-2">
            <Label for="notes">{t('Notes')}</Label>
            <Textarea id="notes" name="notes" value={document?.notes ?? ''} />
            <InputError message={errors.notes} />
        </div>

        <div class="flex justify-end gap-2">
            <Button variant="secondary" onclick={onDone}>{t('Cancel')}</Button>
            <Button type="submit" disabled={processing}>{t('Save')}</Button>
        </div>
    {/snippet}
</Form>
