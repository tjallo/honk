<script lang="ts">
    import { t } from '@/lib/i18n';
    import { Link } from '@inertiajs/svelte';
    import Bell from '@lucide/svelte/icons/bell';
    import FileText from '@lucide/svelte/icons/file-text';
    import Fuel from '@lucide/svelte/icons/fuel';
    import Wrench from '@lucide/svelte/icons/wrench';
    import AppHead from '@/components/AppHead.svelte';
    import LegalLinks from '@/components/LegalLinks.svelte';
    import { Button } from '@/components/ui/button';
    import { Card, CardContent } from '@/components/ui/card';
    import { toUrl } from '@/lib/utils';
    import { login } from '@/routes';
    import { register } from '@/routes';
    import logoDark from '../../images/honk-logo-dark.svg';
    import logoLight from '../../images/honk-logo-light.svg';

    let { canRegister }: { canRegister: boolean } = $props();

    const features = [
        {
            icon: Fuel,
            title: t('Fuel and costs'),
            text: t('Log every fill-up and see what your car or motorcycle really costs per kilometre.'),
        },
        {
            icon: Wrench,
            title: t('Maintenance'),
            text: t('Keep the service history and know what is due next, by distance or by time.'),
        },
        {
            icon: Bell,
            title: t('Reminders'),
            text: t('Get a message before the inspection, the insurance or an oil change is due.'),
        },
        {
            icon: FileText,
            title: t('Documents and photos'),
            text: t('Keep receipts, papers and photos with the vehicle they belong to.'),
        },
    ];
</script>

<AppHead title={t('Fuel and maintenance tracker for cars and motorcycles')} />

<div class="mx-auto flex min-h-svh w-full max-w-4xl flex-col gap-12 px-6 py-10">
    <header class="flex items-center justify-between gap-4">
        <div>
            <img src={logoLight} alt="Honk" class="h-10 w-auto dark:hidden" />
            <img src={logoDark} alt="Honk" class="hidden h-10 w-auto dark:block" />
        </div>
        <Button asChild variant="ghost">
            {#snippet children(props)}
                <Link {...props} href={toUrl(login())}>{t('Log in')}</Link>
            {/snippet}
        </Button>
    </header>

    <main class="flex flex-1 flex-col gap-12">
        <section class="space-y-4 text-center md:py-10">
            <h1 class="text-3xl font-semibold tracking-tight md:text-5xl">
                {t('Everything about your car and motorcycle in one place')}
            </h1>
            <p class="mx-auto max-w-2xl text-lg text-muted-foreground">
                {t('Honk tracks fuel, maintenance, costs and documents, and reminds you before something is due.')}
            </p>
            <div class="flex flex-col justify-center gap-2 pt-2 sm:flex-row">
                {#if canRegister}
                    <Button asChild size="lg">
                        {#snippet children(props)}
                            <Link {...props} href={toUrl(register())}>
                                {t('Create an account')}
                            </Link>
                        {/snippet}
                    </Button>
                {/if}
                <Button asChild size="lg" variant={canRegister ? 'secondary' : 'default'}>
                    {#snippet children(props)}
                        <Link {...props} href={toUrl(login())}>{t('Log in')}</Link>
                    {/snippet}
                </Button>
            </div>
        </section>

        <section class="grid gap-4 sm:grid-cols-2">
            {#each features as feature (feature.title)}
                <Card class="py-0">
                    <CardContent class="flex gap-4 p-5">
                        <feature.icon class="mt-1 size-6 shrink-0 text-primary" />
                        <div class="space-y-1">
                            <h2 class="font-medium">{feature.title}</h2>
                            <p class="text-sm text-muted-foreground">{feature.text}</p>
                        </div>
                    </CardContent>
                </Card>
            {/each}
        </section>
    </main>

    <footer class="pb-4"><LegalLinks /></footer>
</div>
