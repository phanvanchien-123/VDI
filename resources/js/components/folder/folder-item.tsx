import { FolderCard } from '@/components/folder-card';
import { FileCard } from '@/components/file-card';
import { MoreActionsMenu } from '@/components/more-actions-folder';
import { FolderItemProps } from './types';
import { Tooltip, TooltipTrigger, TooltipContent } from '@/components/ui/tooltip';
import { router } from '@inertiajs/react';

export function FolderItem({
    folder,
    file,
    availableTags,
    onItemClick,
    onTagChange,
    viewType,
    currentFolderPath
}: FolderItemProps) {
    const item = folder || file;
    if (!item) return null;

    const itemType = folder ? 'folder' : 'file';
    const selectedTagIds = (item as any).tags?.map((t: any) => t.id) || [];

    if (viewType === 'grid') {
        return (
            <div className="relative group">
                {folder && (
                    <FolderCard
                        name={folder.name}
                        fileCount={folder.fileCount}
                        onClick={() => onItemClick(folder)}
                    />
                )}
                {file && (
                    <Tooltip>
                        <TooltipTrigger asChild>
                            <div>
                                <FileCard
                                    name={file.name}
                                    size={file.size}
                                    isActive={file.is_active}
                                    onClick={() => onItemClick(file)}
                                />
                            </div>
                        </TooltipTrigger>
                        <TooltipContent className="w-full max-w-full px-3 py-2">
                            <div className="flex items-start gap-2 w-full">
                                {/* Icon thư mục */}
                                <svg
                                    className="h-7 w-7 mt-0.5 text-amber-400 flex-shrink-0"
                                    fill="currentColor"
                                    viewBox="0 0 20 20"
                                >
                                    <path d="M2 6a2 2 0 012-2h5l2 2h5a2 2 0 012 2v6a2 2 0 01-2 2H4a2 2 0 01-2-2V6z" />
                                </svg>

                                {/* Nội dung tooltip */}
                                <div className="flex flex-col w-full min-w-0">
                                    <span className="text-xs uppercase tracking-wide opacity-80 mb-0.5">
                                        Nằm trong
                                    </span>

                                    {file?.path_segments?.length ? (
                                        <div className="flex items-center gap-1 flex-nowrap w-full overflow-hidden">
                                            {file.path_segments.map((seg, idx, arr) => (
                                                <span
                                                    key={`${seg.name}-${idx}`}
                                                    className="inline-flex items-center gap-1 flex-shrink-0"
                                                >
                                                    <button
                                                        type="button"
                                                        className="px-2.5 py-0.5 rounded-full bg-muted/70 text-foreground/90 text-xs 
                           hover:bg-accent hover:text-foreground transition-colors border 
                           border-border/60 whitespace-nowrap flex-shrink-0 truncate max-w-[140px]"
                                                        title={seg.name}
                                                        onClick={(e) => {
                                                            e.stopPropagation();
                                                            const targetId = seg.id ?? file?.folder_id;
                                                            if (targetId) {
                                                                router.get(`/folder/${targetId}`, {}, {
                                                                    preserveState: false,
                                                                    preserveScroll: true
                                                                });
                                                            }
                                                        }}
                                                    >
                                                        {seg.name}
                                                    </button>

                                                    {idx < arr.length - 1 && (
                                                        <span className="text-muted-foreground select-none">&gt;</span>
                                                    )}
                                                </span>
                                            ))}
                                        </div>
                                    ) : (
                                        <span className="opacity-70 text-sm">—</span>
                                    )}
                                </div>
                            </div>
                        </TooltipContent>

                    </Tooltip>
                )}
                <div className="absolute top-2 right-2 opacity-0 group-hover:opacity-100 transition-opacity">
                    <MoreActionsMenu
                        item={{ id: item.id, name: item.name, type: itemType, storage_uri: file?.storage_uri }}
                        availableTags={availableTags}
                        selectedTagIds={selectedTagIds}
                        onTagChange={onTagChange}
                    />
                </div>
            </div>
        );
    }

    // List view
    return (
        <Tooltip>
            <TooltipTrigger asChild>
                <div className="flex items-center gap-4 p-4 border border-border rounded-lg hover:bg-accent/50 cursor-pointer bg-card text-card-foreground group">
                    <div className="flex-shrink-0">
                        <div className={`h-8 w-8 rounded flex items-center justify-center ${folder
                            ? 'bg-blue-100 dark:bg-blue-900/30'
                            : 'bg-gray-100 dark:bg-gray-800'
                            }`}>
                            {folder && (
                                <svg className="h-5 w-5 text-blue-600 dark:text-blue-400" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M2 6a2 2 0 012-2h5l2 2h5a2 2 0 012 2v6a2 2 0 01-2 2H4a2 2 0 01-2-2V6z" />
                                </svg>
                            )}
                            {file && (
                                <svg className="h-5 w-5 text-gray-600 dark:text-gray-400" fill="currentColor" viewBox="0 0 20 20">
                                    <path fillRule="evenodd" d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4zm2 6a1 1 0 011-1h6a1 1 0 110 2H7a1 1 0 01-1-1zm1 3a1 1 0 100 2h6a1 1 0 100-2H7z" clipRule="evenodd" />
                                </svg>
                            )}
                        </div>
                    </div>
                    <div className="flex-1" onClick={() => onItemClick(item)}>
                        <h3 className="font-medium text-foreground">{item.name}</h3>
                        <p className="text-sm text-muted-foreground">
                            {folder ? `${folder.fileCount} tệp` : file?.size}
                        </p>
                    </div>
                    <div className="opacity-0 group-hover:opacity-100 transition-opacity">
                        <MoreActionsMenu
                            item={{ id: item.id, name: item.name, type: itemType, storage_uri: file?.storage_uri }}
                            availableTags={availableTags}
                            selectedTagIds={selectedTagIds}
                            onTagChange={onTagChange}
                        />
                    </div>
                </div>
            </TooltipTrigger>
            {file && (
                <TooltipContent className="w-full max-w-full px-3 py-2">
                    <div className="flex items-start gap-2 w-full">
                        {/* Icon thư mục */}
                        <svg
                            className="h-7 w-7 mt-0.5 text-amber-400 flex-shrink-0"
                            fill="currentColor"
                            viewBox="0 0 20 20"
                        >
                            <path d="M2 6a2 2 0 012-2h5l2 2h5a2 2 0 012 2v6a2 2 0 01-2 2H4a2 2 0 01-2-2V6z" />
                        </svg>

                        {/* Nội dung tooltip */}
                        <div className="flex flex-col w-full min-w-0">
                            <span className="text-xs uppercase tracking-wide opacity-80 mb-0.5">
                                Nằm trong
                            </span>

                            {file?.path_segments?.length ? (
                                <div className="flex items-center gap-1 flex-nowrap w-full overflow-hidden">
                                    {file.path_segments.map((seg, idx, arr) => (
                                        <span
                                            key={`${seg.name}-${idx}`}
                                            className="inline-flex items-center gap-1 flex-shrink-0"
                                        >
                                            <button
                                                type="button"
                                                className="px-2.5 py-0.5 rounded-full bg-muted/70 text-foreground/90 text-xs 
                                         hover:bg-accent hover:text-foreground transition-colors border 
                                         border-border/60 whitespace-nowrap flex-shrink-0 truncate max-w-[140px]"
                                                title={seg.name}
                                                onClick={(e) => {
                                                    e.stopPropagation();
                                                    const targetId = seg.id ?? file?.folder_id;
                                                    if (targetId) {
                                                        router.get(`/folder/${targetId}`, {}, {
                                                            preserveState: false,
                                                            preserveScroll: true
                                                        });
                                                    }
                                                }}
                                            >
                                                {seg.name}
                                            </button>

                                            {idx < arr.length - 1 && (
                                                <span className="text-muted-foreground select-none">&gt;</span>
                                            )}
                                        </span>
                                    ))}
                                </div>
                            ) : (
                                <span className="opacity-70 text-sm">—</span>
                            )}
                        </div>
                    </div>
                </TooltipContent>

            )}
        </Tooltip>
    );
}
