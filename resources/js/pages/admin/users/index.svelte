<script module lang="ts">
    import { msg, t } from '@/lib/i18n';
    import { index } from '@/routes/admin/users';

    export const layout = {
        breadcrumbs: [{ title: msg('Users'), href: index() }],
    };
</script>

<script lang="ts">
    import { Form, Link, router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import AdminNav from '@/components/admin/AdminNav.svelte';
    import FormDialog from '@/components/FormDialog.svelte';
    import InputError from '@/components/InputError.svelte';
    import { Badge } from '@/components/ui/badge';
    import { Button } from '@/components/ui/button';
    import { Card, CardContent } from '@/components/ui/card';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Select, SelectContent, SelectItem, SelectTrigger } from '@/components/ui/select';
    import {
        Table,
        TableBody,
        TableCell,
        TableHead,
        TableHeader,
        TableRow,
    } from '@/components/ui/table';
    import { formatBytes, formatDate } from '@/lib/format';
    import { invite, show } from '@/routes/admin/users';

    let { users, page, last_page, total, search, filter, sort }: App.Data.Admin.AdminUsersPageData = $props();

    let inviting = $state(false);

    // svelte-ignore state_referenced_locally
    let typed = $state(search);

    const filters: Record<string, string> = {
        all: msg('All users'),
        unverified: msg('Not verified'),
        suspended: msg('Suspended'),
        admins: msg('Admins'),
        near_quota: msg('Almost out of storage'),
    };
    const sorts: Record<string, string> = {
        created: msg('Newest first'),
        storage: msg('Most storage'),
        active: msg('Last active'),
    };

    function go(next: { search?: string; filter?: string; sort?: string; page?: number }): void {
        const values = { search, filter, sort, page, ...next };
        const query = Object.fromEntries(
            Object.entries(values).filter(
                ([key, value]) =>
                    value &&
                    !(key === 'filter' && value === 'all') &&
                    !(key === 'sort' && value === 'created') &&
                    !(key === 'page' && value === 1),
            ),
        );

        router.get(index.url({ query }), {}, { preserveScroll: true, preserveState: true });
    }

    function status(user: App.Data.Admin.AdminUserData): string {
        if (user.suspended_at) {
            return t('Suspended');
        }

        if (user.invited) {
            return t('Invited');
        }

        return user.verified ? t('Active') : t('Not verified');
    }
</script>

<AppHead title={t('Users')} />

<div class="flex flex-1 flex-col gap-4 p-4">
    <div class="flex items-center justify-between gap-2">
        <h1 class="text-xl font-semibold">{t('Users')}</h1>
        <Button onclick={() => (inviting = true)}>{t('Invite user')}</Button>
    </div>
    <AdminNav />

    <form class="flex gap-2" onsubmit={(event) => { event.preventDefault(); go({ search: typed, page: 1 }); }}>
        <Input
            type="search"
            bind:value={typed}
            placeholder={t('Search by name or email')}
            aria-label={t('Search by name or email')}
        />
        <Button type="submit" variant="secondary">{t('Search')}</Button>
    </form>

    <div class="grid grid-cols-2 gap-2 md:flex">
        <Select value={filter} onValueChange={(value) => go({ filter: value, page: 1 })}>
            <SelectTrigger class="w-full md:w-56" aria-label={t('Filter')}>{t(filters[filter])}</SelectTrigger>
            <SelectContent>
                {#each Object.entries(filters) as [value, label] (value)}
                    <SelectItem {value} label={t(label)} />
                {/each}
            </SelectContent>
        </Select>
        <Select value={sort} onValueChange={(value) => go({ sort: value, page: 1 })}>
            <SelectTrigger class="w-full md:w-48" aria-label={t('Sort')}>{t(sorts[sort])}</SelectTrigger>
            <SelectContent>
                {#each Object.entries(sorts) as [value, label] (value)}
                    <SelectItem {value} label={t(label)} />
                {/each}
            </SelectContent>
        </Select>
    </div>

    <p class="text-sm text-muted-foreground">{t(':count users', { count: total })}</p>

    <div class="grid grid-cols-1 gap-2 md:hidden">
        {#each users as user (user.id)}
            <Card class="py-0">
                <CardContent class="p-4">
                    <Link href={show(user.id)} class="block space-y-1">
                        <p class="font-medium">
                            {user.name}
                            {#if user.role === 'admin'}<Badge variant="secondary">{t('Admin')}</Badge>{/if}
                        </p>
                        <p class="text-sm break-all text-muted-foreground">{user.email}</p>
                        <p class="text-sm text-muted-foreground">
                            {status(user)} · {formatBytes(user.storage_used_bytes)} / {formatBytes(user.storage_quota_bytes)}
                        </p>
                    </Link>
                </CardContent>
            </Card>
        {/each}
    </div>

    <div class="hidden md:block">
        <Table>
            <TableHeader>
                <TableRow>
                    <TableHead>{t('Name')}</TableHead>
                    <TableHead>{t('Status')}</TableHead>
                    <TableHead class="text-right">{t('Vehicles')}</TableHead>
                    <TableHead class="text-right">{t('Storage')}</TableHead>
                    <TableHead>{t('Last active')}</TableHead>
                    <TableHead>{t('Joined')}</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                {#each users as user (user.id)}
                    <TableRow>
                        <TableCell>
                            <Link href={show(user.id)} class="block hover:underline">
                                <span class="font-medium">{user.name}</span>
                                {#if user.role === 'admin'}<Badge variant="secondary">{t('Admin')}</Badge>{/if}
                                <span class="block text-sm text-muted-foreground">{user.email}</span>
                            </Link>
                        </TableCell>
                        <TableCell>{status(user)}</TableCell>
                        <TableCell class="text-right tabular-nums">{user.vehicles_count}</TableCell>
                        <TableCell class="text-right tabular-nums">
                            {formatBytes(user.storage_used_bytes)} / {formatBytes(user.storage_quota_bytes)}
                        </TableCell>
                        <TableCell>{user.last_active_at ? formatDate(user.last_active_at.slice(0, 10)) : '-'}</TableCell>
                        <TableCell>{formatDate(user.created_at.slice(0, 10))}</TableCell>
                    </TableRow>
                {/each}
            </TableBody>
        </Table>
    </div>

    {#if last_page > 1}
        <div class="flex items-center justify-between">
            <Button variant="secondary" disabled={page <= 1} onclick={() => go({ page: page - 1 })}>
                {t('Previous')}
            </Button>
            <span class="text-sm text-muted-foreground">{page} / {last_page}</span>
            <Button variant="secondary" disabled={page >= last_page} onclick={() => go({ page: page + 1 })}>
                {t('Next')}
            </Button>
        </div>
    {/if}
</div>

{#if inviting}
    <FormDialog title={t('Invite user')} onClose={() => (inviting = false)}>
        <Form {...invite.form()} class="space-y-4" options={{ preserveScroll: true }} onSuccess={() => (inviting = false)}>
            {#snippet children({ errors, processing })}
                <p class="text-sm text-muted-foreground">
                    {t('They receive an email with a link to create their account. The link is valid for 7 days.')}
                </p>
                <div class="grid gap-2">
                    <Label for="email">{t('Email address')}</Label>
                    <Input id="email" name="email" type="email" required autocomplete="off" />
                    <InputError message={errors.email} />
                </div>
                <div class="flex justify-end gap-2">
                    <Button variant="secondary" onclick={() => (inviting = false)}>{t('Cancel')}</Button>
                    <Button type="submit" disabled={processing}>{t('Send invitation')}</Button>
                </div>
            {/snippet}
        </Form>
    </FormDialog>
{/if}
