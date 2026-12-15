<script lang="ts">
    import { t } from '@/lib/i18n';
    import { Link } from '@inertiajs/svelte';
    import { Button } from '@/components/ui/button';
    import { currentUrlState } from '@/lib/currentUrl.svelte';
    import { toUrl } from '@/lib/utils';
    import { activity, dashboard } from '@/routes/admin';
    import { index as users } from '@/routes/admin/users';

    const url = currentUrlState();
    const items = [
        { title: t('Overview'), href: dashboard() },
        { title: t('Users'), href: users() },
        { title: t('Activity'), href: activity() },
    ];
</script>

<nav class="flex flex-wrap gap-2" aria-label={t('Admin')}>
    {#each items as item (item.title)}
        <Button
            asChild
            size="sm"
            variant={url.isCurrentUrl(item.href, url.currentUrl) ? 'default' : 'secondary'}
        >
            {#snippet children(props)}
                <Link {...props} href={toUrl(item.href)}>{item.title}</Link>
            {/snippet}
        </Button>
    {/each}
</nav>
