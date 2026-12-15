<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import { onMount } from 'svelte';

    let { siteKey }: { siteKey: string | null } = $props();

    type TurnstileWindow = Window & { turnstile?: { reset: () => void } };

    onMount(() => {
        if (!siteKey) {
            return;
        }

        const script = document.createElement('script');
        script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js';
        script.async = true;
        document.head.appendChild(script);

        // A token works once, so ask for a new one after every submit.
        const stop = router.on('finish', () =>
            (window as TurnstileWindow).turnstile?.reset(),
        );

        return () => {
            stop();
            script.remove();
        };
    });
</script>

{#if siteKey}
    <div class="cf-turnstile" data-sitekey={siteKey}></div>
{/if}
