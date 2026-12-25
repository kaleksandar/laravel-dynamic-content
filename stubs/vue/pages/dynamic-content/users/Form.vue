<script setup lang="ts">
import {
    Head,
    Link,
    router,
    setLayoutProps,
    useForm,
    usePage,
} from '@inertiajs/vue3';
import { Send } from '@lucide/vue';
import { computed, ref, watch, watchEffect } from 'vue';
import { t } from '@/components/dynamic-content/i18n';
import type { ManagedUser } from '@/components/dynamic-content/types';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { create, edit, index, invite, store, update } from '@/routes/users';

const props = defineProps<{
    user: ManagedUser | null;
}>();

const page = usePage();
const title = computed(() => (props.user ? t('users.edit') : t('users.new')));
const isSelf = computed(() => props.user?.id === page.props.auth.user.id);

watchEffect(() =>
    setLayoutProps({
        breadcrumbs: [
            { title: t('common.users'), href: index() },
            {
                title: props.user?.name ?? title.value,
                href: props.user ? edit(props.user.id) : create(),
            },
        ],
    }),
);

const values = () => ({
    name: props.user?.name ?? '',
    email: props.user?.email ?? '',
    is_admin: props.user?.is_admin ?? false,
});

const form = useForm(values());

// After redirecting from "create" to "edit" the same page component is reused.
watch(
    () => props.user?.id,
    () => {
        form.defaults(values());
        form.reset();
    },
);

function submit(): void {
    form.submit(props.user ? update(props.user.id) : store(), {
        preserveScroll: true,
    });
}

const inviting = ref(false);

function sendInvitation(user: ManagedUser): void {
    router.visit(invite(user.id), {
        preserveScroll: true,
        preserveState: true,
        onStart: () => (inviting.value = true),
        onFinish: () => (inviting.value = false),
    });
}
</script>

<template>
    <Head :title="title" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading
                :title="title"
                :description="user ? user.email : t('users.newDescription')"
            />
            <Button
                v-if="user && !user.email_verified_at"
                variant="outline"
                :disabled="inviting"
                :title="t('users.inviteHelp', { email: user.email })"
                @click="sendInvitation(user)"
            >
                <Send /> {{ t('users.invite') }}
            </Button>
        </div>

        <form class="max-w-2xl space-y-6" @submit.prevent="submit">
            <div class="grid gap-2">
                <Label for="name">{{ t('common.name') }}</Label>
                <Input
                    id="name"
                    v-model="form.name"
                    required
                    autocomplete="off"
                    :aria-invalid="!!form.errors.name"
                />
                <InputError :message="form.errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="email">{{ t('users.emailAddress') }}</Label>
                <Input
                    id="email"
                    v-model="form.email"
                    type="email"
                    required
                    autocomplete="off"
                    :aria-invalid="!!form.errors.email"
                />
                <InputError :message="form.errors.email" />
            </div>

            <div v-if="user" class="grid gap-2">
                <p class="text-sm leading-none font-medium">
                    {{ t('users.emailVerified') }}
                </p>
                <p class="text-sm text-muted-foreground">
                    {{
                        user.email_verified_at
                            ? t('users.verifiedOn', {
                                  date: new Date(
                                      user.email_verified_at,
                                  ).toLocaleString(),
                              })
                            : t('common.no')
                    }}
                </p>
            </div>

            <div class="flex items-start gap-3">
                <Checkbox
                    id="is_admin"
                    v-model="form.is_admin"
                    :disabled="isSelf"
                />
                <div class="grid gap-1">
                    <Label for="is_admin">{{ t('users.admin') }}</Label>
                    <p class="text-sm text-muted-foreground">
                        {{
                            isSelf ? t('users.adminSelf') : t('users.adminHelp')
                        }}
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <Button type="submit" :disabled="form.processing">
                    {{ user ? t('users.save') : t('users.create') }}
                </Button>
                <Button variant="ghost" as-child>
                    <Link :href="index()">{{ t('common.cancel') }}</Link>
                </Button>
            </div>
        </form>
    </div>
</template>
