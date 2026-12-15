<script lang="ts">
    import { msg, t } from '@/lib/i18n';
    import Bell from '@lucide/svelte/icons/bell';

    let {
        reminders,
    }: { reminders: App.Modules.Reminders.Data.ReminderData[] } = $props();

    const short: Record<App.Modules.Reminders.Enums.ReminderUnit, string> = {
        days: msg('d'),
        weeks: msg('wk'),
        months: msg('mo'),
    };
</script>

{#if reminders.length > 0}
    <span
        class="inline-flex items-center gap-1 text-xs whitespace-nowrap text-muted-foreground"
        title={t('Reminders before the date')}
    >
        <Bell class="size-3" />
        {reminders
            .map((reminder) => `${reminder.amount} ${t(short[reminder.unit])}`)
            .join(' · ')}
    </span>
{/if}
