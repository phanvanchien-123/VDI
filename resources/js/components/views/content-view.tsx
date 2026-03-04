import { GridView } from './grid-view';
import { ListView } from './list-view';
import { Pagination } from './pagination';
import { EmptyState } from './empty-state';
import { ContentViewProps, ViewItem } from './types';

export function ContentView<T extends ViewItem>({
    items,
    currentView,
    onItemClick,
    searchQuery,
    pagination,
    onPageChange,
    onPerPageChange,
    emptyState,
    renderGridItem,
    renderListItem,
    gridClassName,
    listClassName
}: ContentViewProps<T>) {
    // Show empty state if no items
    if (!items.length) {
        if (emptyState) {
            return <>{emptyState}</>;
        }
        return (
            <EmptyState 
                hasSearchQuery={!!searchQuery} 
                searchQuery={searchQuery}
            />
        );
    }

    return (
        <div className="flex flex-col h-full">
            {/* Scrollable Content */}
            <div className="flex-1 overflow-y-auto pb-4">
                {currentView === 'grid' ? (
                    <GridView
                        items={items}
                        renderItem={renderGridItem}
                        className={gridClassName}
                    />
                ) : (
                    <ListView
                        items={items}
                        renderItem={renderListItem}
                        className={listClassName}
                    />
                )}
            </div>
            
            {/* Fixed Pagination at Bottom */}
            {pagination && onPageChange && (
                <div className="flex-shrink-0 border-t bg-background pt-4">
                    <Pagination
                        pagination={pagination}
                        onPageChange={onPageChange}
                        onPerPageChange={onPerPageChange}
                    />
                </div>
            )}
        </div>
    );
}
