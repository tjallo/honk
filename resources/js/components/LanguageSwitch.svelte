<script lang="ts">
    import Globe from '@lucide/svelte/icons/globe';
    import { Button } from '@/components/ui/button';
    import {
        DropdownMenu,
        DropdownMenuContent,
        DropdownMenuItem,
        DropdownMenuTrigger,
    } from '@/components/ui/dropdown-menu';
    import { languages, locale, setLanguage, t } from '@/lib/i18n';

    const current = $derived(
        languages.find((language) => language.value === locale())?.label,
    );
</script>

<DropdownMenu>
    <DropdownMenuTrigger asChild>
        {#snippet children(props)}
            <Button
                {...props}
                variant="ghost"
                size="sm"
                class="text-muted-foreground"
                aria-label={t('Language')}
            >
                <Globe class="mr-2 size-4" />
                {current}
            </Button>
        {/snippet}
    </DropdownMenuTrigger>
    <DropdownMenuContent align="center" side="top" sideOffset={4}>
        {#each languages as language (language.value)}
            <DropdownMenuItem asChild>
                {#snippet children(props)}
                    <button
                        type="button"
                        class={props.class}
                        onclick={() => {
                            props.onClick?.();
                            setLanguage(language.value);
                        }}
                    >
                        {language.label}
                    </button>
                {/snippet}
            </DropdownMenuItem>
        {/each}
    </DropdownMenuContent>
</DropdownMenu>
