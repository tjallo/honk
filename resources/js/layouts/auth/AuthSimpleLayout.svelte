<script lang="ts">
    import { t } from '@/lib/i18n';
    import { Link } from '@inertiajs/svelte';
    import type { Snippet } from 'svelte';
    import logoDark from '../../../images/honk-logo-dark.svg';
    import logoLight from '../../../images/honk-logo-light.svg';
    import LegalLinks from '@/components/LegalLinks.svelte';
    import { home } from '@/routes';

    let {
        title = '',
        description = '',
        children,
    }: {
        title?: string;
        description?: string;
        children?: Snippet;
    } = $props();
</script>

<div
    class="flex min-h-svh flex-col items-center justify-center gap-6 bg-background p-6 md:p-10"
>
    <div class="w-full max-w-sm">
        <div class="flex flex-col gap-8">
            <div class="flex flex-col items-center gap-4">
                <Link
                    href={home()}
                    class="flex flex-col items-center gap-2 font-medium"
                >
                    <div
                        class="mb-1"
                    >
                        <img src={logoLight} alt="Honk" class="h-12 w-auto dark:hidden" />
                        <img src={logoDark} alt="Honk" class="hidden h-12 w-auto dark:block" />
                    </div>
                    <span class="sr-only">{t(title)}</span>
                </Link>
                <div class="space-y-2 text-center">
                    <h1 class="text-xl font-medium">{t(title)}</h1>
                    <p class="text-center text-sm text-muted-foreground">
                        {t(description)}
                    </p>
                </div>
            </div>
            {@render children?.()}
            <LegalLinks />
        </div>
    </div>
</div>
