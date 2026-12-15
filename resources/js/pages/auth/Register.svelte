<script module lang="ts">
    import { msg } from '@/lib/i18n';
    export const layout = {
        title: msg('Create an account'),
        description: msg('Enter your details below to create your account'),
    };
</script>

<script lang="ts">
    import { t } from '@/lib/i18n';
    import { Form } from '@inertiajs/svelte';
    import { onMount } from 'svelte';
    import AppHead from '@/components/AppHead.svelte';
    import InputError from '@/components/InputError.svelte';
    import PasswordInput from '@/components/PasswordInput.svelte';
    import TextLink from '@/components/TextLink.svelte';
    import { Button } from '@/components/ui/button';
    import { Checkbox } from '@/components/ui/checkbox';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Spinner } from '@/components/ui/spinner';
    import { login, register } from '@/routes';
    import { store } from '@/routes/register';

    let {
        startedAt,
        turnstileSiteKey = null,
        locale,
    }: {
        startedAt: string;
        turnstileSiteKey?: string | null;
        locale: string;
    } = $props();

    let terms = $state(false);
    const timezone = Intl.DateTimeFormat().resolvedOptions().timeZone;

    onMount(() => {
        if (!turnstileSiteKey) {
            return;
        }

        const script = document.createElement('script');
        script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js';
        script.async = true;
        document.head.appendChild(script);

        return () => script.remove();
    });
</script>

<AppHead title={t('Create an account')} />

<Form
    {...store.form()}
    resetOnSuccess={['password', 'password_confirmation']}
    disableWhileProcessing
    class="flex flex-col gap-6"
>
    {#snippet children({ errors, processing })}
        <div class="grid gap-6">
            <div class="grid gap-2">
                <Label for="name">{t('Name')}</Label>
                <Input
                    id="name"
                    type="text"
                    name="name"
                    required
                    autofocus
                    autocomplete="name"
                    placeholder={t('Full name')}
                />
                <InputError message={errors.name} />
            </div>

            <div class="grid gap-2">
                <Label for="email">{t('Email address')}</Label>
                <Input
                    id="email"
                    type="email"
                    name="email"
                    required
                    autocomplete="email"
                    placeholder="email@example.com"
                />
                <InputError message={errors.email} />
            </div>

            <div class="grid gap-2">
                <Label for="password">{t('Password')}</Label>
                <PasswordInput
                    id="password"
                    name="password"
                    required
                    autocomplete="new-password"
                    placeholder={t('Password')}
                />
                <InputError message={errors.password} />
            </div>

            <div class="grid gap-2">
                <Label for="password_confirmation">{t('Confirm password')}</Label>
                <PasswordInput
                    id="password_confirmation"
                    name="password_confirmation"
                    required
                    autocomplete="new-password"
                    placeholder={t('Confirm password')}
                />
                <InputError message={errors.password_confirmation} />
            </div>

            <div class="grid gap-2">
                <Label for="terms" class="flex items-start gap-3 font-normal">
                    <Checkbox id="terms" bind:checked={terms} class="mt-0.5" />
                    <span>{t('I am at least 16 years old and agree to the terms of use.')}</span>
                </Label>
                <input type="hidden" name="terms" value={terms ? 1 : 0} />
                <InputError message={errors.terms} />
            </div>

            <input type="hidden" name="locale" value={locale} />
            <input type="hidden" name="timezone" value={timezone} />
            <input type="hidden" name="started_at" value={startedAt} />
            <div class="absolute -left-[9999px]" aria-hidden="true">
                <label for="website">Website</label>
                <input id="website" type="text" name="website" tabindex="-1" autocomplete="off" />
            </div>

            {#if turnstileSiteKey}
                <div class="cf-turnstile" data-sitekey={turnstileSiteKey}></div>
            {/if}

            <Button type="submit" class="mt-2 w-full" disabled={processing}>
                {#if processing}<Spinner />{/if}
                {t('Create an account')}
            </Button>
        </div>

        <div class="text-center text-sm text-muted-foreground">
            {t('Already have an account?')}
            <TextLink href={login()}>{t('Log in')}</TextLink>
        </div>
    {/snippet}
</Form>
