import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Sheet, SheetContent, SheetHeader, SheetFooter, SheetTitle, SheetTrigger } from '@/components/ui/sheet';
import { Tag } from '@/types/tag';
import { Filter } from 'lucide-react';
import { TagAutocomplete } from '@/components/ui/tag-autocomplete';

interface TagFilterProps {
    availableTags: Tag[];
    selectedTagIds: number[];
    onTagFilterChange: (tagIds: number[]) => void;
}

export function TagFilter({ availableTags, selectedTagIds, onTagFilterChange }: TagFilterProps) {
    const [open, setOpen] = useState(false);
    const [localSelectedIds, setLocalSelectedIds] = useState<number[]>(selectedTagIds);

    // Sync local state when props change
    const handleOpen = (isOpen: boolean) => {
        if (isOpen) {
            setLocalSelectedIds(selectedTagIds);
        }
        setOpen(isOpen);
    };

    const handleClearAll = () => {
        setLocalSelectedIds([]);
        onTagFilterChange([]);
        setOpen(false);
    };

    const handleApply = () => {
        onTagFilterChange(localSelectedIds);
        setOpen(false);
    };

    return (
        <Sheet open={open} onOpenChange={handleOpen}>
            <SheetTrigger asChild>
                <Button variant="outline" size="sm">
                    <Filter className="h-4 w-4 mr-2" />
                    Tags
                    {selectedTagIds.length > 0 && (
                        <span className="ml-2 bg-primary text-primary-foreground text-xs px-1.5 py-0.5 rounded-full">
                            {selectedTagIds.length}
                        </span>
                    )}
                </Button>
            </SheetTrigger>
            <SheetContent side="right" className="w-[400px] sm:w-[540px]">
                <SheetHeader>
                    <SheetTitle>Lọc theo Tags</SheetTitle>
                </SheetHeader>
                
                <div className="flex-1 py-6 overflow-y-auto p-4">
                    <div className="space-y-4">
                        <p className="text-sm text-muted-foreground">
                            Tìm kiếm và chọn tags để lọc files và folders.
                        </p>
                        
                        <TagAutocomplete
                            selectedTagIds={localSelectedIds}
                            onTagsChange={setLocalSelectedIds}
                            initialTags={availableTags}
                            placeholder="Tìm và chọn tags..."
                            searchPlaceholder="Nhập tên tag..."
                            multiple={true}
                        />
                    </div>
                </div>

                <SheetFooter className="flex flex-col sm:flex-row gap-2">
                    <Button variant="outline" onClick={handleClearAll}>
                        Xóa tất cả
                    </Button>
                    <Button onClick={handleApply}>
                        Áp dụng
                    </Button>
                </SheetFooter>
            </SheetContent>
        </Sheet>
    );
}
