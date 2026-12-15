<script module lang="ts">
    import { msg, t } from '@/lib/i18n';
    import { edit } from '@/routes/region';

    export const layout = {
        breadcrumbs: [{ title: msg('Region'), href: edit() }],
    };
</script>

<script lang="ts">
    import { Form } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import Heading from '@/components/Heading.svelte';
    import InputError from '@/components/InputError.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Select, SelectContent, SelectItem, SelectTrigger } from '@/components/ui/select';
    import { update } from '@/routes/region';

    let { timezone, currency, timezones, currencies }: App.Data.RegionPageData = $props();

    // svelte-ignore state_referenced_locally
    let selected = $state(currency);
</script>

<AppHead title={t('Region')} />

<div class="space-y-6">
    <Heading
        variant="small"
        title={t('Region')}
        description={t('Your timezone decides when reminders arrive and what counts as today.')}
    />

    <Form {...update.form()} class="space-y-6" options={{ preserveScroll: true }}>
        {#snippet children({ errors, processing })}
            <div class="grid gap-2">
                <Label for="timezone">{t('Timezone')}</Label>
                <Input id="timezone" name="timezone" list="timezones" value={timezone} autocomplete="off" required />
                <datalist id="timezones">
                    {#each timezones as zone (zone)}
                        <option value={zone}></option>
                    {/each}
                </datalist>
                <InputError message={errors.timezone} />
            </div>

            <div class="grid gap-2">
                <Label for="currency">{t('Currency')}</Label>
                <Select value={selected} onValueChange={(value) => (selected = value)}>
                    <SelectTrigger id="currency" class="w-full md:w-48">{selected}</SelectTrigger>
                    <SelectContent>
                        {#each currencies as code (code)}
                            <SelectItem value={code} label={code} />
                        {/each}
                    </SelectContent>
                </Select>
                <input type="hidden" name="currency" value={selected} />
                <p class="text-sm text-muted-foreground">
                    {t('Changing this only changes the symbol. Existing amounts are not converted.')}
                </p>
                <InputError message={errors.currency} />
            </div>

            <Button type="submit" disabled={processing}>{t('Save')}</Button>
        {/snippet}
    </Form>
</div>
