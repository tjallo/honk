<script module lang="ts">
    import { msg, t } from '@/lib/i18n';
    import { activity } from '@/routes/admin';

    export const layout = {
        breadcrumbs: [{ title: msg('Activity'), href: activity() }],
    };
</script>

<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import AdminNav from '@/components/admin/AdminNav.svelte';
    import { Button } from '@/components/ui/button';
    import { Select, SelectContent, SelectItem, SelectTrigger } from '@/components/ui/select';
    import { formatDate } from '@/lib/format';

    let { logs, page, last_page, action, actions }: App.Data.Admin.AdminActivityPageData = $props();

    function go(next: { action?: string; page?: number }): void {
        const query = Object.fromEntries(
            Object.entries({ action, page, ...next }).filter(
                ([key, value]) => value && !(key === 'page' && value === 1),
            ),
        );

        router.get(activity.url({ query }), {}, { preserveScroll: true, preserveState: true });
    }
</script>

<AppHead title={t('Activity')} />

<div class="flex flex-1 flex-col gap-4 p-4">
    <h1 class="text-xl font-semibold">{t('Activity')}</h1>
    <AdminNav />

    <Select value={action || 'all'} onValueChange={(value) => go({ action: value === 'all' ? '' : value, page: 1 })}>
        <SelectTrigger class="w-full md:w-64" aria-label={t('Action')}>
            {action || t('All actions')}
        </SelectTrigger>
        <SelectContent>
            <SelectItem value="all" label={t('All actions')} />
            {#each actions as option (option)}
                <SelectItem value={option} label={option} />
            {/each}
        </SelectContent>
    </Select>

    {#if logs.length === 0}
        <p class="text-muted-foreground">{t('Nothing has been logged yet.')}</p>
    {:else}
        <ul class="divide-y rounded-lg border">
            {#each logs as log (log.id)}
                <li class="space-y-0.5 px-4 py-3 text-sm">
                    <p>
                        <span class="font-medium">{log.label}</span>
                        {#if log.subject}· {log.subject}{/if}
                        {#if log.detail}· <span class="text-muted-foreground">{log.detail}</span>{/if}
                    </p>
                    <p class="text-muted-foreground">
                        {log.actor ?? t('Unknown')} · {formatDate(log.created_at.slice(0, 10))}
                        {log.created_at.slice(11, 16)}
                    </p>
                </li>
            {/each}
        </ul>
    {/if}

    {#if last_page > 1}
        <div class="flex items-center justify-between">
            <Button variant="secondary" disabled={page <= 1} onclick={() => go({ page: page - 1 })}>
                {t('Previous')}
            </Button>
            <span class="text-sm text-muted-foreground">{page} / {last_page}</span>
            <Button variant="secondary" disabled={page >= last_page} onclick={() => go({ page: page + 1 })}>
                {t('Next')}
            </Button>
        </div>
    {/if}
</div>
