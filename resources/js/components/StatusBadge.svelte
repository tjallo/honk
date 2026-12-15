<script lang="ts">
    import { msg, t } from '@/lib/i18n';
    import { Badge } from '@/components/ui/badge';

    let { status }: { status: string } = $props();

    const badges: Record<
        string,
        {
            label: string;
            variant: 'outline' | 'secondary' | 'destructive';
            class?: string;
        }
    > = {
        ok: { label: msg('OK'), variant: 'outline', class: 'text-green-600' },
        due_soon: {
            label: msg('Due soon'),
            variant: 'secondary',
            class: 'text-amber-600',
        },
        overdue: { label: msg('Overdue'), variant: 'destructive' },
        expiring: {
            label: msg('Expiring'),
            variant: 'secondary',
            class: 'text-amber-600',
        },
        expired: { label: msg('Expired'), variant: 'destructive' },
        never: {
            label: msg('Never logged'),
            variant: 'outline',
            class: 'border-dashed border-muted-foreground text-muted-foreground',
        },
    };
    const badge = $derived(badges[status]);
</script>

{#if badge}
    <Badge variant={badge.variant} class={badge.class}>{t(badge.label)}</Badge>
{/if}
