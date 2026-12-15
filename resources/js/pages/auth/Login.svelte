<script module lang="ts">
    import { msg, t } from '@/lib/i18n';
    export const layout = {
        title: msg('Log in to your account'),
        description: msg('Enter your email and password below to log in'),
    };
</script>

<script lang="ts">
    import { Form } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import Turnstile from '@/components/Turnstile.svelte';
    import InputError from '@/components/InputError.svelte';
    import PasswordInput from '@/components/PasswordInput.svelte';
    import TextLink from '@/components/TextLink.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Spinner } from '@/components/ui/spinner';
    import { register } from '@/routes';
    import { store } from '@/routes/login';
    import { request } from '@/routes/password';

    let {
        status = '',
        canResetPassword,
        turnstileSiteKey = null,
        canRegister = false,
    }: {
        status?: string;
        canResetPassword: boolean;
        turnstileSiteKey?: string | null;
        canRegister?: boolean;
    } = $props();
</script>

<AppHead title={t('Log in')} />

{#if status}
    <div class="mb-4 text-center text-sm font-medium text-green-600">
        {status}
    </div>
{/if}

<Form
    {...store.form()}
    resetOnSuccess={['password']}
    class="flex flex-col gap-6"
>
    {#snippet children({ errors, processing })}
        <div class="grid gap-6">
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
                <div class="flex items-center justify-between">
                    <Label for="password">{t('Password')}</Label>
                    {#if canResetPassword}
                        <TextLink href={request()} class="text-sm">
                            {t('Forgot your password?')}
                        </TextLink>
                    {/if}
                </div>
                <PasswordInput
                    id="password"
                    name="password"
                    required
                    autocomplete="current-password"
                    placeholder={t('Password')}
                />
                <InputError message={errors.password} />
            </div>

            <Turnstile siteKey={turnstileSiteKey} />

            <Button
                type="submit"
                class="mt-4 w-full"
                disabled={processing}
                data-test="login-button"
            >
                {#if processing}<Spinner />{/if}
                {t('Log in')}
            </Button>
        </div>

        {#if canRegister}
            <div class="text-center text-sm text-muted-foreground">
                {t("Don't have an account?")}
                <TextLink href={register()}>{t('Create an account')}</TextLink>
            </div>
        {/if}
    {/snippet}
</Form>
