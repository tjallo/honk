<script module lang="ts">
    import { msg, t } from '@/lib/i18n';
    import { index } from '@/routes/notifications';

    export const layout = {
        breadcrumbs: [{ title: msg('Notifications'), href: index() }],
    };
</script>

<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import { Button } from '@/components/ui/button';
    import { formatDaysLeft, today } from '@/lib/format';
    import { read, readAll } from '@/routes/notifications';

    let {
        notifications,
    }: App.Modules.Reminders.Data.NotificationsPageData = $props();

    const unread = $derived(notifications.some((item) => !item.read));

    function age(createdAt: string): string {
        const day = new Date(createdAt).toLocaleDateString('sv-SE');

        return formatDaysLeft(
            Math.round((Date.parse(day) - Date.parse(today())) / 86_400_000),
        );
    }
</script>

<AppHead title={t('Notifications')} />

<div class="flex flex-1 flex-col gap-4 p-4">
    <div class="flex items-center justify-between gap-2">
        <h1 class="text-xl font-semibold">{t('Notifications')}</h1>
        {#if unread}
            <Button
                variant="outline"
                onclick={() =>
                    router.post(readAll(), {}, { preserveScroll: true })}
            >
                {t('Mark all read')}
            </Button>
        {/if}
    </div>

    {#if notifications.length === 0}
        <p class="text-muted-foreground">
            {t('Nothing yet. Reminders show up here.')}
        </p>
    {:else}
        <ul class="divide-y rounded-lg border">
            {#each notifications as item (item.id)}
                <li>
                    <button
                        type="button"
                        class="flex w-full cursor-pointer items-start gap-3 px-4 py-3 text-left hover:bg-muted"
                        onclick={() => router.post(read(item.id))}
                    >
                        <span
                            class="mt-2 size-2 shrink-0 rounded-full {item.read
                                ? ''
                                : 'bg-primary'}"
                        ></span>
                        <span class="min-w-0">
                            <span
                                class="block break-words {item.read
                                    ? ''
                                    : 'font-medium'}"
                            >
                                {item.message}
                            </span>
                            <span class="block text-sm text-muted-foreground">
                                {#if item.vehicle_name}{item.vehicle_name} ·
                                {/if}{age(item.created_at)}
                            </span>
                        </span>
                    </button>
                </li>
            {/each}
        </ul>
    {/if}
</div>
