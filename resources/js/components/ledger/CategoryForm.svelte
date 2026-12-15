<script lang="ts">
    import { t } from '@/lib/i18n';
    import { Form } from '@inertiajs/svelte';
    import InputError from '@/components/InputError.svelte';
    import { Button } from '@/components/ui/button';
    import { Checkbox } from '@/components/ui/checkbox';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { store, update } from '@/routes/categories';

    let {
        category,
        onDone,
    }: {
        category: App.Modules.Ledger.Data.CategoryData | null;
        onDone: () => void;
    } = $props();

    // The form is remounted each time the dialog opens.
    // svelte-ignore state_referenced_locally
    let isFixed = $state(category?.is_fixed ?? false);
</script>

<Form
    {...category ? update.form(category.id) : store.form()}
    class="space-y-4"
    options={{ preserveScroll: true }}
    onSuccess={onDone}
>
    {#snippet children({ errors, processing })}
        <div class="grid gap-2">
            <Label for="name">{t('Name')}</Label>
            <Input id="name" name="name" value={category?.name} required />
            <InputError message={errors.name} />
        </div>

        <Label for="is_fixed" class="flex items-center gap-3">
            <Checkbox id="is_fixed" bind:checked={isFixed} />
            <span>{t('Fixed cost (left out of running cost per km)')}</span>
        </Label>
        <input type="hidden" name="is_fixed" value={isFixed ? 1 : 0} />
        <InputError message={errors.is_fixed} />

        <div class="flex justify-end gap-2">
            <Button variant="secondary" onclick={onDone}>{t('Cancel')}</Button>
            <Button type="submit" disabled={processing}>{t('Save')}</Button>
        </div>
    {/snippet}
</Form>
