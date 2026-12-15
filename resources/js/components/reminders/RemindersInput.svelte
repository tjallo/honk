<script lang="ts">
    import { t } from '@/lib/i18n';
    import X from '@lucide/svelte/icons/x';
    import InputError from '@/components/InputError.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import {
        Select,
        SelectContent,
        SelectItem,
        SelectTrigger,
    } from '@/components/ui/select';
    import { unitLabels } from './units';

    type Unit = App.Modules.Reminders.Enums.ReminderUnit;

    let {
        initial,
        errors,
    }: {
        /** Null for a new item, which starts with one reminder. */
        initial: App.Modules.Reminders.Data.ReminderData[] | null;
        errors: Record<string, string | undefined>;
    } = $props();

    // The form is remounted each time the dialog opens.
    // svelte-ignore state_referenced_locally
    let rows = $state(
        (initial ?? [{ amount: 2, unit: 'weeks' as Unit }]).map(
            (row, key) => ({ key, amount: row.amount, unit: row.unit as string }),
        ),
    );
    // svelte-ignore state_referenced_locally
    let nextKey = rows.length;

    const error = $derived(
        Object.entries(errors).find(([field]) =>
            field.startsWith('reminders'),
        )?.[1],
    );
</script>

<fieldset class="grid gap-2">
    <legend class="mb-2 text-sm font-medium">{t('Remind me')}</legend>
    {#each rows as row, index (row.key)}
        <div class="flex items-center gap-2">
            <Input
                name="reminders[{index}][amount]"
                type="number"
                inputmode="numeric"
                min="1"
                max="365"
                class="w-20"
                aria-label={t('Number')}
                bind:value={row.amount}
                required
            />
            <Select bind:value={row.unit}>
                <SelectTrigger class="w-32" aria-label={t('Unit')}>
                    {t(unitLabels[row.unit as Unit])}
                </SelectTrigger>
                <SelectContent>
                    {#each Object.entries(unitLabels) as [value, label] (value)}
                        <SelectItem {value} label={t(label)} />
                    {/each}
                </SelectContent>
            </Select>
            <input
                type="hidden"
                name="reminders[{index}][unit]"
                value={row.unit}
            />
            <span class="text-sm text-muted-foreground">{t('before')}</span>
            <Button
                variant="ghost"
                size="icon"
                class="ml-auto"
                aria-label={t('Remove reminder')}
                onclick={() => (rows = rows.filter((other) => other !== row))}
            >
                <X class="size-4" />
            </Button>
        </div>
    {/each}
    {#if rows.length < 5}
        <Button
            variant="outline"
            size="sm"
            class="justify-self-start"
            onclick={() =>
                rows.push({ key: nextKey++, amount: 1, unit: 'weeks' })}
        >
            {t('Add reminder')}
        </Button>
    {/if}
    <InputError message={error} />
</fieldset>
