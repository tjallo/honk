<script lang="ts">
    import { t } from '@/lib/i18n';
    import { Link } from '@inertiajs/svelte';
    import Car from '@lucide/svelte/icons/car';
    import Fuel from '@lucide/svelte/icons/fuel';
    import House from '@lucide/svelte/icons/house';
    import { Button } from '@/components/ui/button';
    import { currentUrlState } from '@/lib/currentUrl.svelte';
    import { cn, toUrl } from '@/lib/utils';
    import { fillUp, home } from '@/routes';
    import { index as vehicles } from '@/routes/vehicles';

    const url = currentUrlState();
    const dockItem = 'h-14 flex-col gap-1 text-xs';
</script>

<nav
    class="fixed inset-x-0 bottom-0 z-40 border-t bg-background/95 pb-[env(safe-area-inset-bottom)] backdrop-blur md:hidden"
>
    <div class="grid h-16 grid-cols-3 items-center px-2">
        <Button
            asChild
            variant="ghost"
            class={cn(
                dockItem,
                url.isCurrentUrl(home(), url.currentUrl)
                    ? 'text-foreground'
                    : 'text-muted-foreground',
            )}
        >
            {#snippet children(props)}
                <Link {...props} href={toUrl(home())}>
                    <House class="size-5" />
                    {t('Home')}
                </Link>
            {/snippet}
        </Button>
        <Button
            asChild
            size="lg"
            class="mx-auto -mt-8 h-14 rounded-full px-5 whitespace-nowrap shadow-lg"
        >
            {#snippet children(props)}
                <Link {...props} href={toUrl(fillUp())}>
                    <Fuel class="size-5" />
                    {t('Log fill-up')}
                </Link>
            {/snippet}
        </Button>
        <Button
            asChild
            variant="ghost"
            class={cn(
                dockItem,
                url.isCurrentOrParentUrl(vehicles(), url.currentUrl)
                    ? 'text-foreground'
                    : 'text-muted-foreground',
            )}
        >
            {#snippet children(props)}
                <Link {...props} href={toUrl(vehicles())}>
                    <Car class="size-5" />
                    {t('Vehicles')}
                </Link>
            {/snippet}
        </Button>
    </div>
</nav>
