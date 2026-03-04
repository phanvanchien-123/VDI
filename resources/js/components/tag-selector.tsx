import { useState, useEffect } from 'react';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogHeader, DialogTitle, DialogTrigger, DialogDescription } from '@/components/ui/dialog';
import { Tag } from '@/types/tag';
import { TagAutocomplete } from '@/components/ui/tag-autocomplete';

interface TagSelectorProps {
    availableTags: Tag[];
    selectedTagIds: number[];
    onSelectionChange: (tagIds: number[]) => void;
    trigger?: React.ReactNode;
    open?: boolean;
    onOpenChange?: (open: boolean) => void;
}

export function TagSelector({ 
    availableTags, 
    selectedTagIds, 
    onSelectionChange, 
    trigger,
    open: controlledOpen,
    onOpenChange,
}: TagSelectorProps) {
    const [uncontrolledOpen, setUncontrolledOpen] = useState(false);
    const isControlled = controlledOpen !== undefined && onOpenChange !== undefined;
    const open = isControlled ? (controlledOpen as boolean) : uncontrolledOpen;
    const setOpen = isControlled ? (onOpenChange as (v: boolean) => void) : setUncontrolledOpen;

    const safeAvailable = Array.isArray(availableTags) ? availableTags : [];
    const safeSelected = Array.isArray(selectedTagIds) ? selectedTagIds : [];

    const [localSelection, setLocalSelection] = useState<number[]>(safeSelected);

    // Reset local selection when dialog opens or selectedTagIds change
    useEffect(() => {
        if (open) {
            setLocalSelection(safeSelected);
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open, selectedTagIds.join(',')]);

    const handleSave = () => {
        onSelectionChange(localSelection);
        setOpen(false);
    };

    const handleCancel = () => {
        setLocalSelection(safeSelected);
        setOpen(false);
    };

    const handleClearAll = () => {
        setLocalSelection([]);
    };

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            {trigger && (
                <DialogTrigger asChild>
                    {trigger}
                </DialogTrigger>
            )}
            <DialogContent className="sm:max-w-[500px]">
                <DialogHeader>
                    <DialogTitle>Quản lý Tags</DialogTitle>
                    <DialogDescription>Tìm kiếm và chọn tags để gán cho mục này.</DialogDescription>
                </DialogHeader>
                
                <div className="space-y-4">
                    <TagAutocomplete
                        selectedTagIds={localSelection}
                        onTagsChange={setLocalSelection}
                        initialTags={safeAvailable}
                        placeholder="Tìm và chọn tags..."
                        searchPlaceholder="Nhập tên tag..."
                        multiple={true}
                    />

                    {/* Actions */}
                    <div className="flex justify-between pt-4 border-t">
                        <Button 
                            type="button" 
                            variant="ghost" 
                            onClick={handleClearAll}
                            className="text-destructive hover:text-destructive"
                            disabled={localSelection.length === 0}
                        >
                            Xóa tất cả tags
                        </Button>
                        <div className="flex gap-2">
                            <Button type="button" variant="outline" onClick={handleCancel}>
                                Hủy
                            </Button>
                            <Button type="button" onClick={handleSave}>
                                Lưu
                            </Button>
                        </div>
                    </div>
                </div>
            </DialogContent>
        </Dialog>
    );
}
