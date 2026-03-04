import { SearchBar } from '@/components/search-bar';
import { TagFilter } from './tag-filter';
import { ViewToggle } from '@/components/view-toggle';
import { FolderToolbarProps } from './types';

export function FolderToolbar({
    searchQuery,
    onSearch,
    onApplySearch,
    availableTags,
    selectedTagIds,
    onTagFilterChange,
    currentView,
    onViewChange,
    onMetadataFilter
}: FolderToolbarProps) {
    return (
        <div className="flex items-center gap-2 sm:gap-4">
            <SearchBar
                value={searchQuery}
                onChange={onSearch}
                onSearch={onApplySearch}
            />
            <TagFilter
                availableTags={availableTags}
                selectedTagIds={selectedTagIds}
                onTagFilterChange={onTagFilterChange}
            />
            {onMetadataFilter}
            <ViewToggle
                currentView={currentView}
                onViewChange={onViewChange}
            />
        </div>
    );
}
