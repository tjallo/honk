<script module lang="ts">
    import { msg, t } from '@/lib/i18n';
    import { index } from '@/routes/fuel-grades';

    export const layout = {
        breadcrumbs: [{ title: msg('Fuel grades'), href: index() }],
    };
</script>

<script lang="ts">
    import { Form } from '@inertiajs/svelte';
    import Pencil from '@lucide/svelte/icons/pencil';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import AppHead from '@/components/AppHead.svelte';
    import ConfirmDeleteDialog from '@/components/ConfirmDeleteDialog.svelte';
    import FormDialog from '@/components/FormDialog.svelte';
    import Heading from '@/components/Heading.svelte';
    import InputError from '@/components/InputError.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { destroy, store, update } from '@/routes/fuel-grades';

    type Grade = App.Modules.Vehicles.Data.FuelGradeData;

    let { grades }: App.Modules.Vehicles.Data.FuelGradesPageData = $props();

    let editing = $state<Grade | null>(null);
    let deleting = $state<Grade | null>(null);
</script>

<AppHead title={t('Fuel grades')} />

<h1 class="sr-only">{t('Fuel grades')}</h1>

<div class="space-y-6">
    <Heading
        variant="small"
        title={t('Fuel grades')}
        description={t('What you can pick when logging a fill-up')}
    />

    <Form
        {...store.form()}
        class="space-y-2"
        options={{ preserveScroll: true }}
        resetOnSuccess
    >
        {#snippet children({ errors, processing })}
            <Label for="name">{t('New grade')}</Label>
            <div class="flex gap-2">
                <Input id="name" name="name" maxlength={50} required />
                <Button type="submit" disabled={processing}>{t('Add')}</Button>
            </div>
            <InputError message={errors.name} />
        {/snippet}
    </Form>

    {#if grades.length === 0}
        <p class="text-muted-foreground">
            {t('No fuel grades yet. Add the grades you tank, for example Euro 95 E10.')}
        </p>
    {:else}
        <ul class="divide-y rounded-lg border">
            {#each grades as grade (grade.id)}
                <li class="flex items-center gap-2 py-2 pr-2 pl-4">
                    <span class="min-w-0 flex-1 break-words">{grade.name}</span>
                    {#if grade.in_use}
                        <span class="text-xs text-muted-foreground">
                            {t('In use')}
                        </span>
                    {/if}
                    <Button
                        variant="ghost"
                        size="icon"
                        aria-label={t('Edit :name', { name: grade.name })}
                        onclick={() => (editing = grade)}
                    >
                        <Pencil class="size-4" />
                    </Button>
                    <Button
                        variant="ghost"
                        size="icon"
                        aria-label={t('Delete :name', { name: grade.name })}
                        disabled={grade.in_use}
                        onclick={() => (deleting = grade)}
                    >
                        <Trash2 class="size-4" />
                    </Button>
                </li>
            {/each}
        </ul>
    {/if}
</div>

{#if editing}
    <FormDialog title={t('Edit fuel grade')} onClose={() => (editing = null)}>
        <Form
            {...update.form(editing.id)}
            class="space-y-4"
            options={{ preserveScroll: true }}
            onSuccess={() => (editing = null)}
        >
            {#snippet children({ errors, processing })}
                <div class="grid gap-2">
                    <Label for="edit-name">{t('Name')}</Label>
                    <Input
                        id="edit-name"
                        name="name"
                        maxlength={50}
                        value={editing?.name}
                        required
                    />
                    <InputError message={errors.name} />
                </div>
                <div class="flex justify-end gap-2">
                    <Button variant="secondary" onclick={() => (editing = null)}>
                        {t('Cancel')}
                    </Button>
                    <Button type="submit" disabled={processing}>{t('Save')}</Button>
                </div>
            {/snippet}
        </Form>
    </FormDialog>
{/if}

{#if deleting}
    <ConfirmDeleteDialog
        title={t('Delete :name?', { name: deleting.name })}
        description={t('This cannot be undone.')}
        form={destroy.form(deleting.id)}
        onClose={() => (deleting = null)}
    />
{/if}
