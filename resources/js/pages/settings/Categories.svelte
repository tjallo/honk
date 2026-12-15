<script module lang="ts">
    import { msg, t } from '@/lib/i18n';
    import { index } from '@/routes/categories';

    export const layout = {
        breadcrumbs: [{ title: msg('Categories'), href: index() }],
    };
</script>

<script lang="ts">
    import Pencil from '@lucide/svelte/icons/pencil';
    import Plus from '@lucide/svelte/icons/plus';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import AppHead from '@/components/AppHead.svelte';
    import ConfirmDeleteDialog from '@/components/ConfirmDeleteDialog.svelte';
    import FormDialog from '@/components/FormDialog.svelte';
    import CategoryForm from '@/components/ledger/CategoryForm.svelte';
    import { Badge } from '@/components/ui/badge';
    import { Button } from '@/components/ui/button';
    import { Card, CardContent } from '@/components/ui/card';
    import {
        Table,
        TableBody,
        TableCell,
        TableHead,
        TableHeader,
        TableRow,
    } from '@/components/ui/table';
    import { destroy } from '@/routes/categories';

    type Category = App.Modules.Ledger.Data.CategoryData;

    let { categories }: App.Modules.Ledger.Data.CategoriesPageData = $props();

    let editing = $state<Category | 'new' | null>(null);
    let deleting = $state<Category | null>(null);
</script>

<AppHead title={t('Categories')} />

{#snippet actions(category: Category)}
    {#if !category.is_system}
        <Button
            variant="ghost"
            size="icon"
            aria-label={t('Edit :name', { name: category.name })}
            onclick={() => (editing = category)}
        >
            <Pencil class="size-4" />
        </Button>
        <Button
            variant="ghost"
            size="icon"
            aria-label={t('Delete :name', { name: category.name })}
            onclick={() => (deleting = category)}
        >
            <Trash2 class="size-4" />
        </Button>
    {/if}
{/snippet}

<div class="space-y-4">
    <div class="flex items-center justify-between">
        <h1 class="text-xl font-semibold">{t('Categories')}</h1>
        <Button onclick={() => (editing = 'new')}>
            <Plus class="size-4" />
            {t('Add category')}
        </Button>
    </div>
    <p class="text-sm text-muted-foreground">
        {t("Fixed costs are left out of a vehicle's running cost per km.")}
    </p>

    <div class="grid grid-cols-1 gap-2 md:hidden">
        {#each categories as category (category.id)}
            <Card class="py-0">
                <CardContent class="flex items-center justify-between gap-2 p-4">
                    <div>
                        <p class="font-medium">
                            {category.name}
                            {#if category.is_system}
                                <Badge variant="secondary">{t('System')}</Badge>
                            {/if}
                        </p>
                        {#if category.is_fixed}
                            <p class="text-sm text-muted-foreground">
                                {t('Fixed cost')}
                            </p>
                        {/if}
                    </div>
                    <div class="flex items-center">
                        {@render actions(category)}
                    </div>
                </CardContent>
            </Card>
        {/each}
    </div>

    <div class="hidden md:block">
        <Table>
            <TableHeader>
                <TableRow>
                    <TableHead>{t('Name')}</TableHead>
                    <TableHead class="text-right">{t('Actions')}</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                {#each categories as category (category.id)}
                    <TableRow>
                        <TableCell class="font-medium">
                            {category.name}
                            {#if category.is_system}
                                <Badge variant="secondary">{t('System')}</Badge>
                            {/if}
                            {#if category.is_fixed}
                                <Badge variant="outline">{t('Fixed')}</Badge>
                            {/if}
                        </TableCell>
                        <TableCell class="text-right">
                            {@render actions(category)}
                        </TableCell>
                    </TableRow>
                {/each}
            </TableBody>
        </Table>
    </div>
</div>

{#if editing}
    <FormDialog
        title={editing === 'new' ? t('Add category') : t('Edit category')}
        onClose={() => (editing = null)}
    >
            <CategoryForm
                category={editing === 'new' ? null : editing}
                onDone={() => (editing = null)}
            />
    </FormDialog>
{/if}

{#if deleting}
    <ConfirmDeleteDialog
        title={t('Delete :name?', { name: deleting.name })}
        description={t('This cannot be undone.')}
        form={destroy.form(deleting.id)}
        onClose={() => (deleting = null)}
    />
{/if}
