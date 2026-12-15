<script lang="ts">
    import { t } from '@/lib/i18n';
    import { router } from '@inertiajs/svelte';
    import Camera from '@lucide/svelte/icons/camera';
    import Upload from '@lucide/svelte/icons/upload';
    import X from '@lucide/svelte/icons/x';
    import InputError from '@/components/InputError.svelte';
    import { Button } from '@/components/ui/button';
    import { upload } from '@/lib/uploads';
    import type { UploadTarget } from '@/lib/uploads';

    let { target }: { target: UploadTarget } = $props();

    type Running = {
        key: number;
        name: string;
        fraction: number;
        controller: AbortController;
    };

    let running = $state<Running[]>([]);
    let errors = $state<string[]>([]);
    let next = 0;
    let picker = $state<HTMLInputElement>();
    let camera = $state<HTMLInputElement>();

    async function start(input: HTMLInputElement) {
        const files = [...(input.files ?? [])];
        input.value = '';
        errors = [];

        for (const file of files) {
            const key = next++;
            const controller = new AbortController();
            running.push({ key, name: file.name, fraction: 0, controller });

            try {
                await upload(
                    file,
                    target,
                    (fraction) => {
                        const item = running.find((other) => other.key === key);

                        if (item) {
                            item.fraction = fraction;
                        }
                    },
                    controller.signal,
                );
                router.reload();
                // Again once the queue has had time to make the thumbnail.
                setTimeout(() => router.reload(), 4000);
            } catch (error) {
                if (!controller.signal.aborted) {
                    errors.push(`${file.name}: ${(error as Error).message}`);
                }
            }

            running = running.filter((other) => other.key !== key);
        }
    }
</script>

<div class="space-y-2">
    <div class="flex flex-wrap gap-2">
        <Button variant="outline" size="sm" onclick={() => picker?.click()}>
            <Upload class="size-4" />
            {t('Add files')}
        </Button>
        <Button
            variant="outline"
            size="sm"
            class="md:hidden"
            onclick={() => camera?.click()}
        >
            <Camera class="size-4" />
            {t('Take photo')}
        </Button>
    </div>
    <input
        bind:this={picker}
        type="file"
        multiple
        accept="image/*,video/*,audio/*,application/pdf"
        class="hidden"
        data-test="attachment-input"
        onchange={(event) => start(event.currentTarget)}
    />
    <input
        bind:this={camera}
        type="file"
        accept="image/*"
        capture="environment"
        class="hidden"
        onchange={(event) => start(event.currentTarget)}
    />

    {#each running as item (item.key)}
        <div class="flex items-center gap-2 text-sm">
            <div class="min-w-0 flex-1">
                <p class="truncate">{item.name}</p>
                <progress
                    class="h-2 w-full accent-primary"
                    max="1"
                    value={item.fraction}
                ></progress>
            </div>
            <Button
                variant="ghost"
                size="icon"
                aria-label={t('Cancel :name', { name: item.name })}
                onclick={() => item.controller.abort()}
            >
                <X class="size-4" />
            </Button>
        </div>
    {/each}

    {#each errors as error (error)}
        <InputError message={error} />
    {/each}
</div>
