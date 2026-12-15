<script lang="ts">
    import { msg, t } from '@/lib/i18n';
    import { Form } from '@inertiajs/svelte';
    import InputError from '@/components/InputError.svelte';
    import RemindersInput from '@/components/reminders/RemindersInput.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import {
        Select,
        SelectContent,
        SelectItem,
        SelectTrigger,
    } from '@/components/ui/select';
    import VehicleSelect from '@/components/vehicles/VehicleSelect.svelte';
    import { centsToInput, today } from '@/lib/format';
    import { store, update } from '@/routes/recurring';
    import { intervalLabels } from './intervals';

    let {
        recurring,
        categories,
        vehicles,
        vehicleId,
        onDone,
    }: {
        recurring: App.Modules.Ledger.Data.RecurringExpenseData | null;
        categories: App.Modules.Ledger.Data.CategoryData[];
        vehicles: App.Modules.Vehicles.Data.VehicleOptionData[];
        /** Set on a vehicle page: the entry then belongs to that vehicle. */
        vehicleId: number | null;
        onDone: () => void;
    } = $props();

    // The form is remounted each time the dialog opens.
    // svelte-ignore state_referenced_locally
    let categoryId = $state(recurring?.category_id.toString() ?? '');
    // svelte-ignore state_referenced_locally
    let interval = $state<string>(recurring?.interval ?? 'monthly');
    // svelte-ignore state_referenced_locally
    let paid = $state<string>(recurring?.paid ?? 'in_advance');
    const paidLabels: Record<App.Modules.Ledger.Enums.PaidTiming, string> = {
        in_advance: msg('In advance'),
        afterwards: msg('Afterwards'),
    };

    const categoryName = $derived(
        categories.find((category) => category.id.toString() === categoryId)
            ?.name,
    );
    const locked = $derived(recurring?.has_entries ?? false);
</script>

<Form
    {...recurring ? update.form(recurring.id) : store.form()}
    class="space-y-4"
    options={{ preserveScroll: true }}
    onSuccess={onDone}
>
    {#snippet children({ errors, processing })}
        <div class="grid gap-2">
            <Label for="description">{t('Description')}</Label>
            <Input
                id="description"
                name="description"
                value={recurring?.description}
                required
            />
            <InputError message={errors.description} />
        </div>

        <div class="grid gap-2">
            <Label for="amount">{t('Amount (€)')}</Label>
            <Input
                id="amount"
                name="amount"
                inputmode="decimal"
                placeholder="12,50"
                value={recurring ? centsToInput(recurring.amount_cents) : ''}
                required
            />
            {#if recurring}
                <p class="text-xs text-muted-foreground">
                    {t('Changes only apply to entries created from now on.')}
                </p>
            {/if}
            <InputError message={errors.amount} />
        </div>

        <div class="grid gap-2">
            <Label for="category_id">{t('Category')}</Label>
            <Select name="category_id" bind:value={categoryId}>
                <SelectTrigger id="category_id" class="w-full">
                    {categoryName ?? t('Choose a category')}
                </SelectTrigger>
                <SelectContent>
                    {#each categories as category (category.id)}
                        <SelectItem
                            value={category.id.toString()}
                            label={category.name}
                        />
                    {/each}
                </SelectContent>
            </Select>
            <InputError message={errors.category_id} />
        </div>

        {#if vehicleId !== null}
            <input type="hidden" name="vehicle_id" value={vehicleId} />
        {:else}
            <VehicleSelect
                {vehicles}
                selected={recurring?.vehicle_id}
                error={errors.vehicle_id}
            />
        {/if}

        <div class="grid gap-2">
            <Label for="interval">{t('Repeats')}</Label>
            <Select bind:value={interval} disabled={locked}>
                <SelectTrigger id="interval" class="w-full">
                    {t(intervalLabels[interval as App.Modules.Ledger.Enums.Interval])}
                </SelectTrigger>
                <SelectContent>
                    {#each Object.entries(intervalLabels) as [value, label] (value)}
                        <SelectItem {value} label={t(label)} />
                    {/each}
                </SelectContent>
            </Select>
            <input type="hidden" name="interval" value={interval} />
            <InputError message={errors.interval} />
        </div>

        <div class="grid gap-2">
            <Label for="paid">{t('Paid')}</Label>
            <Select bind:value={paid}>
                <SelectTrigger id="paid" class="w-full">
                    {t(paidLabels[paid as App.Modules.Ledger.Enums.PaidTiming])}
                </SelectTrigger>
                <SelectContent>
                    {#each Object.entries(paidLabels) as [value, label] (value)}
                        <SelectItem {value} label={t(label)} />
                    {/each}
                </SelectContent>
            </Select>
            <input type="hidden" name="paid" value={paid} />
            <p class="text-xs text-muted-foreground">
                {t('Afterwards: the charge pays for the period that just ended (like road tax).')}
            </p>
            <InputError message={errors.paid} />
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div class="grid min-w-0 grid-cols-1 content-start gap-2">
                <Label for="start_date">{t('First date')}</Label>
                <Input
                    id="start_date"
                    name="start_date"
                    type="date"
                    value={recurring?.start_date ?? today()}
                    readonly={locked}
                    required
                />
                <InputError message={errors.start_date} />
            </div>
            <div class="grid min-w-0 grid-cols-1 content-start gap-2">
                <Label for="end_date">{t('End date')}</Label>
                <Input
                    id="end_date"
                    name="end_date"
                    type="date"
                    value={recurring?.end_date ?? ''}
                />
                <InputError message={errors.end_date} />
            </div>
        </div>

        <RemindersInput initial={recurring?.reminders ?? null} {errors} />

        <div class="flex justify-end gap-2">
            <Button variant="secondary" onclick={onDone}>{t('Cancel')}</Button>
            <Button type="submit" disabled={processing}>{t('Save')}</Button>
        </div>
    {/snippet}
</Form>
