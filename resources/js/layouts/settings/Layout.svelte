<script lang="ts">
    import { msg, t } from '@/lib/i18n';
    import Bug from '@lucide/svelte/icons/bug';
    import Code from '@lucide/svelte/icons/code';
    import ExternalLink from '@lucide/svelte/icons/external-link';
    import { Link, page } from '@inertiajs/svelte';
    import type { Snippet } from 'svelte';
    import Heading from '@/components/Heading.svelte';
    import { Button } from '@/components/ui/button';
    import { Separator } from '@/components/ui/separator';
    import { currentUrlState } from '@/lib/currentUrl.svelte';
    import { toUrl } from '@/lib/utils';
    import { privacy, terms } from '@/routes';
    import { edit as editAppearance } from '@/routes/appearance';
    import { index as categories } from '@/routes/categories';
    import { index as fuelGrades } from '@/routes/fuel-grades';
    import { edit as editExport } from '@/routes/export';
    import { edit as editNotifications } from '@/routes/notification-settings';
    import { edit as editRegion } from '@/routes/region';
    import { edit as editProfile } from '@/routes/profile';
    import { edit as editSecurity } from '@/routes/security';
    import { edit as editStorage } from '@/routes/storage';
    import type { NavItem } from '@/types';

    let {
        children,
    }: {
        children?: Snippet;
    } = $props();

    const sidebarNavItems: NavItem[] = [
        {
            title: msg('Profile'),
            href: editProfile(),
        },
        {
            title: msg('Security'),
            href: editSecurity(),
        },
        {
            title: msg('Appearance'),
            href: editAppearance(),
        },
        {
            title: msg('Region'),
            href: editRegion(),
        },
        {
            title: msg('Categories'),
            href: categories(),
        },
        {
            title: msg('Fuel grades'),
            href: fuelGrades(),
        },
        {
            title: msg('Storage'),
            href: editStorage(),
        },
        {
            title: msg('Notifications'),
            href: editNotifications(),
        },
        {
            title: msg('Export your data'),
            href: editExport(),
        },
        {
            title: msg('Privacy policy'),
            href: privacy(),
        },
        {
            title: msg('Terms of use'),
            href: terms(),
        },
    ];

    const url = currentUrlState();
</script>

<div class="px-4 py-6">
    <Heading
        title={t('Settings')}
        description={t('Manage your profile and account settings')}
    />

    <div class="flex flex-col lg:flex-row lg:space-x-12">
        <aside class="w-full max-w-xl lg:w-48">
            <nav
                class="flex flex-col space-y-1 space-x-0"
                aria-label={t('Settings')}
            >
                {#each sidebarNavItems as item (toUrl(item.href))}
                    <Button
                        variant="ghost"
                        class="w-full justify-start {url.isCurrentUrl(
                            item.href,
                            url.currentUrl,
                        )
                            ? 'bg-muted'
                            : ''}"
                        asChild
                    >
                        {#snippet children(props)}
                            <Link href={toUrl(item.href)} class={props.class}>
                                {t(item.title)}
                            </Link>
                        {/snippet}
                    </Button>
                {/each}
            </nav>
            {#if page.props.repositoryUrl}
                <Separator class="my-4" />
                <div class="flex flex-col gap-1 text-sm">
                    <a
                        href="{page.props.repositoryUrl}/issues/new/choose"
                        class="inline-flex items-center gap-2 rounded-md px-3 py-1.5 text-muted-foreground hover:bg-muted hover:text-foreground"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        <Bug class="size-4" />
                        {t('Report a problem')}
                        <ExternalLink class="ml-auto size-3" />
                    </a>
                    <a
                        href={page.props.repositoryUrl}
                        class="inline-flex items-center gap-2 rounded-md px-3 py-1.5 text-muted-foreground hover:bg-muted hover:text-foreground"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        <Code class="size-4" />
                        {t('Source code')}
                        <ExternalLink class="ml-auto size-3" />
                    </a>
                </div>
            {/if}
            <p class="mt-4 px-3 text-xs text-muted-foreground/70">
                Honk {page.props.version}
            </p>
        </aside>

        <Separator class="my-6 lg:hidden" />

        <div class="flex-1 md:max-w-2xl">
            <section class="max-w-xl space-y-12">
                {@render children?.()}
            </section>
        </div>
    </div>
</div>
