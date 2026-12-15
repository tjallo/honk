<script lang="ts">
    import { t } from '@/lib/i18n';
    import { Link } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import LegalLinks from '@/components/LegalLinks.svelte';
    import { toUrl } from '@/lib/utils';
    import { home } from '@/routes';
    import logoDark from '../../../images/honk-logo-dark.svg';
    import logoLight from '../../../images/honk-logo-light.svg';

    let { title, updated, sections }: App.Data.LegalPageData = $props();
</script>

<AppHead {title} />

<div class="mx-auto flex min-h-svh w-full max-w-2xl flex-col gap-8 p-6 md:p-10">
    <Link href={toUrl(home())} class="self-start">
        <img src={logoLight} alt="Honk" class="h-10 w-auto dark:hidden" />
        <img src={logoDark} alt="Honk" class="hidden h-10 w-auto dark:block" />
    </Link>

    <header class="space-y-1">
        <h1 class="text-2xl font-semibold">{title}</h1>
        <p class="text-sm text-muted-foreground">{updated}</p>
    </header>

    {#each sections as section (section.heading)}
        <section class="space-y-2">
            <h2 class="text-lg font-medium">{section.heading}</h2>
            {#each section.body as line (line)}
                <p class="text-sm leading-relaxed text-muted-foreground">{line}</p>
            {/each}
        </section>
    {/each}

    <div class="mt-auto pt-6"><LegalLinks /></div>
</div>
