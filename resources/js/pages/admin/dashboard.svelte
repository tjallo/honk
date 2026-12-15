<script module lang="ts">
    import { msg, t } from '@/lib/i18n';
    import { dashboard } from '@/routes/admin';

    export const layout = {
        breadcrumbs: [{ title: msg('Admin'), href: dashboard() }],
    };
</script>

<script lang="ts">
    import AppHead from '@/components/AppHead.svelte';
    import AdminNav from '@/components/admin/AdminNav.svelte';
    import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
    import { formatBytes, formatNumber } from '@/lib/format';

    let props: App.Data.Admin.AdminDashboardData = $props();

    const cards = $derived([
        { title: t('Users'), value: formatNumber(props.users), note: t(':count verified', { count: props.verified }) },
        { title: t('New users'), value: formatNumber(props.new_7_days), note: t(':count in the last 30 days', { count: props.new_30_days }) },
        { title: t('Active users'), value: formatNumber(props.active_7_days), note: t(':count in the last 30 days', { count: props.active_30_days }) },
        { title: t('Suspended'), value: formatNumber(props.suspended), note: '' },
        { title: t('Vehicles'), value: formatNumber(props.vehicles), note: '' },
        { title: t('Files'), value: formatNumber(props.attachments), note: formatBytes(props.storage_bytes) },
        { title: t('Queued jobs'), value: formatNumber(props.queued_jobs), note: '' },
        { title: t('Failed jobs'), value: formatNumber(props.failed_jobs), note: '' },
        { title: t('Unfinished uploads'), value: formatNumber(props.stale_uploads), note: t('older than a day') },
    ]);
</script>

<AppHead title={t('Admin')} />

<div class="flex flex-1 flex-col gap-4 p-4">
    <h1 class="text-xl font-semibold">{t('Admin')}</h1>
    <AdminNav />

    <p class="text-sm text-muted-foreground">
        {props.registration_open ? t('Registration is open.') : t('Registration is closed.')}
        {props.two_factor_required
            ? t('Everyone needs two-factor authentication.')
            : t('Two-factor authentication is optional, except for admins.')}
    </p>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
        {#each cards as card (card.title)}
            <Card class="gap-1 py-4">
                <CardHeader class="pb-0">
                    <CardTitle class="text-sm font-medium text-muted-foreground">
                        {card.title}
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <p class="text-2xl font-semibold tabular-nums">{card.value}</p>
                    {#if card.note}
                        <p class="text-sm text-muted-foreground">{card.note}</p>
                    {/if}
                </CardContent>
            </Card>
        {/each}
    </div>
</div>
