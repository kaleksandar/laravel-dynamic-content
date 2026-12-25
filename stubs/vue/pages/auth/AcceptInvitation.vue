<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { t } from '@/components/dynamic-content/i18n';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';

defineOptions({
    layout: {
        title: t('invitation.title'),
        description: t('invitation.description'),
    },
});

defineProps<{
    /** Null when the link is invalid, expired or already used. */
    email: string | null;
    action: string | null;
    passwordRules: string;
}>();
</script>

<template>
    <Head :title="t('invitation.title')" />

    <div v-if="!action" class="space-y-6 text-center text-sm">
        <p>
            {{ t('invitation.expired') }}
        </p>
        <TextLink :href="login()">{{ t('invitation.login') }}</TextLink>
    </div>

    <Form
        v-else
        :action="action"
        method="post"
        :reset-on-error="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
    >
        <div class="grid gap-6">
            <div class="grid gap-2">
                <Label for="email">{{ t('users.email') }}</Label>
                <Input
                    id="email"
                    type="email"
                    autocomplete="username"
                    :model-value="email ?? ''"
                    readonly
                />
            </div>

            <div class="grid gap-2">
                <Label for="password">{{ t('invitation.password') }}</Label>
                <PasswordInput
                    id="password"
                    name="password"
                    autocomplete="new-password"
                    required
                    autofocus
                    :placeholder="t('invitation.password')"
                    :passwordrules="passwordRules"
                />
                <InputError :message="errors.password" />
            </div>

            <div class="grid gap-2">
                <Label for="password_confirmation">{{
                    t('invitation.confirmPassword')
                }}</Label>
                <PasswordInput
                    id="password_confirmation"
                    name="password_confirmation"
                    autocomplete="new-password"
                    required
                    :placeholder="t('invitation.confirmPassword')"
                    :passwordrules="passwordRules"
                />
            </div>

            <Button type="submit" class="mt-4 w-full" :disabled="processing">
                <Spinner v-if="processing" />
                {{ t('invitation.submit') }}
            </Button>
        </div>
    </Form>
</template>
