import { ViewType } from '@/components/view-toggle';

// Generic item interface that all view items should implement
export interface ViewItem {
    id: number;
    name: string;
    [key: string]: any; // Allow additional properties
}

// Pagination interface
export interface PaginationData {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number;
    to: number;
    prev_page_url?: string | null;
    next_page_url?: string | null;
}

// Generic content view props
export interface ContentViewProps<T extends ViewItem> {
    items: T[];
    currentView: ViewType;
    onItemClick: (item: T) => void;
    searchQuery?: string;
    pagination?: PaginationData;
    onPageChange?: (page: number) => void;
    onPerPageChange?: (perPage: number) => void;
    emptyState?: React.ReactNode;
    renderGridItem: (item: T, index: number) => React.ReactNode;
    renderListItem: (item: T, index: number) => React.ReactNode;
    gridClassName?: string;
    listClassName?: string;
}

// Grid view props
export interface GridViewProps<T extends ViewItem> {
    items: T[];
    renderItem: (item: T, index: number) => React.ReactNode;
    className?: string;
    itemsPerRow?: {
        sm?: number;
        md?: number;
        lg?: number;
        xl?: number;
    };
}

// List view props
export interface ListViewProps<T extends ViewItem> {
    items: T[];
    renderItem: (item: T, index: number) => React.ReactNode;
    className?: string;
}

// Pagination props
export interface PaginationProps {
    pagination: PaginationData;
    onPageChange: (page: number) => void;
    onPerPageChange?: (perPage: number) => void;
    showInfo?: boolean;
    className?: string;
}

// Empty state props
export interface EmptyStateProps {
    hasSearchQuery: boolean;
    searchQuery?: string;
    title?: string;
    description?: string;
    icon?: React.ReactNode;
    action?: React.ReactNode;
}
