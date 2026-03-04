import { FolderItem } from './folder-item';
import { EmptyState } from './empty-state';
import { ContentView } from '@/components/views';
import { FolderContentProps } from './types';
import { Folder as FolderType, File as FileType } from '@/types/folder';

export function FolderContent({
    folders,
    files,
    currentView,
    availableTags,
    currentFolderPath,
    onFolderClick,
    onFileClick,
    onTagChange,
    searchQuery,
    pagination,
    onPageChange,
    onPerPageChange
}: FolderContentProps) {
    // Combine folders and files into a single array for unified handling
    // When searching, only show files
    const allItems = searchQuery 
        ? [
            ...files.map(file => ({ ...file, itemType: 'file' as const }))
          ]
        : [
            ...folders.map(folder => ({ ...folder, itemType: 'folder' as const })),
            ...files.map(file => ({ ...file, itemType: 'file' as const }))
          ];

    const renderGridItem = (item: typeof allItems[0], index: number) => (
        <FolderItem
            key={`${item.itemType}-${item.id}`}
            folder={item.itemType === 'folder' ? item : undefined}
            file={item.itemType === 'file' ? item : undefined}
            availableTags={availableTags}
            currentFolderPath={currentFolderPath}
            onItemClick={(clickedItem) => {
                if (item.itemType === 'folder') {
                    onFolderClick(clickedItem as FolderType);
                } else {
                    onFileClick(clickedItem as FileType);
                }
            }}
            onTagChange={onTagChange}
            viewType={currentView}
        />
    );

    const renderListItem = (item: typeof allItems[0], index: number) => (
        <FolderItem
            key={`${item.itemType}-${item.id}`}
            folder={item.itemType === 'folder' ? item : undefined}
            file={item.itemType === 'file' ? item : undefined}
            availableTags={availableTags}
            currentFolderPath={currentFolderPath}
            onItemClick={(clickedItem) => {
                if (item.itemType === 'folder') {
                    onFolderClick(clickedItem as FolderType);
                } else {
                    onFileClick(clickedItem as FileType);
                }
            }}
            onTagChange={onTagChange}
            viewType={currentView}
        />
    );

    return (
        <ContentView
            items={allItems}
            currentView={currentView}
            onItemClick={() => {}} // Not used since we handle clicks in renderItem functions
            searchQuery={searchQuery}
            pagination={pagination}
            onPageChange={onPageChange}
            onPerPageChange={onPerPageChange}
            emptyState={<EmptyState hasSearchQuery={!!searchQuery} searchQuery={searchQuery} />}
            renderGridItem={renderGridItem}
            renderListItem={renderListItem}
        />
    );
}
