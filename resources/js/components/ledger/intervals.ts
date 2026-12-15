import { msg } from '@/lib/i18n';
export const intervalLabels: Record<App.Modules.Ledger.Enums.Interval, string> =
    {
        monthly: msg('Monthly'),
        bimonthly: msg('Every 2 months'),
        quarterly: msg('Quarterly'),
        half_yearly: msg('Half-yearly'),
        yearly: msg('Yearly'),
    };
