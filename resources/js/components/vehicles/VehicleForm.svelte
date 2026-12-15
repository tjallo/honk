<script lang="ts">
    import { t } from '@/lib/i18n';
    import { Form } from '@inertiajs/svelte';
    import type { HTMLInputAttributes } from 'svelte/elements';
    import InputError from '@/components/InputError.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import {
        Select,
        SelectContent,
        SelectItem,
        SelectTrigger,
    } from '@/components/ui/select';
    import { centsToInput } from '@/lib/format';
    import { store, update } from '@/routes/vehicles';
    import { fuelTypeLabels, vehicleTypeLabels } from './labels';

    let {
        vehicle,
        onDone,
    }: {
        vehicle: App.Modules.Vehicles.Data.VehicleData | null;
        onDone: () => void;
    } = $props();

    // The form is remounted each time the dialog opens.
    // svelte-ignore state_referenced_locally
    let type = $state<string>(vehicle?.type ?? 'motorcycle');
    // svelte-ignore state_referenced_locally
    let fuelType = $state<string>(vehicle?.fuel_type ?? 'petrol');

    // svelte-ignore state_referenced_locally
    let make = $state(vehicle?.make ?? '');
    // svelte-ignore state_referenced_locally
    let model = $state(vehicle?.model ?? '');
    // svelte-ignore state_referenced_locally
    let year = $state<string | number | null>(vehicle?.year ?? '');
    // svelte-ignore state_referenced_locally
    let name = $state(vehicle?.name ?? '');
    // svelte-ignore state_referenced_locally
    let nameEdited = $state(vehicle !== null);

    const suggestedName = $derived(
        [make, model].filter(Boolean).join(' ') + (year ? ` (${year})` : ''),
    );

    const noSpinner =
        '[appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none';

    function money(cents: number | null | undefined): string {
        return cents === null || cents === undefined ? '' : centsToInput(cents);
    }
</script>

{#snippet choice(
    id: string,
    label: string,
    options: Record<string, string>,
    value: string,
    onChange: (value: string) => void,
    error: string | undefined,
)}
    <div class="grid gap-2">
        <Label for={id}>{label}</Label>
        <Select name={id} {value} onValueChange={onChange}>
            <SelectTrigger {id} class="w-full">{t(options[value])}</SelectTrigger>
            <SelectContent>
                {#each Object.entries(options) as [key, name] (key)}
                    <SelectItem value={key} label={t(name)} />
                {/each}
            </SelectContent>
        </Select>
        <InputError message={error} />
    </div>
{/snippet}

{#snippet field(
    name: string,
    label: string,
    value: string | number,
    error: string | undefined,
    attributes: HTMLInputAttributes = {},
    prefix: string | null = null,
)}
    <div class="grid min-w-0 grid-cols-1 content-start gap-2">
        <Label for={name}>{label}</Label>
        {#if prefix === null}
            <Input id={name} {name} {value} {...attributes} />
        {:else}
            <div class="relative">
                <span
                    class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-muted-foreground"
                >
                    {prefix}
                </span>
                <Input id={name} {name} {value} {...attributes} class="pl-7" />
            </div>
        {/if}
        <InputError message={error} />
    </div>
{/snippet}

<Form
    {...vehicle ? update.form(vehicle.id) : store.form()}
    class="space-y-4"
    options={{ preserveScroll: true }}
    onSuccess={onDone}
>
    {#snippet children({ errors, processing })}
        <div class="grid grid-cols-2 gap-2">
            <div class="grid min-w-0 grid-cols-1 content-start gap-2">
                <Label for="make">{t('Make')}</Label>
                <Input id="make" name="make" bind:value={make} />
                <InputError message={errors.make} />
            </div>
            <div class="grid min-w-0 grid-cols-1 content-start gap-2">
                <Label for="model">{t('Model')}</Label>
                <Input id="model" name="model" bind:value={model} />
                <InputError message={errors.model} />
            </div>
            <div class="grid min-w-0 grid-cols-1 content-start gap-2">
                <Label for="year">{t('Model year')}</Label>
                <Input
                    id="year"
                    name="year"
                    type="number"
                    inputmode="numeric"
                    class={noSpinner}
                    bind:value={year}
                />
                <InputError message={errors.year} />
            </div>
            {@render field(
                'tank_litres',
                t('Tank (litres)'),
                vehicle?.tank_litres?.toString().replace('.', ',') ?? '',
                errors.tank_litres,
                { inputmode: 'decimal' },
            )}
        </div>

        <div class="grid gap-2">
            <Label for="name">{t('Name')}</Label>
            <Input
                id="name"
                name="name"
                value={nameEdited ? name : suggestedName}
                oninput={(event) => {
                    name = event.currentTarget.value;
                    nameEdited = true;
                }}
                required
            />
            <InputError message={errors.name} />
        </div>

        <div class="grid grid-cols-2 gap-2">
            {@render choice(
                'type',
                t('Type'),
                vehicleTypeLabels,
                type,
                (next) => (type = next),
                errors.type,
            )}
            {@render choice(
                'fuel_type',
                t('Fuel'),
                fuelTypeLabels,
                fuelType,
                (next) => (fuelType = next),
                errors.fuel_type,
            )}
        </div>

        <div class="grid gap-2">
            <Label for="license_plate">{t('License plate / registration')}</Label>
            <Input
                id="license_plate"
                name="license_plate"
                value={vehicle?.license_plate ?? ''}
            />
            <InputError message={errors.license_plate} />
        </div>

        <p class="text-sm font-medium text-muted-foreground">{t('Purchase')}</p>

        <div class="grid grid-cols-2 gap-2">
            {@render field(
                'purchase_date',
                t('Bought on'),
                vehicle?.purchase_date ?? '',
                errors.purchase_date,
                { type: 'date' },
            )}
            {@render field(
                'purchase_price',
                t('Bought for'),
                money(vehicle?.purchase_price_cents),
                errors.purchase_price,
                { inputmode: 'decimal' },
                '€',
            )}
        </div>

        {@render field(
            'estimated_value',
            t('Estimated value now (optional)'),
            money(vehicle?.estimated_value_cents),
            errors.estimated_value,
            { inputmode: 'decimal' },
            '€',
        )}

        <div class="grid gap-2">
            <Label for="starting_odometer_km">{t('Starting odometer (km)')}</Label>
            <Input
                id="starting_odometer_km"
                name="starting_odometer_km"
                type="number"
                inputmode="numeric"
                class={noSpinner}
                min="0"
                value={vehicle?.starting_odometer_km ?? 0}
                required
            />
            <InputError message={errors.starting_odometer_km} />
        </div>

        <div class="flex justify-end gap-2">
            <Button variant="secondary" onclick={onDone}>{t('Cancel')}</Button>
            <Button type="submit" disabled={processing}>{t('Save')}</Button>
        </div>
    {/snippet}
</Form>
