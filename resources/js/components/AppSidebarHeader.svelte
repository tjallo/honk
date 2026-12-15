<script lang="ts">
    import { t } from '@/lib/i18n';
    import { Link, page } from '@inertiajs/svelte';
    import Bell from '@lucide/svelte/icons/bell';
    import Breadcrumbs from '@/components/Breadcrumbs.svelte';
    import { Badge } from '@/components/ui/badge';
    import { Button } from '@/components/ui/button';
    import { SidebarTrigger } from '@/components/ui/sidebar';
    import { index as notifications } from '@/routes/notifications';
    import type { BreadcrumbItem } from '@/types';

    let {
        breadcrumbs = [],
    }: {
        breadcrumbs?: BreadcrumbItem[];
    } = $props();

    const unread = $derived(page.props.unreadNotifications);
</script>

<header
    class="flex h-16 shrink-0 items-center gap-2 border-b border-sidebar-border/70 px-6 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:px-4"
>
    <div class="flex min-w-0 items-center gap-2">
        <SidebarTrigger class="-ml-1" />
        {#if breadcrumbs && breadcrumbs.length > 0}
            <Breadcrumbs {breadcrumbs} />
        {/if}
    </div>
    <Button asChild variant="ghost" size="icon" class="relative ml-auto">
        {#snippet children(props)}
            <Link
                {...props}
                href={notifications()}
                aria-label={unread > 0
                    ? t('Notifications, :count unread', { count: unread })
                    : t('Notifications')}
            >
                <Bell class="size-5" />
                {#if unread > 0}
                    <Badge class="absolute -top-0.5 -right-1 h-4 px-1 text-xs">
                        {unread > 9 ? '9+' : unread}
                    </Badge>
                {/if}
            </Link>
        {/snippet}
    </Button>
</header>
