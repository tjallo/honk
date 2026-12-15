<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import { onMount } from 'svelte';

    let { siteKey }: { siteKey: string | null } = $props();

    type TurnstileApi = {
        render: (element: HTMLElement, options: { sitekey: string }) => string;
        reset: (widgetId: string) => void;
        remove: (widgetId: string) => void;
    };
    type TurnstileWindow = Window & { turnstile?: TurnstileApi };

    const SCRIPT_ID = 'cf-turnstile-script';
    let container = $state<HTMLElement>();

    onMount(() => {
        if (!siteKey || !container) {
            return;
        }

        const key = siteKey;
        const element = container;
        let widgetId: string | undefined;

        const render = () => {
            const api = (window as TurnstileWindow).turnstile;

            if (api && widgetId === undefined) {
                widgetId = api.render(element, { sitekey: key });
            }
        };

        // Loaded once and kept: in-app navigation does not reload the page, and the script warns when it runs twice.
        let script = document.getElementById(SCRIPT_ID) as HTMLScriptElement | null;

        if ((window as TurnstileWindow).turnstile) {
            render();
        } else {
            if (!script) {
                script = document.createElement('script');
                script.id = SCRIPT_ID;
                script.src =
                    'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
                script.async = true;
                document.head.appendChild(script);
            }

            script.addEventListener('load', render);
        }

        // A token works once, so ask for a new one after every submit.
        const stop = router.on('finish', () => {
            if (widgetId !== undefined) {
                (window as TurnstileWindow).turnstile?.reset(widgetId);
            }
        });

        return () => {
            stop();
            script?.removeEventListener('load', render);

            if (widgetId !== undefined) {
                (window as TurnstileWindow).turnstile?.remove(widgetId);
            }
        };
    });
</script>

{#if siteKey}
    <div class="flex justify-center" bind:this={container}></div>
{/if}
