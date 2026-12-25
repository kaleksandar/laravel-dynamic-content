export type FieldOption = {
    label: string;
    value: string;
};

export type FieldSettingValue = string | number | boolean | string[] | null;

export type FieldSettingMeta = {
    key: string;
    label: string;
    type: 'select' | 'multiselect' | 'text' | 'number' | 'boolean';
    options: FieldOption[];
    default: FieldSettingValue;
    required: boolean;
    help: string | null;
};

export type FieldTypeMeta = {
    key: string;
    label: string;
    settings: FieldSettingMeta[];
    supports_options: boolean;
    supports_multiple: boolean;
    always_multiple: boolean;
};

export type ValidationRuleMeta = {
    name: string;
    parameters: 'none' | 'optional' | 'required';
    placeholder: string | null;
    description: string;
};

export type DynamicCollection = {
    id: number;
    name: string;
    handle: string;
};

export type CollectionField = {
    id: number;
    collection_id: number;
    name: string;
    handle: string;
    instructions: string | null;
    type: string;
    settings: Record<string, FieldSettingValue> | null;
    multiple: boolean;
    options: FieldOption[] | null;
    default: string | null;
    validation: string[] | null;
};

export type EntryValue = string | number | boolean | null | string[];

export type Entry = {
    id: number;
    created_at: string | null;
    updated_at: string | null;
    [handle: string]: unknown;
};

export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: { url: string | null; label: string; active: boolean }[];
};

export type EntryFilters = {
    search: string;
    field: string | null;
    sort: string;
    direction: 'asc' | 'desc';
};

export type MediaItem = {
    id: number;
    alt: string | null;
    directory: string;
    public: boolean;
    path: string;
    name: string;
    extension: string;
    url: string;
    is_image: boolean;
    can_crop: boolean;
    created_at: string | null;
    updated_at: string | null;
};

/** A linked collection or user ("id") or entry ("collection_id:entry_id"). */
export type LinkItem = {
    /** Key of the field type: collections, entries or users. */
    type: string;
    value: string;
    label: string;
    /** Name of the entry's collection; null for collections. */
    collection: string | null;
};

export type MediaFolder = {
    name: string;
    path: string;
    count: number;
};

export type MediaListing = {
    media: Paginated<MediaItem> & {
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    folders: MediaFolder[];
    filters: { directory: string; search: string };
    maxSize: number;
};

/** A user as listed in the Users section. */
export type ManagedUser = {
    id: number;
    name: string;
    email: string;
    is_admin: boolean;
    email_verified_at: string | null;
    created_at: string | null;
};
