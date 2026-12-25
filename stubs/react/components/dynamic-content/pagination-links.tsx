import { Link } from '@inertiajs/react';
import { t } from './i18n';
import type { Paginated } from './types';
import { Button } from '@/components/ui/button';

/** Page links below a table. The labels are HTML made by Laravel ("&laquo; Previous"). */
export default function PaginationLinks({
    links,
}: {
    links: Paginated<unknown>['links'];
}) {
    return (
        <nav
            className="flex flex-wrap items-center gap-1"
            aria-label={t('common.pagination')}
        >
            {links.map((link, index) => {
                const label = (
                    <span dangerouslySetInnerHTML={{ __html: link.label }} />
                );

                return link.url ? (
                    <Button
                        key={index}
                        variant={link.active ? 'default' : 'outline'}
                        size="sm"
                        asChild
                    >
                        <Link href={link.url} preserveScroll>
                            {label}
                        </Link>
                    </Button>
                ) : (
                    <Button key={index} variant="outline" size="sm" disabled>
                        {label}
                    </Button>
                );
            })}
        </nav>
    );
}
