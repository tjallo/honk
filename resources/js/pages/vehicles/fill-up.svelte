<script module lang="ts">
    import { msg, t } from '@/lib/i18n';
    import { fillUp } from '@/routes';

    export const layout = {
        breadcrumbs: [{ title: msg('Log fill-up'), href: fillUp() }],
    };
</script>

<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import Camera from '@lucide/svelte/icons/camera';
    import Images from '@lucide/svelte/icons/images';
    import { toast } from 'svelte-sonner';
    import AppHead from '@/components/AppHead.svelte';
    import TextLink from '@/components/TextLink.svelte';
    import { Button } from '@/components/ui/button';
    import FuelForm from '@/components/vehicles/FuelForm.svelte';
    import { send, upload } from '@/lib/uploads';
    import { index, show } from '@/routes/vehicles';
    import { store } from '@/routes/vehicles/fuel-drafts';

    let {
        vehicles,
        vehicle_id,
        fuel_grades,
        stations,
    }: App.Modules.Vehicles.Data.FillUpPageData = $props();

    // Follows the vehicle chosen in the form.
    // svelte-ignore state_referenced_locally
    let selected = $state(vehicle_id);
    /** The draft the photos go to, once the first one has made it. */
    let draft = $state<{ id: number; vehicleId: number } | null>(null);
    let progress = $state<string | null>(null);
    let camera = $state<HTMLInputElement>();
    let gallery = $state<HTMLInputElement>();

    const current = $derived(draft?.vehicleId === selected ? draft : null);

    async function addPhotos(input: HTMLInputElement) {
        const files = [...(input.files ?? [])];
        input.value = '';
        const vehicleId = selected;

        if (vehicleId === null || files.length === 0) {
            return;
        }

        progress = t('Saving…');

        try {
            let id = current?.id;

            if (id === undefined) {
                ({ id } = (await send('POST', store.url(vehicleId))) as {
                    id: number;
                });
                draft = { id, vehicleId };
            }

            for (const [number, file] of files.entries()) {
                progress = t('Uploading :number of :total…', {
                    number: number + 1,
                    total: files.length,
                });
                await upload(
                    file,
                    { type: 'fuel_entry', id },
                    () => {},
                    new AbortController().signal,
                );
            }

            toast.success(t('Photo saved to an incomplete fill-up.'));
        } catch (error) {
            toast.error((error as Error).message);
        }

        progress = null;
    }
</script>

<AppHead title={t('Log fill-up')} />

<div class="mx-auto w-full max-w-md space-y-4 p-4">
    <h1 class="text-xl font-semibold">{t('Log fill-up')}</h1>

    {#if vehicle_id === null}
        <p class="text-muted-foreground">
            {t('You need a vehicle before you can log a fill-up.')}
        </p>
        <TextLink href={index()}>{t('Go to vehicles')}</TextLink>
    {:else}
        {#if page.props.uploadsEnabled && selected !== null}
            <div class="space-y-2">
                <div class="grid grid-cols-2 gap-3">
                    <Button
                        variant="outline"
                        class="h-20 flex-col gap-2 whitespace-normal"
                        disabled={progress !== null}
                        onclick={() => camera?.click()}
                    >
                        <Camera class="size-6" />
                        {current ? t('Take another photo') : t('Take photo')}
                    </Button>
                    <Button
                        variant="outline"
                        class="h-20 flex-col gap-2"
                        disabled={progress !== null}
                        onclick={() => gallery?.click()}
                    >
                        <Images class="size-6" />
                        {t('Choose photo')}
                    </Button>
                </div>
                <input
                    bind:this={camera}
                    type="file"
                    accept="image/*"
                    capture="environment"
                    class="hidden"
                    onchange={(event) => addPhotos(event.currentTarget)}
                />
                <input
                    bind:this={gallery}
                    type="file"
                    accept="image/*"
                    multiple
                    class="hidden"
                    data-test="draft-photo-input"
                    onchange={(event) => addPhotos(event.currentTarget)}
                />
                {#if progress !== null}
                    <p class="text-sm text-muted-foreground" role="status">
                        {progress}
                    </p>
                {:else if current}
                    <Button asChild class="w-full">
                        {#snippet children(props)}
                            <Link
                                {...props}
                                href={show(current.vehicleId, {
                                    query: { tab: 'fuel' },
                                })}
                            >
                                {t('Done')}
                            </Link>
                        {/snippet}
                    </Button>
                {:else}
                    <p class="text-center text-sm text-muted-foreground">
                        {t('Snap the pump now, fill in the rest later.')}
                    </p>
                {/if}
            </div>
        {/if}

        <FuelForm
            {vehicles}
            selectedId={vehicle_id}
            fuelGrades={fuel_grades}
            {stations}
            onVehicleChange={(id) => (selected = id)}
        />
    {/if}
</div>
