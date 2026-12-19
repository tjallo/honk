<script module lang="ts">
    import { msg } from '@/lib/i18n';

    export const layout = {
        title: msg('Create an account'),
        description: msg('Enter your details below to create your account'),
    };
</script>

<script lang="ts">
    import { Form } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import InputError from '@/components/InputError.svelte';
    import PasswordInput from '@/components/PasswordInput.svelte';
    import { Button } from '@/components/ui/button';
    import { Checkbox } from '@/components/ui/checkbox';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Spinner } from '@/components/ui/spinner';
    import { t } from '@/lib/i18n';

    let { email, action, passwordRules }: { email: string; action: string; passwordRules: string } = $props();

    let terms = $state(false);
    const timezone = Intl.DateTimeFormat().resolvedOptions().timeZone;
</script>

<AppHead title={t('Create an account')} />

<Form
    {action}
    method="post"
    resetOnSuccess={['password', 'password_confirmation']}
    disableWhileProcessing
    class="flex flex-col gap-6"
>
    {#snippet children({ errors, processing })}
        <div class="grid gap-6">
            <div class="grid gap-2">
                <Label for="email">{t('Email address')}</Label>
                <Input id="email" type="email" value={email} readonly autocomplete="username" />
            </div>

            <div class="grid gap-2">
                <Label for="name">{t('Name')}</Label>
                <Input id="name" type="text" name="name" required autofocus autocomplete="name" placeholder={t('Full name')} />
                <InputError message={errors.name} />
            </div>

            <div class="grid gap-2">
                <Label for="password">{t('Password')}</Label>
                <PasswordInput
                    id="password"
                    name="password"
                    required
                    autocomplete="new-password"
                    passwordrules={passwordRules}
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
                    passwordrules={passwordRules}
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

            <input type="hidden" name="timezone" value={timezone} />

            <Button type="submit" class="mt-2 w-full" disabled={processing}>
                {#if processing}<Spinner />{/if}
                {t('Create an account')}
            </Button>
        </div>
    {/snippet}
</Form>
