<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    ArrowDown,
    ArrowUp,
    ArrowUpDown,
    Pencil,
    Plus,
    Search,
    Trash2,
} from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import ConfirmDialog from '@/components/dynamic-content/ConfirmDialog.vue';
import { t } from '@/components/dynamic-content/i18n';
import type {
    ManagedUser,
    Paginated,
} from '@/components/dynamic-content/types';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { create, destroy, edit, index } from '@/routes/users';

type Filters = {
    search: string;
    sort: string;
    direction: 'asc' | 'desc';
};

const props = defineProps<{
    users: Paginated<ManagedUser>;
    filters: Filters;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: t('common.users'), href: index() }],
    },
});

const page = usePage();
const currentUserId = computed(() => page.props.auth.user.id);

/* ---------------- Search & sort (kept in the URL) ---------------- */

const columns = [
    { key: 'name', label: t('common.name') },
    { key: 'email', label: t('users.email') },
    { key: 'created_at', label: t('users.created') },
];

const search = ref(props.filters.search);

function load(changes: Partial<Filters>): void {
    const filters = { ...props.filters, ...changes };
    const query: Record<string, string> = {};

    if (filters.search) {
        query.search = filters.search;
    }
    if (filters.sort !== 'name' || filters.direction !== 'asc') {
        query.sort = filters.sort;
        query.direction = filters.direction;
    }

    router.get(index().url, query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        only: ['users', 'filters'],
    });
}

let searchTimer: ReturnType<typeof setTimeout> | undefined;

watch(search, (value) => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => load({ search: value.trim() }), 300);
});

onBeforeUnmount(() => clearTimeout(searchTimer));

function sortBy(column: string): void {
    const direction =
        props.filters.sort === column && props.filters.direction === 'asc'
            ? 'desc'
            : 'asc';

    load({ sort: column, direction });
}

function sortIcon(column: string) {
    if (props.filters.sort !== column) {
        return ArrowUpDown;
    }

    return props.filters.direction === 'asc' ? ArrowUp : ArrowDown;
}

function ariaSort(column: string): 'ascending' | 'descending' | undefined {
    if (props.filters.sort !== column) {
        return undefined;
    }

    return props.filters.direction === 'asc' ? 'ascending' : 'descending';
}

/* ---------------- Delete ---------------- */

const userToDelete = ref<ManagedUser | null>(null);
const confirmOpen = ref(false);
const deleting = ref(false);

function askDelete(user: ManagedUser): void {
    userToDelete.value = user;
    confirmOpen.value = true;
}

function deleteUser(): void {
    if (!userToDelete.value) {
        return;
    }

    router.visit(destroy(userToDelete.value.id), {
        preserveScroll: true,
        onStart: () => (deleting.value = true),
        onFinish: () => {
            deleting.value = false;
            confirmOpen.value = false;
        },
    });
}
</script>

<template>
    <Head :title="t('common.users')" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading
                :title="t('common.users')"
                :description="
                    t(filters.search ? 'users.found' : 'users.count', {
                        count: users.total,
                    })
                "
            />
            <Button as-child>
                <Link :href="create()"><Plus /> {{ t('users.new') }}</Link>
            </Button>
        </div>

        <div class="relative w-full max-w-sm">
            <Search
                class="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground"
            />
            <Input
                v-model="search"
                type="search"
                :placeholder="t('users.searchPlaceholder')"
                :aria-label="t('users.search')"
                class="pl-8"
            />
        </div>

        <div
            v-if="users.data.length === 0"
            class="rounded-xl border border-dashed p-8 text-center text-sm text-muted-foreground"
        >
            {{ filters.search ? t('users.noResults') : t('users.empty') }}
        </div>

        <div
            v-else
            class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border"
        >
            <table class="w-full text-sm">
                <thead class="bg-muted/50 text-left">
                    <tr>
                        <th
                            v-for="column in columns"
                            :key="column.key"
                            class="px-2 py-1 font-medium"
                            :aria-sort="ariaSort(column.key)"
                        >
                            <Button
                                variant="ghost"
                                size="sm"
                                class="font-medium"
                                @click="sortBy(column.key)"
                            >
                                {{ column.label }}
                                <component
                                    :is="sortIcon(column.key)"
                                    class="size-3.5 text-muted-foreground"
                                />
                            </Button>
                        </th>
                        <th class="px-4 py-2"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="user in users.data"
                        :key="user.id"
                        class="border-t"
                    >
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2">
                                <span class="max-w-64 truncate">
                                    {{ user.name }}
                                </span>
                                <Badge v-if="user.is_admin" variant="secondary">
                                    {{ t('users.admin') }}
                                </Badge>
                                <Badge
                                    v-if="user.id === currentUserId"
                                    variant="outline"
                                >
                                    {{ t('users.you') }}
                                </Badge>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2">
                                <span class="max-w-64 truncate">
                                    {{ user.email }}
                                </span>
                                <Badge
                                    v-if="!user.email_verified_at"
                                    variant="outline"
                                    class="text-muted-foreground"
                                >
                                    {{ t('users.unverified') }}
                                </Badge>
                            </div>
                        </td>
                        <td
                            class="px-4 py-3 whitespace-nowrap text-muted-foreground"
                        >
                            {{
                                user.created_at
                                    ? new Date(user.created_at).toLocaleString()
                                    : '—'
                            }}
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-1">
                                <Button variant="ghost" size="icon-sm" as-child>
                                    <Link
                                        :href="edit(user.id)"
                                        :aria-label="
                                            t('common.editNamed', {
                                                name: user.name,
                                            })
                                        "
                                    >
                                        <Pencil />
                                    </Link>
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="icon-sm"
                                    :aria-label="
                                        t('common.deleteNamed', {
                                            name: user.name,
                                        })
                                    "
                                    :disabled="user.id === currentUserId"
                                    @click="askDelete(user)"
                                >
                                    <Trash2 />
                                </Button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <nav
            v-if="users.last_page > 1"
            class="flex flex-wrap items-center gap-1"
            :aria-label="t('common.pagination')"
        >
            <template v-for="link in users.links" :key="link.label">
                <Button
                    v-if="link.url"
                    :variant="link.active ? 'default' : 'outline'"
                    size="sm"
                    as-child
                >
                    <Link :href="link.url" preserve-scroll>
                        <span v-html="link.label" />
                    </Link>
                </Button>
                <Button v-else variant="outline" size="sm" disabled>
                    <span v-html="link.label" />
                </Button>
            </template>
        </nav>
    </div>

    <ConfirmDialog
        v-model:open="confirmOpen"
        :title="t('users.deleteTitle', { name: userToDelete?.name })"
        :description="t('users.deleteConfirm', { email: userToDelete?.email })"
        :processing="deleting"
        @confirm="deleteUser"
    />
</template>
