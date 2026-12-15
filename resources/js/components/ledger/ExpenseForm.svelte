<script lang="ts">
    import { msg, t } from '@/lib/i18n';
    import { Form } from '@inertiajs/svelte';
    import { untrack } from 'svelte';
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
    import VehicleSelect from '@/components/vehicles/VehicleSelect.svelte';
    import { centsToInput, periodEnd, today } from '@/lib/format';
    import { store, update } from '@/routes/expenses';

    let {
        expense,
        categories,
        vehicles,
        vehicleId: fixedVehicleId,
        onDone,
    }: {
        expense: App.Modules.Ledger.Data.ExpenseData | null;
        categories: App.Modules.Ledger.Data.CategoryData[];
        vehicles: App.Modules.Vehicles.Data.VehicleOptionData[];
        vehicleId: number | null;
        onDone: () => void;
    } = $props();

    // The form is remounted each time the dialog opens.
    // svelte-ignore state_referenced_locally
    let categoryId = $state(expense?.category_id.toString() ?? '');
    // svelte-ignore state_referenced_locally
    let date = $state(expense?.date ?? today());
    // svelte-ignore state_referenced_locally
    let covers = $state(expense?.covers_from != null);
    // svelte-ignore state_referenced_locally
    let coversFrom = $state(expense?.covers_from ?? '');
    // svelte-ignore state_referenced_locally
    let coversTo = $state(expense?.covers_to ?? '');

    const periods = [
        { label: msg('1 month'), months: 1 },
        { label: msg('3 months'), months: 3 },
        { label: msg('1 year'), months: 12 },
    ];

    // Ticking the box starts the period at the expense date.
    $effect(() => {
        if (covers) {
            untrack(() => (coversFrom ||= date));
        }
    });

    const categoryName = $derived(
        categories.find((category) => category.id.toString() === categoryId)
            ?.name,
    );
</script>

<Form
    {...expense ? update.form(expense.id) : store.form()}
    class="space-y-4"
    options={{ preserveScroll: true }}
    onSuccess={onDone}
>
    {#snippet children({ errors, processing })}
        <div class="grid gap-2">
            <Label for="amount">{t('Amount (€)')}</Label>
            <Input
                id="amount"
                name="amount"
                inputmode="decimal"
                placeholder="12,50"
                value={expense ? centsToInput(expense.amount_cents) : ''}
                required
            />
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

        {#if fixedVehicleId !== null}
            <input type="hidden" name="vehicle_id" value={fixedVehicleId} />
        {:else}
            <VehicleSelect
                {vehicles}
                selected={expense?.vehicle_id}
                error={errors.vehicle_id}
            />
        {/if}

        <div class="grid gap-2">
            <Label for="date">{t('Date')}</Label>
            <Input
                id="date"
                name="date"
                type="date"
                bind:value={date}
                required
            />
            <InputError message={errors.date} />
        </div>

        <div class="space-y-3">
            <Label for="covers" class="flex items-center gap-3">
                <Checkbox id="covers" bind:checked={covers} />
                {t('Covers a period')}
            </Label>
            {#if covers}
                <div class="grid grid-cols-2 gap-3">
                    <div class="grid min-w-0 grid-cols-1 content-start gap-2">
                        <Label for="covers_from">{t('From')}</Label>
                        <Input
                            id="covers_from"
                            name="covers_from"
                            type="date"
                            bind:value={coversFrom}
                            required
                        />
                    </div>
                    <div class="grid min-w-0 grid-cols-1 content-start gap-2">
                        <Label for="covers_to">{t('To')}</Label>
                        <Input
                            id="covers_to"
                            name="covers_to"
                            type="date"
                            bind:value={coversTo}
                            required
                        />
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    {#each periods as period (period.months)}
                        <Button
                            variant="outline"
                            size="sm"
                            disabled={!coversFrom}
                            onclick={() =>
                                (coversTo = periodEnd(
                                    coversFrom,
                                    period.months,
                                ))}
                        >
                            {t(period.label)}
                        </Button>
                    {/each}
                </div>
            {:else}
                <input type="hidden" name="covers_from" value="" />
                <input type="hidden" name="covers_to" value="" />
            {/if}
            <InputError message={errors.covers_from} />
            <InputError message={errors.covers_to} />
        </div>

        <div class="grid gap-2">
            <Label for="description">{t('Description')}</Label>
            <Input
                id="description"
                name="description"
                value={expense?.description ?? ''}
            />
            <InputError message={errors.description} />
        </div>

        <div class="flex justify-end gap-2">
            <Button variant="secondary" onclick={onDone}>{t('Cancel')}</Button>
            <Button type="submit" disabled={processing}>{t('Save')}</Button>
        </div>
    {/snippet}
</Form>
