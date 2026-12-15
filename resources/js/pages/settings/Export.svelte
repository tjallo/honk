<script module lang="ts">
    import { msg, t } from '@/lib/i18n';
    import { edit } from '@/routes/export';

    export const layout = {
        breadcrumbs: [{ title: msg('Export your data'), href: edit() }],
    };
</script>

<script lang="ts">
    import AppHead from '@/components/AppHead.svelte';
    import Heading from '@/components/Heading.svelte';
    import { Button } from '@/components/ui/button';
    import { download } from '@/routes/export';
</script>

<AppHead title={t('Export your data')} />

<div class="space-y-6">
    <Heading
        variant="small"
        title={t('Export your data')}
        description={t('Download everything you have entered as a single file.')}
    />

    <p class="text-sm text-muted-foreground">
        {t('The file is in JSON format and contains your vehicles, fuel, maintenance, costs, documents, reminders and a list of your files. Photos, PDFs and other files are not included: download those one by one from the vehicle or document they belong to.')}
    </p>

    <Button asChild>
        {#snippet children(props)}
            <a {...props} href={download.url()}>{t('Download my data')}</a>
        {/snippet}
    </Button>
    <p class="text-sm text-muted-foreground">{t('You can do this three times per hour.')}</p>
</div>
