import { Head, Link, router, usePage } from '@inertiajs/react';
import { Pencil, Plus, Search, Trash2 } from 'lucide-react';
import { useState } from 'react';
import ConfirmDialog from '@/components/dynamic-content/confirm-dialog';
import { t } from '@/components/dynamic-content/i18n';
import PaginationLinks from '@/components/dynamic-content/pagination-links';
import SortableHeader from '@/components/dynamic-content/sortable-header';
import type {
    ManagedUser,
    Paginated,
} from '@/components/dynamic-content/types';
import { useDebouncedChange } from '@/components/dynamic-content/use-debounced-change';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { create, destroy, edit, index } from '@/routes/users';

type Filters = {
    search: string;
    sort: string;
    direction: 'asc' | 'desc';
};

const columns = [
    { key: 'name', label: t('common.name') },
    { key: 'email', label: t('users.email') },
    { key: 'created_at', label: t('users.created') },
];

export default function UsersIndex({
    users,
    filters,
}: {
    users: Paginated<ManagedUser>;
    filters: Filters;
}) {
    const currentUserId = usePage().props.auth.user.id;

    /* ---------------- Search & sort (kept in the URL) ---------------- */

    const [search, setSearch] = useState(filters.search);

    function load(changes: Partial<Filters>): void {
        const next = { ...filters, ...changes };
        const query: Record<string, string> = {};

        if (next.search) {
            query.search = next.search;
        }

        if (next.sort !== 'name' || next.direction !== 'asc') {
            query.sort = next.sort;
            query.direction = next.direction;
        }

        router.get(index().url, query, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            only: ['users', 'filters'],
        });
    }

    useDebouncedChange(search, (value) => load({ search: value.trim() }));

    /* ---------------- Delete ---------------- */

    const [toDelete, setToDelete] = useState<ManagedUser | null>(null);
    const [confirmOpen, setConfirmOpen] = useState(false);
    const [deleting, setDeleting] = useState(false);

    function deleteUser(): void {
        if (!toDelete) {
            return;
        }

        router.visit(destroy(toDelete.id), {
            preserveScroll: true,
            onStart: () => setDeleting(true),
            onFinish: () => {
                setDeleting(false);
                setConfirmOpen(false);
            },
        });
    }

    return (
        <>
            <Head title={t('common.users')} />

            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title={t('common.users')}
                        description={t(
                            filters.search ? 'users.found' : 'users.count',
                            { count: users.total },
                        )}
                    />
                    <Button asChild>
                        <Link href={create()}>
                            <Plus /> {t('users.new')}
                        </Link>
                    </Button>
                </div>

                <div className="relative w-full max-w-sm">
                    <Search className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        type="search"
                        value={search}
                        placeholder={t('users.searchPlaceholder')}
                        aria-label={t('users.search')}
                        className="pl-8"
                        onChange={(event) => setSearch(event.target.value)}
                    />
                </div>

                {users.data.length === 0 ? (
                    <div className="rounded-xl border border-dashed p-8 text-center text-sm text-muted-foreground">
                        {filters.search
                            ? t('users.noResults')
                            : t('users.empty')}
                    </div>
                ) : (
                    <div className="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-left">
                                <tr>
                                    {columns.map((column) => (
                                        <SortableHeader
                                            key={column.key}
                                            column={column.key}
                                            filters={filters}
                                            onSort={load}
                                        >
                                            {column.label}
                                        </SortableHeader>
                                    ))}
                                    <th className="px-4 py-2"></th>
                                </tr>
                            </thead>
                            <tbody>
                                {users.data.map((user) => (
                                    <tr key={user.id} className="border-t">
                                        <td className="px-4 py-3">
                                            <div className="flex items-center gap-2">
                                                <span className="max-w-64 truncate">
                                                    {user.name}
                                                </span>
                                                {user.is_admin && (
                                                    <Badge variant="secondary">
                                                        {t('users.admin')}
                                                    </Badge>
                                                )}
                                                {user.id === currentUserId && (
                                                    <Badge variant="outline">
                                                        {t('users.you')}
                                                    </Badge>
                                                )}
                                            </div>
                                        </td>
                                        <td className="px-4 py-3">
                                            <div className="flex items-center gap-2">
                                                <span className="max-w-64 truncate">
                                                    {user.email}
                                                </span>
                                                {!user.email_verified_at && (
                                                    <Badge
                                                        variant="outline"
                                                        className="text-muted-foreground"
                                                    >
                                                        {t('users.unverified')}
                                                    </Badge>
                                                )}
                                            </div>
                                        </td>
                                        <td className="px-4 py-3 whitespace-nowrap text-muted-foreground">
                                            {user.created_at
                                                ? new Date(
                                                      user.created_at,
                                                  ).toLocaleString()
                                                : '—'}
                                        </td>
                                        <td className="px-4 py-3">
                                            <div className="flex justify-end gap-1">
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    className="size-8"
                                                    asChild
                                                >
                                                    <Link
                                                        href={edit(user.id)}
                                                        aria-label={t(
                                                            'common.editNamed',
                                                            { name: user.name },
                                                        )}
                                                    >
                                                        <Pencil />
                                                    </Link>
                                                </Button>
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    className="size-8"
                                                    aria-label={t(
                                                        'common.deleteNamed',
                                                        { name: user.name },
                                                    )}
                                                    disabled={
                                                        user.id ===
                                                        currentUserId
                                                    }
                                                    onClick={() => {
                                                        setToDelete(user);
                                                        setConfirmOpen(true);
                                                    }}
                                                >
                                                    <Trash2 />
                                                </Button>
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                {users.last_page > 1 && <PaginationLinks links={users.links} />}
            </div>

            <ConfirmDialog
                open={confirmOpen}
                onOpenChange={setConfirmOpen}
                title={t('users.deleteTitle', { name: toDelete?.name })}
                description={t('users.deleteConfirm', {
                    email: toDelete?.email,
                })}
                processing={deleting}
                onConfirm={deleteUser}
            />
        </>
    );
}

UsersIndex.layout = {
    breadcrumbs: [{ title: t('common.users'), href: index() }],
};
