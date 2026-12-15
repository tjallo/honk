<script lang="ts">
    import { page } from '@inertiajs/svelte';
    import markDark from '../../images/honk-favicon-dark.svg';
    import markLight from '../../images/honk-favicon-light.svg';
    import logoDark from '../../images/honk-logo-dark.svg';
    import logoLight from '../../images/honk-logo-light.svg';

    const name = $derived(page.props.name);
</script>

<!-- The collapsed sidebar only has room for the mark. -->
<span class="group-data-[collapsible=icon]:hidden">
    <img src={logoLight} alt={name} class="h-9 w-auto dark:hidden" />
    <img src={logoDark} alt={name} class="hidden h-9 w-auto dark:block" />
</span>
<span class="hidden group-data-[collapsible=icon]:block">
    <img src={markLight} alt={name} class="size-8 dark:hidden" />
    <img src={markDark} alt={name} class="hidden size-8 dark:block" />
</span>
