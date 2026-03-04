import { SearchBar } from '@/components/search-bar';
import { ViewToggle } from '@/components/view-toggle';
import { TagsToolbarProps } from './types';

export function TagsToolbar({
    searchQuery,
    onSearch,
    onApplySearch,
    currentView,
    onViewChange,
    onCreateTag
}: TagsToolbarProps) {
    return (
        <div className="flex items-center gap-4">
            <SearchBar
                value={searchQuery}
                onChange={onSearch}
                onSearch={onApplySearch}
            />
            <ViewToggle
                currentView={currentView}
                onViewChange={onViewChange}
            />
            {onCreateTag}
        </div>
    );
}
