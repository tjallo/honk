<script lang="ts">
    import { t } from '@/lib/i18n';
    import InputError from '@/components/InputError.svelte';
    import { Label } from '@/components/ui/label';
    import {
        Select,
        SelectContent,
        SelectItem,
        SelectTrigger,
    } from '@/components/ui/select';

    let {
        vehicles,
        selected,
        error,
    }: {
        vehicles: App.Modules.Vehicles.Data.VehicleOptionData[];
        selected: number | null | undefined;
        error?: string;
    } = $props();

    // The form is remounted each time the dialog opens.
    // svelte-ignore state_referenced_locally
    let value = $state(selected?.toString() ?? onlyOption(vehicles));

    // Archived vehicles are not offered, except the one already chosen.
    const options = $derived(
        vehicles.filter(
            (vehicle) => !vehicle.is_archived || vehicle.id === selected,
        ),
    );

    function onlyOption(
        list: App.Modules.Vehicles.Data.VehicleOptionData[],
    ): string {
        const active = list.filter((vehicle) => !vehicle.is_archived);

        return active.length === 1 ? active[0].id.toString() : '';
    }
    const name = $derived(
        vehicles.find((vehicle) => vehicle.id.toString() === value)?.name,
    );
</script>

<div class="grid gap-2">
    <Label for="vehicle_id">{t('Vehicle')}</Label>
    <Select bind:value>
        <SelectTrigger id="vehicle_id" class="w-full">
            {name ?? t('Choose a vehicle')}
        </SelectTrigger>
        <SelectContent>
            {#each options as vehicle (vehicle.id)}
                <SelectItem
                    value={vehicle.id.toString()}
                    label={vehicle.name}
                />
            {/each}
        </SelectContent>
    </Select>
    <input
        type="hidden"
        name="vehicle_id"
        {value}
    />
    <InputError message={error} />
</div>
