import { Folder as FolderType, File as FileType } from '@/types/folder';
import { Tag } from '@/types/tag';
import { ViewType } from '@/components/view-toggle';
import { PaginationData } from '@/components/views';

export interface CurrentFolder {
    id: number;
    name: string;
    path: string;
    is_root: boolean;
    parent_id?: number;
}

export interface MetaFilter {
    index: string;
    enabled: boolean;
    operator: 'contains' | 'is' | 'startsWith' | 'endsWith' | 'isEmpty' | 'notEmpty';
    value: string;
}

export interface FolderPageData {
    current_folder: CurrentFolder;
    folders: FolderType[];
    files: FileType[];
    available_tags: Tag[];
    total_folders: number;
    total_files: number;
    search?: string;
    view_type: ViewType;
    tag_filter?: string;
    pagination?: PaginationData;
}

export interface FolderHeaderProps {
    currentFolder: CurrentFolder;
    onBackClick: () => void;
}

export interface FolderToolbarProps {
    searchQuery: string;
    onSearch: (query: string) => void;
    onApplySearch: () => void;
    availableTags: Tag[];
    selectedTagIds: number[];
    onTagFilterChange: (tagIds: number[]) => void;
    currentView: ViewType;
    onViewChange: (view: ViewType) => void;
    onMetadataFilter?: React.ReactNode;
}

export interface MetadataFilterProps {
    metaZohoId: string;
    setMetaZohoId: (value: string) => void;
    metaZohoFilename: string;
    setMetaZohoFilename: (value: string) => void;
    metaZohoRecordNumber: string;
    setMetaZohoRecordNumber: (value: string) => void;
    metaZohoAddedBy: string;
    setMetaZohoAddedBy: (value: string) => void;
    metaZohoAddedById: string;
    setMetaZohoAddedById: (value: string) => void;
    metaZohoModifiedBy: string;
    setMetaZohoModifiedBy: (value: string) => void;
    metaZohoModifiedById: string;
    setMetaZohoModifiedById: (value: string) => void;
    metaDownloadLink: string;
    setMetaDownloadLink: (value: string) => void;
    metaAuthorZohoId: string;
    setMetaAuthorZohoId: (value: string) => void;
    metaAuthorZohoName: string;
    setMetaAuthorZohoName: (value: string) => void;
    metaJson: string;
    setMetaJson: (value: string) => void;
    metaFilters: MetaFilter[];
    setMetaFilters: (filters: MetaFilter[]) => void;
    onApply: () => void;
    onClear: () => void;
}

export interface FolderContentProps {
    folders: FolderType[];
    files: FileType[];
    currentView: ViewType;
    availableTags: Tag[];
    currentFolderId?: number;
    currentFolderPath?: string;
    onFolderClick: (folder: FolderType) => void;
    onFileClick: (file: FileType) => void;
    onTagChange: (itemId: number, itemType: 'folder' | 'file', tagIds: number[]) => void;
    searchQuery: string;
    pagination?: PaginationData;
    onPageChange?: (page: number) => void;
    onPerPageChange?: (perPage: number) => void;
}

export interface FolderItemProps {
    folder?: FolderType;
    file?: FileType;
    availableTags: Tag[];
    onItemClick: (item: FolderType | FileType) => void;
    onTagChange: (itemId: number, itemType: 'folder' | 'file', tagIds: number[]) => void;
    viewType: ViewType;
    currentFolderId?: number;
    currentFolderPath?: string;
}

export interface EmptyStateProps {
    hasSearchQuery: boolean;
    searchQuery?: string;
}
