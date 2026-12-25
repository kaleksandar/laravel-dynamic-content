import { Link } from '@inertiajs/react';
import { ChevronRight, Database, Images } from 'lucide-react';
import { useState } from 'react';
import { t } from './i18n';
import type { DynamicCollection } from './types';
import { useContent } from './use-content';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuAction,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarMenuSub,
    SidebarMenuSubButton,
    SidebarMenuSubItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { toUrl } from '@/lib/utils';
import { index } from '@/routes/dynamic-content/collections';
import { index as entriesIndex } from '@/routes/dynamic-content/entries';
import { index as mediaIndex } from '@/routes/dynamic-content/media';

/** The "Content" group of the sidebar: a link per collection, and the media library. */
export function NavCollections() {
    const { isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();
    const { collections, canManageCollections, canManageMedia } = useContent();

    /** Active for the entries list and every page below the collection. */
    function isActive(collection: DynamicCollection): boolean {
        const base = toUrl(entriesIndex(collection.id)).replace(
            /\/entries$/,
            '',
        );

        return isCurrentOrParentUrl(`${base}/`) || isCurrentUrl(base);
    }

    const anyActive = collections.some(isActive);
    const [open, setOpen] = useState(true);
    const [wasActive, setWasActive] = useState(anyActive);

    // Expand the group when navigating to one of its collections.
    if (anyActive !== wasActive) {
        setWasActive(anyActive);

        if (anyActive) {
            setOpen(true);
        }
    }

    if (!canManageCollections && !canManageMedia && collections.length === 0) {
        return null;
    }

    return (
        <SidebarGroup className="px-2 py-0">
            <SidebarGroupLabel>{t('nav.content')}</SidebarGroupLabel>
            <SidebarMenu>
                {(canManageCollections || collections.length > 0) && (
                    <Collapsible open={open} onOpenChange={setOpen} asChild>
                        <SidebarMenuItem>
                            {canManageCollections ? (
                                <SidebarMenuButton
                                    asChild
                                    isActive={
                                        isCurrentUrl(index()) ||
                                        (!open && anyActive)
                                    }
                                    tooltip={t('common.collections')}
                                >
                                    <Link href={index()}>
                                        <Database />
                                        <span>{t('common.collections')}</span>
                                    </Link>
                                </SidebarMenuButton>
                            ) : (
                                <SidebarMenuButton
                                    isActive={!open && anyActive}
                                    tooltip={t('common.collections')}
                                    onClick={() => setOpen(!open)}
                                >
                                    <Database />
                                    <span>{t('common.collections')}</span>
                                </SidebarMenuButton>
                            )}

                            {collections.length > 0 && (
                                <>
                                    <CollapsibleTrigger asChild>
                                        <SidebarMenuAction
                                            className="transition-transform data-[state=open]:rotate-90"
                                            aria-label={
                                                open
                                                    ? t('nav.hideCollections')
                                                    : t('nav.showCollections')
                                            }
                                        >
                                            <ChevronRight />
                                        </SidebarMenuAction>
                                    </CollapsibleTrigger>

                                    <CollapsibleContent>
                                        <SidebarMenuSub>
                                            {collections.map((collection) => (
                                                <SidebarMenuSubItem
                                                    key={collection.id}
                                                >
                                                    <SidebarMenuSubButton
                                                        asChild
                                                        isActive={isActive(
                                                            collection,
                                                        )}
                                                    >
                                                        <Link
                                                            href={entriesIndex(
                                                                collection.id,
                                                            )}
                                                        >
                                                            <span>
                                                                {
                                                                    collection.name
                                                                }
                                                            </span>
                                                        </Link>
                                                    </SidebarMenuSubButton>
                                                </SidebarMenuSubItem>
                                            ))}
                                        </SidebarMenuSub>
                                    </CollapsibleContent>
                                </>
                            )}
                        </SidebarMenuItem>
                    </Collapsible>
                )}

                {canManageMedia && (
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            asChild
                            isActive={isCurrentOrParentUrl(mediaIndex())}
                            tooltip={t('common.media')}
                        >
                            <Link href={mediaIndex()}>
                                <Images />
                                <span>{t('common.media')}</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                )}
            </SidebarMenu>
        </SidebarGroup>
    );
}
