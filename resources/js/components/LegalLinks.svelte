<script lang="ts">
    import { t } from '@/lib/i18n';
    import { Link } from '@inertiajs/svelte';
    import { privacy, terms } from '@/routes';
</script>

<nav class="flex justify-center gap-4 text-sm text-muted-foreground" aria-label={t('Legal')}>
    <Link href={privacy()} class="hover:underline">{t('Privacy policy')}</Link>
    <Link href={terms()} class="hover:underline">{t('Terms of use')}</Link>
</nav>
