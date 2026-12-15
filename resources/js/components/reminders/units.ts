import { msg } from '@/lib/i18n';
export const unitLabels: Record<
    App.Modules.Reminders.Enums.ReminderUnit,
    string
> = {
    days: msg('days'),
    weeks: msg('weeks'),
    months: msg('months'),
};
