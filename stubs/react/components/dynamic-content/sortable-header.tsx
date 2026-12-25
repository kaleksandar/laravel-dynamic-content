import { ArrowDown, ArrowUp, ArrowUpDown } from 'lucide-react';
import type { ReactNode } from 'react';
import { Button } from '@/components/ui/button';

type Sort = { sort: string; direction: 'asc' | 'desc' };

/** A table heading that sorts by its column, and reverses the order when clicked again. */
export default function SortableHeader({
    column,
    filters,
    onSort,
    children,
}: {
    column: string;
    filters: Sort;
    onSort: (sort: Sort) => void;
    children: ReactNode;
}) {
    const sorted = filters.sort === column;
    const ascending = filters.direction === 'asc';
    const Icon = !sorted ? ArrowUpDown : ascending ? ArrowUp : ArrowDown;

    return (
        <th
            className="px-2 py-1 font-medium"
            aria-sort={
                sorted ? (ascending ? 'ascending' : 'descending') : undefined
            }
        >
            <Button
                variant="ghost"
                size="sm"
                className="font-medium"
                onClick={() =>
                    onSort({
                        sort: column,
                        direction: sorted && ascending ? 'desc' : 'asc',
                    })
                }
            >
                {children}
                <Icon className="size-3.5 text-muted-foreground" />
            </Button>
        </th>
    );
}
