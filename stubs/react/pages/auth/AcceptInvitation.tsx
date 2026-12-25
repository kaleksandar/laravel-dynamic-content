import { Form, Head } from '@inertiajs/react';
import { t } from '@/components/dynamic-content/i18n';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';

type Props = {
    /** Null when the link is invalid, expired or already used. */
    email: string | null;
    action: string | null;
    passwordRules: string;
};

export default function AcceptInvitation({
    email,
    action,
    passwordRules,
}: Props) {
    return (
        <>
            <Head title={t('invitation.title')} />

            {!action ? (
                <div className="space-y-6 text-center text-sm">
                    <p>{t('invitation.expired')}</p>
                    <TextLink href={login()}>{t('invitation.login')}</TextLink>
                </div>
            ) : (
                <Form
                    action={action}
                    method="post"
                    resetOnError={['password', 'password_confirmation']}
                >
                    {({ errors, processing }) => (
                        <div className="grid gap-6">
                            <div className="grid gap-2">
                                <Label htmlFor="email">
                                    {t('users.email')}
                                </Label>
                                <Input
                                    id="email"
                                    type="email"
                                    autoComplete="username"
                                    value={email ?? ''}
                                    readOnly
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="password">
                                    {t('invitation.password')}
                                </Label>
                                <PasswordInput
                                    id="password"
                                    name="password"
                                    autoComplete="new-password"
                                    required
                                    autoFocus
                                    placeholder={t('invitation.password')}
                                    passwordrules={passwordRules}
                                />
                                <InputError message={errors.password} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="password_confirmation">
                                    {t('invitation.confirmPassword')}
                                </Label>
                                <PasswordInput
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    autoComplete="new-password"
                                    required
                                    placeholder={t(
                                        'invitation.confirmPassword',
                                    )}
                                    passwordrules={passwordRules}
                                />
                            </div>

                            <Button
                                type="submit"
                                className="mt-4 w-full"
                                disabled={processing}
                            >
                                {processing && <Spinner />}
                                {t('invitation.submit')}
                            </Button>
                        </div>
                    )}
                </Form>
            )}
        </>
    );
}

AcceptInvitation.layout = {
    title: t('invitation.title'),
    description: t('invitation.description'),
};
