<script module lang="ts">
    import { msg, t } from '@/lib/i18n';
    import { index } from '@/routes/expenses';

    export const layout = {
        breadcrumbs: [{ title: msg('Expenses'), href: index() }],
    };
</script>

<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import ExpenseList from '@/components/ledger/ExpenseList.svelte';
    import {
        Select,
        SelectContent,
        SelectItem,
        SelectTrigger,
    } from '@/components/ui/select';
    let {
        expenses,
        categories,
        vehicles,
        years,
        category_id,
        vehicle_id,
        year,
    }: App.Modules.Ledger.Data.ExpensesPageData = $props();

    const categoryName = $derived(
        categories.find((category) => category.id === category_id)?.name,
    );

    const vehicleName = $derived(
        vehicles.find((vehicle) => vehicle.id === vehicle_id)?.name,
    );

    function filter(next: {
        category_id?: string;
        vehicle_id?: string;
        year?: string;
    }): void {
        const values = {
            category_id: category_id?.toString() ?? 'all',
            vehicle_id: vehicle_id?.toString() ?? 'all',
            year: year?.toString() ?? 'all',
            ...next,
        };
        const query = Object.fromEntries(
            Object.entries(values).filter(([, value]) => value !== 'all'),
        );

        router.get(
            index.url({ query }),
            {},
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }
</script>

<AppHead title={t('Expenses')} />

<div class="flex flex-1 flex-col gap-4 p-4">
    <h1 class="text-xl font-semibold">{t('Expenses')}</h1>

    <div class="grid grid-cols-2 gap-2 md:flex">
        <Select
            value={category_id?.toString() ?? 'all'}
            onValueChange={(value) => filter({ category_id: value })}
        >
            <SelectTrigger class="w-full md:w-48" aria-label={t('Category')}>
                {categoryName ?? t('All categories')}
            </SelectTrigger>
            <SelectContent>
                <SelectItem value="all" label={t('All categories')} />
                {#each categories as category (category.id)}
                    <SelectItem
                        value={category.id.toString()}
                        label={category.name}
                    />
                {/each}
            </SelectContent>
        </Select>

        <Select
            value={vehicle_id?.toString() ?? 'all'}
            onValueChange={(value) => filter({ vehicle_id: value })}
        >
            <SelectTrigger class="w-full md:w-48" aria-label={t('Vehicle')}>
                {vehicleName ?? t('All vehicles')}
            </SelectTrigger>
            <SelectContent>
                <SelectItem value="all" label={t('All vehicles')} />
                {#each vehicles as vehicle (vehicle.id)}
                    <SelectItem
                        value={vehicle.id.toString()}
                        label={vehicle.is_archived
                            ? t(':name (archived)', { name: vehicle.name })
                            : vehicle.name}
                    />
                {/each}
            </SelectContent>
        </Select>

        <Select
            value={year?.toString() ?? 'all'}
            onValueChange={(value) => filter({ year: value })}
        >
            <SelectTrigger class="w-full md:w-36" aria-label={t('Year')}>
                {year ?? t('All years')}
            </SelectTrigger>
            <SelectContent>
                <SelectItem value="all" label={t('All years')} />
                {#each years as option (option)}
                    <SelectItem
                        value={option.toString()}
                        label={option.toString()}
                    />
                {/each}
            </SelectContent>
        </Select>
    </div>

    <ExpenseList {expenses} {categories} {vehicles} />
</div>
