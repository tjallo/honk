<script module lang="ts">
    import { msg, t } from '@/lib/i18n';
    import { index } from '@/routes/admin/users';

    export const layout = {
        breadcrumbs: [{ title: msg('Users'), href: index() }],
    };
</script>

<script lang="ts">
    import { Form, router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import AdminNav from '@/components/admin/AdminNav.svelte';
    import ConfirmDeleteDialog from '@/components/ConfirmDeleteDialog.svelte';
    import FormDialog from '@/components/FormDialog.svelte';
    import InputError from '@/components/InputError.svelte';
    import { Badge } from '@/components/ui/badge';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Progress } from '@/components/ui/progress';
    import { Textarea } from '@/components/ui/textarea';
    import { formatBytes, formatDate } from '@/lib/format';
    import {
        destroy,
        quota,
        role,
        suspend,
        unsuspend,
        verification,
    } from '@/routes/admin/users';
    import { destroy as revokeInvitation } from '@/routes/admin/users/invitation';

    let {
        user,
        locale,
        expenses_count,
        documents_count,
        attachments_count,
        terms_accepted_at,
        kinds,
        activity,
        is_self,
    }: App.Data.Admin.AdminUserPageData = $props();

    let dialog = $state<'suspend' | 'quota' | 'delete' | 'role' | 'revoke' | null>(null);

    const day = (iso: string | null) => (iso ? formatDate(iso.slice(0, 10)) : '-');
    const kindLabels: Record<string, string> = {
        image: msg('Photos'),
        video: msg('Videos'),
        audio: msg('Audio'),
        pdf: msg('PDFs'),
    };
    const rows = $derived([
        [t('Email address'), user.email],
        [t('Role'), user.role === 'admin' ? t('Admin') : t('User')],
        [t('Email verified'), user.verified ? t('Yes') : t('No')],
        [t('Two-factor authentication'), user.two_factor ? t('Yes') : t('No')],
        [t('Language'), locale],
        [t('Joined'), day(user.created_at)],
        [t('Last active'), day(user.last_active_at)],
        [t('Terms accepted'), day(terms_accepted_at)],
        [t('Vehicles'), String(user.vehicles_count)],
        [t('Expenses'), String(expenses_count)],
        [t('Documents'), String(documents_count)],
        [t('Files'), String(attachments_count)],
    ]);
</script>

<AppHead title={user.name} />

<div class="flex flex-1 flex-col gap-4 p-4">
    <h1 class="text-xl font-semibold">
        {user.name}
        {#if user.suspended_at}<Badge variant="destructive">{t('Suspended')}</Badge>{/if}
    </h1>
    <AdminNav />

    {#if user.suspended_at}
        <p class="rounded-lg border border-destructive/40 p-3 text-sm">
            {t('Suspended on :date: :reason', { date: day(user.suspended_at), reason: user.suspension_reason ?? '' })}
        </p>
    {/if}

    <dl class="grid grid-cols-1 gap-x-8 gap-y-2 rounded-lg border p-4 text-sm sm:grid-cols-2">
        {#each rows as [label, value] (label)}
            <div class="flex justify-between gap-4">
                <dt class="text-muted-foreground">{label}</dt>
                <dd class="text-right break-all">{value}</dd>
            </div>
        {/each}
    </dl>

    <div class="space-y-2 rounded-lg border p-4">
        <h2 class="font-medium">{t('Storage')}</h2>
        <Progress value={user.storage_used_bytes} max={user.storage_quota_bytes} />
        <p class="text-sm text-muted-foreground">
            {t(':used of :quota used', {
                used: formatBytes(user.storage_used_bytes),
                quota: formatBytes(user.storage_quota_bytes),
            })}
            {#if user.has_quota_override}· {t('custom quota')}{/if}
        </p>
        {#each kinds as row (row.kind)}
            <p class="text-sm text-muted-foreground">
                {t(kindLabels[row.kind])}: {row.count} · {formatBytes(row.bytes)}
            </p>
        {/each}
    </div>

    <div class="flex flex-wrap gap-2">
        {#if user.suspended_at}
            <Button variant="secondary" onclick={() => router.delete(unsuspend.url(user.id), { preserveScroll: true })}>
                {t('Unsuspend')}
            </Button>
        {:else if !is_self && user.role !== 'admin'}
            <Button variant="secondary" onclick={() => (dialog = 'suspend')}>{t('Suspend')}</Button>
        {/if}
        <Button variant="secondary" onclick={() => (dialog = 'quota')}>{t('Change storage quota')}</Button>
        {#if !user.verified}
            <Button variant="secondary" onclick={() => router.post(verification.url(user.id), {}, { preserveScroll: true })}>
                {user.invited ? t('Resend invitation') : t('Resend verification email')}
            </Button>
        {/if}
        {#if !is_self}
            <Button variant="secondary" onclick={() => (dialog = 'role')}>
                {user.role === 'admin' ? t('Remove admin role') : t('Make admin')}
            </Button>
        {/if}
        {#if user.invited}
            <Button variant="destructive" onclick={() => (dialog = 'revoke')}>{t('Revoke invitation')}</Button>
        {:else if !is_self && user.role !== 'admin'}
            <Button variant="destructive" onclick={() => (dialog = 'delete')}>{t('Delete user')}</Button>
        {/if}
    </div>

    <div class="space-y-2">
        <h2 class="font-medium">{t('Activity')}</h2>
        {#if activity.length === 0}
            <p class="text-sm text-muted-foreground">{t('Nothing has been logged yet.')}</p>
        {:else}
            <ul class="divide-y rounded-lg border">
                {#each activity as log (log.id)}
                    <li class="px-4 py-2 text-sm">
                        <span class="font-medium">{log.label}</span>
                        {#if log.detail}· {log.detail}{/if}
                        <span class="block text-muted-foreground">{log.actor ?? t('Unknown')} · {day(log.created_at)}</span>
                    </li>
                {/each}
            </ul>
        {/if}
    </div>
</div>

{#if dialog === 'suspend'}
    <FormDialog title={t('Suspend :name', { name: user.name })} onClose={() => (dialog = null)}>
        <Form {...suspend.form(user.id)} class="space-y-4" options={{ preserveScroll: true }} onSuccess={() => (dialog = null)}>
            {#snippet children({ errors, processing })}
                <p class="text-sm text-muted-foreground">
                    {t('They are signed out everywhere and cannot log in until you unsuspend them.')}
                </p>
                <div class="grid gap-2">
                    <Label for="reason">{t('Reason')}</Label>
                    <Textarea id="reason" name="reason" maxlength={500} required />
                    <InputError message={errors.reason} />
                </div>
                <div class="flex justify-end gap-2">
                    <Button variant="secondary" onclick={() => (dialog = null)}>{t('Cancel')}</Button>
                    <Button type="submit" variant="destructive" disabled={processing}>{t('Suspend')}</Button>
                </div>
            {/snippet}
        </Form>
    </FormDialog>
{:else if dialog === 'quota'}
    <FormDialog title={t('Storage quota')} onClose={() => (dialog = null)}>
        <Form {...quota.form(user.id)} class="space-y-4" options={{ preserveScroll: true }} onSuccess={() => (dialog = null)}>
            {#snippet children({ errors, processing })}
                <div class="grid gap-2">
                    <Label for="megabytes">{t('Quota in MB (empty for the default)')}</Label>
                    <Input
                        id="megabytes"
                        name="megabytes"
                        type="number"
                        min="0"
                        value={user.has_quota_override ? Math.round(user.storage_quota_bytes / 1024 / 1024) : ''}
                    />
                    <InputError message={errors.megabytes} />
                </div>
                <div class="flex justify-end gap-2">
                    <Button variant="secondary" onclick={() => (dialog = null)}>{t('Cancel')}</Button>
                    <Button type="submit" disabled={processing}>{t('Save')}</Button>
                </div>
            {/snippet}
        </Form>
    </FormDialog>
{:else if dialog === 'role'}
    <FormDialog title={t('Role of :name', { name: user.name })} onClose={() => (dialog = null)}>
        <Form {...role.form(user.id)} class="space-y-4" options={{ preserveScroll: true }} onSuccess={() => (dialog = null)}>
            {#snippet children({ processing })}
                <input type="hidden" name="_method" value="patch" />
                <input type="hidden" name="role" value={user.role === 'admin' ? 'user' : 'admin'} />
                <p class="text-sm text-muted-foreground">
                    {user.role === 'admin'
                        ? t('This user will no longer be able to open the admin area.')
                        : t('This user will be able to suspend and delete other users. They must set up two-factor authentication.')}
                </p>
                <div class="flex justify-end gap-2">
                    <Button variant="secondary" onclick={() => (dialog = null)}>{t('Cancel')}</Button>
                    <Button type="submit" disabled={processing}>{t('Confirm')}</Button>
                </div>
            {/snippet}
        </Form>
    </FormDialog>
{:else if dialog === 'revoke'}
    <ConfirmDeleteDialog
        title={t('Revoke invitation')}
        description={t('The invitation link stops working and the pending account is removed. They do not get an email.')}
        confirmLabel={t('Revoke invitation')}
        form={revokeInvitation.form(user.id)}
        onClose={() => (dialog = null)}
    />
{:else if dialog === 'delete'}
    <FormDialog title={t('Delete :name', { name: user.name })} onClose={() => (dialog = null)}>
        <Form {...destroy.form(user.id)} class="space-y-4" options={{ preserveScroll: true }}>
            {#snippet children({ errors, processing })}
                <p class="text-sm text-muted-foreground">
                    {t('This removes the user, all of their data and their files for good. Type their email address to confirm.')}
                </p>
                <div class="grid gap-2">
                    <Label for="email">{t('Email address')}</Label>
                    <Input id="email" name="email" type="email" required autocomplete="off" placeholder={user.email} />
                    <InputError message={errors.email} />
                </div>
                <div class="grid gap-2">
                    <Label for="reason">{t('Reason')}</Label>
                    <Textarea id="reason" name="reason" maxlength={500} required />
                    <p class="text-sm text-muted-foreground">{t('The user receives this reason by email.')}</p>
                    <InputError message={errors.reason} />
                </div>
                <div class="flex justify-end gap-2">
                    <Button variant="secondary" onclick={() => (dialog = null)}>{t('Cancel')}</Button>
                    <Button type="submit" variant="destructive" disabled={processing}>{t('Delete user')}</Button>
                </div>
            {/snippet}
        </Form>
    </FormDialog>
{/if}
