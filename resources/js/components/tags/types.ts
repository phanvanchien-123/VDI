import { Tag, TagFormData } from '@/types/tag';
import { ViewType } from '@/components/view-toggle';
import { PaginationData } from '@/components/views';

export interface TagsPageData {
    tags: Tag[];
    total_tags: number;
    search?: string;
    view_type: ViewType;
    pagination?: PaginationData;
}

export interface TagsHeaderProps {
    title?: string;
    totalCount: number;
}

export interface TagsToolbarProps {
    searchQuery: string;
    onSearch: (query: string) => void;
    onApplySearch: () => void;
    currentView: ViewType;
    onViewChange: (view: ViewType) => void;
    onCreateTag?: React.ReactNode;
}

export interface TagsContentProps {
    tags: Tag[];
    currentView: ViewType;
    onTagClick: (tag: Tag) => void;
    searchQuery: string;
    pagination?: PaginationData;
    onPageChange?: (page: number) => void;
    onPerPageChange?: (perPage: number) => void;
}

export interface TagItemProps {
    tag: Tag;
    onTagClick: (tag: Tag) => void;
    viewType: ViewType;
}

export interface TagsEmptyStateProps {
    hasSearchQuery: boolean;
    searchQuery?: string;
}

export interface TagCreateSheetProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    onCreateTag: (data: TagFormData) => void;
}

export interface TagActionsSheetProps {
    tag: Tag | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    onUpdateTag: (id: number, data: TagFormData) => void;
    onDeleteTag: (id: number) => void;
}
