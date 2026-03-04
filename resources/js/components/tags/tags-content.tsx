import { TagItem } from './tag-item';
import { TagsEmptyState } from './tags-empty-state';
import { ContentView } from '@/components/views';
import { TagsContentProps } from './types';

export function TagsContent({
    tags,
    currentView,
    onTagClick,
    searchQuery,
    pagination,
    onPageChange,
    onPerPageChange
}: TagsContentProps) {
    const renderGridItem = (tag: typeof tags[0], index: number) => (
        <TagItem
            key={tag.id}
            tag={tag}
            onTagClick={onTagClick}
            viewType={currentView}
        />
    );

    const renderListItem = (tag: typeof tags[0], index: number) => (
        <TagItem
            key={tag.id}
            tag={tag}
            onTagClick={onTagClick}
            viewType={currentView}
        />
    );

    return (
        <ContentView
            items={tags}
            currentView={currentView}
            onItemClick={onTagClick}
            searchQuery={searchQuery}
            pagination={pagination}
            onPageChange={onPageChange}
            onPerPageChange={onPerPageChange}
            emptyState={<TagsEmptyState hasSearchQuery={!!searchQuery} searchQuery={searchQuery} />}
            renderGridItem={renderGridItem}
            renderListItem={renderListItem}
        />
    );
}
