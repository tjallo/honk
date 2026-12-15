<script lang="ts">
    import { t } from '@/lib/i18n';
    import { Link, page } from '@inertiajs/svelte';
    import LanguageSwitch from '@/components/LanguageSwitch.svelte';
    import { privacy, terms } from '@/routes';
</script>

<nav class="flex flex-wrap justify-center gap-x-4 gap-y-1 text-sm text-muted-foreground" aria-label={t('Legal')}>
    <Link href={privacy()} class="hover:underline">{t('Privacy policy')}</Link>
    <Link href={terms()} class="hover:underline">{t('Terms of use')}</Link>
    {#if page.props.repositoryUrl}
        <a href={page.props.repositoryUrl} class="hover:underline" target="_blank" rel="noopener noreferrer">{t('Source code')}</a>
        <a href="{page.props.repositoryUrl}/issues/new/choose" class="hover:underline" target="_blank" rel="noopener noreferrer">{t('Report a problem')}</a>
    {/if}
</nav>
<div class="flex justify-center"><LanguageSwitch /></div>
