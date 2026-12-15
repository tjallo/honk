<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import { Button } from '@/components/ui/button';
    import { locale } from '@/lib/i18n';
    import { update } from '@/routes/locale';

    const languages = [
        { value: 'en', label: 'English' },
        { value: 'nl', label: 'Nederlands' },
    ];
</script>

<div class="flex gap-2">
    {#each languages as { value, label } (value)}
        <Button
            variant={locale() === value ? 'default' : 'secondary'}
            aria-pressed={locale() === value}
            lang={value}
            onclick={() =>
                router.patch(
                    update.url(),
                    { locale: value },
                    { preserveScroll: true },
                )}
        >
            {label}
        </Button>
    {/each}
</div>
