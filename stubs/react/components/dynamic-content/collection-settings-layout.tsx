import { Link } from '@inertiajs/react';
import { List, Settings2, TextCursorInput } from 'lucide-react';
import type { ReactNode } from 'react';
import { t } from './i18n';
import type { DynamicCollection } from './types';
import { useContent } from './use-content';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn, toUrl } from '@/lib/utils';
import { edit } from '@/routes/dynamic-content/collections';
import { index as entriesIndex } from '@/routes/dynamic-content/entries';
import { index as fieldsIndex } from '@/routes/dynamic-content/fields';
import type { NavItem } from '@/types';

export default function CollectionSettingsLayout({
    collection,
    children,
}: {
    collection: DynamicCollection;
    children: ReactNode;
}) {
    const { isCurrentUrl } = useCurrentUrl();
    const { canManageEntries } = useContent();

    const navItems: NavItem[] = [
        {
            title: t('common.fields'),
            href: fieldsIndex(collection.id),
            icon: TextCursorInput,
        },
        {
            title: t('collections.general'),
            href: edit(collection.id),
            icon: Settings2,
        },
    ];

    return (
        <div className="px-4 py-6">
            <div className="flex flex-wrap items-start justify-between gap-4">
                <Heading
                    title={t('collections.settingsOf', {
                        name: collection.name,
                    })}
                    description={t('collections.handleOf', {
                        handle: collection.handle,
                    })}
                />
                {canManageEntries && (
                    <Button variant="outline" asChild>
                        <Link href={entriesIndex(collection.id)}>
                            <List /> {t('common.entries')}
                        </Link>
                    </Button>
                )}
            </div>

            <div className="flex flex-col lg:flex-row lg:space-x-12">
                <aside className="w-full max-w-xl lg:w-48">
                    <nav
                        className="flex flex-col space-y-1 space-x-0"
                        aria-label={t('collections.settingsNav')}
                    >
                        {navItems.map((item) => (
                            <Button
                                key={toUrl(item.href)}
                                variant="ghost"
                                className={cn('w-full justify-start', {
                                    'bg-muted': isCurrentUrl(item.href),
                                })}
                                asChild
                            >
                                <Link href={item.href}>
                                    {item.icon && (
                                        <item.icon className="h-4 w-4" />
                                    )}
                                    {item.title}
                                </Link>
                            </Button>
                        ))}
                    </nav>
                </aside>

                <Separator className="my-6 lg:hidden" />

                <div className="min-w-0 flex-1">{children}</div>
            </div>
        </div>
    );
}
