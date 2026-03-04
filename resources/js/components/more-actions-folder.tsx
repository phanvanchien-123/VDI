import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { TagSelector } from '@/components/tag-selector';
import { FileHistoryModal } from '@/components/file-history-modal';
import { Tag } from '@/types/tag';
import { MoreHorizontal, Tag as TagIcon, Edit, Trash2, History, Download } from 'lucide-react';

interface MoreActionsMenuProps {
    item: {
        id: number;
        name: string;
        type: 'folder' | 'file';
        storage_uri?: string;
    };
    availableTags: Tag[];
    selectedTagIds: number[];
    onTagChange: (itemId: number, itemType: 'folder' | 'file', tagIds: number[]) => void;
    onEdit?: (item: any) => void;
    onDelete?: (item: any) => void;
}

export function MoreActionsMenu({
    item,
    availableTags,
    selectedTagIds,
    onTagChange,
    onEdit,
    onDelete
}: MoreActionsMenuProps) {
    const [tagSelectorOpen, setTagSelectorOpen] = useState(false);
    const [historyModalOpen, setHistoryModalOpen] = useState(false);

    const safeAvailable = Array.isArray(availableTags) ? availableTags : [];
    const safeSelected = Array.isArray(selectedTagIds) ? selectedTagIds : [];

    const handleTagChange = (tagIds: number[]) => {
        onTagChange(item.id, item.type, tagIds);
        setTagSelectorOpen(false);
    };

    const getSelectedTags = () => {
        return safeAvailable.filter(tag => safeSelected.includes(tag.id));
    };

    const handleDownload = async () => {
        try {
            // Use web route (uses Laravel session, not API token)
            window.location.href = `/files/${item.id}/download`;
        } catch (error) {
            console.error('Failed to download file:', error);
        }
    };

    return (
        <div className="flex items-center gap-2">
            {/* Display selected tags */}
            {getSelectedTags().length > 0 && (
                <div className="flex flex-wrap gap-1">
                    {getSelectedTags().slice(0, 2).map(tag => (
                        <Badge 
                            key={tag.id} 
                            variant="secondary" 
                            className="text-xs px-1.5 py-0.5"
                        >
                            {tag.color_with_hash && (
                                <div 
                                    className="w-1.5 h-1.5 rounded-full mr-1"
                                    style={{ backgroundColor: tag.color_with_hash }}
                                />
                            )}
                            {tag.name}
                        </Badge>
                    ))}
                    {getSelectedTags().length > 2 && (
                        <Badge variant="secondary" className="text-xs px-1.5 py-0.5">
                            +{getSelectedTags().length - 2}
                        </Badge>
                    )}
                </div>
            )}

            {/* More actions dropdown */}
            <DropdownMenu>
                <DropdownMenuTrigger asChild>
                    <Button variant="ghost" size="sm" className="h-8 w-8 p-0">
                        <MoreHorizontal className="h-4 w-4" />
                        <span className="sr-only">More actions</span>
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end">
                    {item.type === 'file' && (
                        <DropdownMenuItem onClick={handleDownload}>
                            <Download className="h-4 w-4 mr-2" />
                            Tải xuống
                        </DropdownMenuItem>
                    )}
                    <DropdownMenuItem onClick={() => setTagSelectorOpen(true)}>
                        <TagIcon className="h-4 w-4 mr-2" />
                        Quản lý Tags
                    </DropdownMenuItem>
                    {item.type === 'file' && (
                        <DropdownMenuItem onClick={() => setHistoryModalOpen(true)}>
                            <History className="h-4 w-4 mr-2" />
                            Lịch sử File
                        </DropdownMenuItem>
                    )}
                    {onEdit && (
                        <DropdownMenuItem onClick={() => onEdit(item)}>
                            <Edit className="h-4 w-4 mr-2" />
                            Chỉnh sửa
                        </DropdownMenuItem>
                    )}
                    {onDelete && (
                        <DropdownMenuItem 
                            onClick={() => onDelete(item)}
                            className="text-destructive focus:text-destructive"
                        >
                            <Trash2 className="h-4 w-4 mr-2" />
                            Xóa
                        </DropdownMenuItem>
                    )}
                </DropdownMenuContent>
            </DropdownMenu>

            {/* Tag Selector Dialog */}
            <TagSelector
                availableTags={safeAvailable}
                selectedTagIds={safeSelected}
                onSelectionChange={handleTagChange}
                open={tagSelectorOpen}
                onOpenChange={setTagSelectorOpen}
            />

            {/* File History Modal */}
            {item.type === 'file' && (
                <FileHistoryModal
                    fileId={item.id}
                    fileName={item.name}
                    open={historyModalOpen}
                    onOpenChange={setHistoryModalOpen}
                />
            )}
        </div>
    );
}
