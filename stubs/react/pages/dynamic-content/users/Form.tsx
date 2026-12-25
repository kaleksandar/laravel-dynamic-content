import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { Send } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { t } from '@/components/dynamic-content/i18n';
import type { ManagedUser } from '@/components/dynamic-content/types';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { create, edit, index, invite, store, update } from '@/routes/users';

type Props = { user: ManagedUser | null };

function UserFields({ user }: Props) {
    const isSelf = usePage().props.auth.user.id === user?.id;
    const form = useForm({
        name: user?.name ?? '',
        email: user?.email ?? '',
        is_admin: user?.is_admin ?? false,
    });

    function submit(event: FormEvent): void {
        event.preventDefault();
        form.submit(user ? update(user.id) : store(), { preserveScroll: true });
    }

    return (
        <form className="max-w-2xl space-y-6" onSubmit={submit}>
            <div className="grid gap-2">
                <Label htmlFor="name">{t('common.name')}</Label>
                <Input
                    id="name"
                    value={form.data.name}
                    required
                    autoComplete="off"
                    aria-invalid={!!form.errors.name}
                    onChange={(event) =>
                        form.setData('name', event.target.value)
                    }
                />
                <InputError message={form.errors.name} />
            </div>

            <div className="grid gap-2">
                <Label htmlFor="email">{t('users.emailAddress')}</Label>
                <Input
                    id="email"
                    value={form.data.email}
                    type="email"
                    required
                    autoComplete="off"
                    aria-invalid={!!form.errors.email}
                    onChange={(event) =>
                        form.setData('email', event.target.value)
                    }
                />
                <InputError message={form.errors.email} />
            </div>

            {user && (
                <div className="grid gap-2">
                    <p className="text-sm leading-none font-medium">
                        {t('users.emailVerified')}
                    </p>
                    <p className="text-sm text-muted-foreground">
                        {user.email_verified_at
                            ? t('users.verifiedOn', {
                                  date: new Date(
                                      user.email_verified_at,
                                  ).toLocaleString(),
                              })
                            : t('common.no')}
                    </p>
                </div>
            )}

            <div className="flex items-start gap-3">
                <Checkbox
                    id="is_admin"
                    checked={form.data.is_admin}
                    disabled={isSelf}
                    onCheckedChange={(checked) =>
                        form.setData('is_admin', checked === true)
                    }
                />
                <div className="grid gap-1">
                    <Label htmlFor="is_admin">{t('users.admin')}</Label>
                    <p className="text-sm text-muted-foreground">
                        {isSelf ? t('users.adminSelf') : t('users.adminHelp')}
                    </p>
                </div>
            </div>

            <div className="flex items-center gap-2">
                <Button type="submit" disabled={form.processing}>
                    {user ? t('users.save') : t('users.create')}
                </Button>
                <Button variant="ghost" asChild>
                    <Link href={index()}>{t('common.cancel')}</Link>
                </Button>
            </div>
        </form>
    );
}

export default function UserForm({ user }: Props) {
    const title = user ? t('users.edit') : t('users.new');
    const [inviting, setInviting] = useState(false);

    function sendInvitation(userId: number): void {
        router.visit(invite(userId), {
            preserveScroll: true,
            preserveState: true,
            onStart: () => setInviting(true),
            onFinish: () => setInviting(false),
        });
    }

    return (
        <>
            <Head title={title} />

            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title={title}
                        description={
                            user ? user.email : t('users.newDescription')
                        }
                    />
                    {user && !user.email_verified_at && (
                        <Button
                            variant="outline"
                            disabled={inviting}
                            title={t('users.inviteHelp', { email: user.email })}
                            onClick={() => sendInvitation(user.id)}
                        >
                            <Send /> {t('users.invite')}
                        </Button>
                    )}
                </div>

                {/* After "create", the same page component is used to edit. */}
                <UserFields key={user?.id ?? 'new'} user={user} />
            </div>
        </>
    );
}

UserForm.layout = ({ user }: Props) => ({
    breadcrumbs: [
        { title: t('common.users'), href: index() },
        {
            title: user?.name ?? t('users.new'),
            href: user ? edit(user.id) : create(),
        },
    ],
});
