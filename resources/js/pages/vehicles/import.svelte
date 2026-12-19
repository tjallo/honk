<script module lang="ts">
    import { msg, t } from '@/lib/i18n';
    import { index } from '@/routes/vehicles';

    export const layout = {
        breadcrumbs: [{ title: msg('Vehicles'), href: index() }],
    };
</script>

<script lang="ts">
    import { useForm } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import InputError from '@/components/InputError.svelte';
    import TextLink from '@/components/TextLink.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Select, SelectContent, SelectItem, SelectTrigger } from '@/components/ui/select';
    import { formatDate, formatMoney, formatNumber } from '@/lib/format';
    import { show } from '@/routes/vehicles';
    import { store } from '@/routes/vehicles/import';

    let { vehicle_id, vehicle_name, preview }: App.Modules.Vehicles.Data.FuelImportPageData = $props();

    const form = useForm<{
        file: File | null;
        mapping: Record<string, number | null>;
        date_format: string;
        confirm: boolean;
    }>({ file: null, mapping: {}, date_format: '', confirm: false });

    const fields: Record<string, string> = {
        date: msg('Date'),
        odometer: msg('Odometer (km)'),
        litres: msg('Litres'),
        total: msg('Total price'),
        price_per_litre: msg('Price per litre'),
        full: msg('Full tank'),
        missed: msg('Missed a fill-up before this one'),
        station: msg('Station'),
        notes: msg('Notes'),
    };
    const dateFormats: Record<string, string> = {
        ymd: msg('Year-month-day'),
        dmy: msg('Day-month-year'),
        mdy: msg('Month-day-year'),
    };

    // The preview belongs to the chosen file; a new file starts over.
    let stale = $state(false);
    const shown = $derived(stale ? null : preview);

    function send(confirm: boolean): void {
        form.confirm = confirm;
        form.post(store.url(vehicle_id), {
            preserveState: true,
            preserveScroll: true,
            onSuccess: () => (stale = false),
        });
    }

    function choose(event: Event): void {
        form.file = (event.currentTarget as HTMLInputElement).files?.[0] ?? null;
        form.mapping = {};
        form.date_format = '';
        form.clearErrors();
        stale = true;

        if (form.file) {
            send(false);
        }
    }

    function remap(change: { field?: string; column?: number | null; date_format?: string }): void {
        if (!shown) {
            return;
        }

        form.mapping = { ...shown.mapping, ...(change.field ? { [change.field]: change.column ?? null } : {}) };
        form.date_format = change.date_format ?? shown.date_format;
        send(false);
    }

    function confirm(): void {
        if (!shown) {
            return;
        }

        form.mapping = { ...shown.mapping };
        form.date_format = shown.date_format;
        send(true);
    }

    const columnName = (column: number | null): string =>
        column === null || !shown ? t('Not in the file') : shown.headers[column] || `#${column + 1}`;
</script>

<AppHead title={t('Import fill-ups')} />

<div class="flex w-full max-w-3xl flex-1 flex-col gap-4 p-4">
    <div>
        <h1 class="text-xl font-semibold">{t('Import fill-ups')}</h1>
        <TextLink href={show(vehicle_id)}>{vehicle_name}</TextLink>
    </div>

    <p class="text-sm text-muted-foreground">
        {t('Upload a CSV file, for example an export from another app. Distances must be in kilometres and fuel in litres. Nothing is saved until you confirm.')}
    </p>

    <div class="grid gap-2">
        <Label for="file">{t('CSV file')}</Label>
        <Input id="file" type="file" accept=".csv,.txt,text/csv" onchange={choose} />
        <InputError message={form.errors.file} />
    </div>

    {#if shown}
        <div class="grid grid-cols-1 gap-3 rounded-lg border p-4 sm:grid-cols-2">
            {#each Object.entries(fields) as [field, label] (field)}
                <div class="grid gap-2">
                    <Label>{t(label)}</Label>
                    <Select
                        value={String(shown.mapping[field] ?? 'none')}
                        onValueChange={(value) => remap({ field, column: value === 'none' ? null : Number(value) })}
                    >
                        <SelectTrigger class="w-full" aria-label={t(label)}>
                            {columnName(shown.mapping[field])}
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="none" label={t('Not in the file')} />
                            {#each shown.headers as header, column (column)}
                                <SelectItem value={String(column)} label={header || `#${column + 1}`} />
                            {/each}
                        </SelectContent>
                    </Select>
                </div>
            {/each}
            <div class="grid gap-2">
                <Label>{t('Date format')}</Label>
                <Select value={shown.date_format} onValueChange={(value) => remap({ date_format: value })}>
                    <SelectTrigger class="w-full" aria-label={t('Date format')}>
                        {t(dateFormats[shown.date_format])}
                    </SelectTrigger>
                    <SelectContent>
                        {#each Object.entries(dateFormats) as [value, label] (value)}
                            <SelectItem {value} label={t(label)} />
                        {/each}
                    </SelectContent>
                </Select>
            </div>
        </div>

        <p class="text-sm">
            {t('Ready to import: :ready. Already there: :duplicates. Unreadable: :invalid.', {
                ready: shown.ready,
                duplicates: shown.duplicates,
                invalid: shown.invalid,
            })}
        </p>

        {#if shown.errors.length > 0}
            <ul class="text-sm text-destructive">
                {#each shown.errors as error (error.line)}
                    <li>{t('Line :line: cannot read “:field”.', { line: error.line, field: t(fields[error.field]) })}</li>
                {/each}
            </ul>
        {/if}

        {#if shown.sample.length > 0}
            <ul class="divide-y rounded-lg border">
                {#each shown.sample as row (`${row.date}-${row.odometer_km}`)}
                    <li class="flex justify-between gap-4 px-4 py-2 text-sm">
                        <span>
                            {formatDate(row.date)} · {row.odometer_km} km
                            <span class="block text-muted-foreground">
                                {formatNumber(Number(row.litres), 2)} l{row.is_full ? '' : ` · ${t('Partial fill-up')}`}{row.station ? ` · ${row.station}` : ''}
                            </span>
                        </span>
                        <span class="tabular-nums">{formatMoney(row.amount_cents)}</span>
                    </li>
                {/each}
            </ul>
        {/if}

        <Button class="self-start" disabled={form.processing || shown.ready === 0} onclick={confirm}>
            {t('Import')}
        </Button>
    {/if}
</div>
