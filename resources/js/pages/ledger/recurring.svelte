<script module lang="ts">
    import { msg, t } from '@/lib/i18n';
    import { index } from '@/routes/recurring';

    export const layout = {
        breadcrumbs: [{ title: msg('Recurring'), href: index() }],
    };
</script>

<script lang="ts">
    import AppHead from '@/components/AppHead.svelte';
    import RecurringList from '@/components/ledger/RecurringList.svelte';

    let {
        recurring_expenses,
        categories,
        vehicles,
    }: App.Modules.Ledger.Data.RecurringPageData = $props();
</script>

<AppHead title={t('Recurring expenses')} />

<div class="flex flex-1 flex-col gap-4 p-4">
    <h1 class="text-xl font-semibold">{t('Recurring expenses')}</h1>
    <RecurringList items={recurring_expenses} {categories} {vehicles} />
</div>
