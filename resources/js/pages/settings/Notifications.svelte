<script module lang="ts">
    import { msg, t } from '@/lib/i18n';
    import { edit } from '@/routes/notification-settings';

    export const layout = {
        breadcrumbs: [{ title: msg('Notifications'), href: edit() }],
    };
</script>

<script lang="ts">
    import { Form, router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import Heading from '@/components/Heading.svelte';
    import { Button } from '@/components/ui/button';
    import { Checkbox } from '@/components/ui/checkbox';
    import { Label } from '@/components/ui/label';
    import { test, update } from '@/routes/notification-settings';

    let {
        notify_mail,
        email,
    }: App.Modules.Reminders.Data.NotificationSettingsData = $props();

    // Local copies of the saved values, until the form is sent.
    // svelte-ignore state_referenced_locally
    let mail = $state(notify_mail);
</script>

<AppHead title={t('Notifications')} />

<h1 class="sr-only">{t('Notifications')}</h1>

<div class="space-y-6">
    <Heading
        variant="small"
        title={t('Notifications')}
        description={t("A digest is sent at 19:00 when there's something new.")}
    />

    <Form
        {...update.form()}
        class="space-y-5"
        options={{ preserveScroll: true }}
    >
        {#snippet children({ errors, processing })}
            <div class="space-y-1">
                <Label for="web" class="flex items-center gap-3">
                    <Checkbox id="web" checked disabled />
                    Web
                </Label>
                <p class="pl-7 text-sm text-muted-foreground">
                    {t('Always on, under the bell.')}
                </p>
            </div>

            <Label for="notify_mail" class="flex items-center gap-3">
                <Checkbox id="notify_mail" bind:checked={mail} />
                <span class="min-w-0 break-all">{t('Email to :email', { email })}</span>
            </Label>
            <input type="hidden" name="notify_mail" value={mail ? 1 : 0} />

            <div class="flex flex-wrap gap-2">
                <Button type="submit" disabled={processing}>{t('Save')}</Button>
                <Button
                    variant="outline"
                    onclick={() =>
                        router.post(test(), {}, { preserveScroll: true })}
                >
                    {t('Send test')}
                </Button>
            </div>
            <p class="text-sm text-muted-foreground">
                {t('The test uses the saved settings.')}
            </p>
        {/snippet}
    </Form>
</div>
