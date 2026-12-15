<script lang="ts">
    import { t } from '@/lib/i18n';
    import TriangleAlert from '@lucide/svelte/icons/triangle-alert';
    import InputError from '@/components/InputError.svelte';
    import { Alert, AlertDescription } from '@/components/ui/alert';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { formatNumber } from '@/lib/format';

    let {
        initial = null,
        warnBelow = null,
        error,
        class: className = '',
        required = true,
        label = t('Odometer (km)'),
    }: {
        initial?: number | null;
        /** Current odometer; only passed for new entries. */
        warnBelow?: number | null;
        error?: string;
        class?: string;
        required?: boolean;
        label?: string;
    } = $props();

    // The form is remounted each time the dialog opens.
    // svelte-ignore state_referenced_locally
    let value = $state<string | number>(initial ?? '');
    const noSpinner =
        '[appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none';
    const isLower = $derived(
        warnBelow !== null && value !== '' && Number(value) < warnBelow,
    );
</script>

<div class="grid gap-2">
    <Label for="odometer_km">{label}</Label>
    <Input
        id="odometer_km"
        name="odometer_km"
        type="number"
        class="{noSpinner} {className}"
        inputmode="numeric"
        min="0"
        bind:value
        {required}
    />
    <InputError message={error} />
    {#if isLower && warnBelow !== null}
        <Alert>
            <TriangleAlert />
            <AlertDescription>
                {t('This is lower than the current odometer (:km km). You can still save it.', { km: formatNumber(warnBelow) })}
            </AlertDescription>
        </Alert>
    {/if}
</div>
