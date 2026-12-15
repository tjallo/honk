<script lang="ts">
    import { msg } from '@/lib/i18n';
    import { page } from '@inertiajs/svelte';
    import Shield from '@lucide/svelte/icons/shield';
    import FileText from '@lucide/svelte/icons/file-text';
    import Car from '@lucide/svelte/icons/car';
    import House from '@lucide/svelte/icons/house';
    import Receipt from '@lucide/svelte/icons/receipt';
    import Repeat from '@lucide/svelte/icons/repeat';
    import type { Snippet } from 'svelte';
    import AppContent from '@/components/AppContent.svelte';
    import AppDock from '@/components/AppDock.svelte';
    import AppShell from '@/components/AppShell.svelte';
    import AppSidebar from '@/components/AppSidebar.svelte';
    import AppSidebarHeader from '@/components/AppSidebarHeader.svelte';
    import { Toaster } from '@/components/ui/sonner';
    import { dashboard as admin } from '@/routes/admin';
    import { index as documents } from '@/routes/documents';
    import { home } from '@/routes';
    import { index as expenses } from '@/routes/expenses';
    import { index as recurring } from '@/routes/recurring';
    import { index as vehicles } from '@/routes/vehicles';
    import type { BreadcrumbItem, NavItem } from '@/types';

    let {
        breadcrumbs = [],
        children,
    }: {
        breadcrumbs?: BreadcrumbItem[];
        children?: Snippet;
    } = $props();

    const baseItems: NavItem[] = [
        { title: msg('Home'), href: home(), icon: House },
        { title: msg('Vehicles'), href: vehicles(), icon: Car },
        { title: msg('Expenses'), href: expenses(), icon: Receipt },
        { title: msg('Recurring'), href: recurring(), icon: Repeat },
        { title: msg('Documents'), href: documents(), icon: FileText },
    ];

    const navItems: NavItem[] = $derived([
        ...baseItems,
        ...(page.props.auth.user?.is_admin ? [{ title: msg('Admin'), href: admin(), icon: Shield }] : []),
    ]);
</script>

<AppShell variant="sidebar">
    <AppSidebar items={navItems} />
    <AppContent variant="sidebar" class="min-w-0 overflow-x-clip pb-24 md:pb-0">
        <AppSidebarHeader {breadcrumbs} />
        <div class="mx-auto flex w-full max-w-7xl flex-1 flex-col">
            {@render children?.()}
        </div>
    </AppContent>
    <AppDock />
    <Toaster position="top-center" />
</AppShell>
