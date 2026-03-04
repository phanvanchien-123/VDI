import { useState, useEffect } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Sheet, SheetContent, SheetHeader, SheetFooter, SheetTitle } from '@/components/ui/sheet';
import { Separator } from '@/components/ui/separator';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { TagFormData } from '@/types/tag';
import { Edit, Trash2, MoreHorizontal } from 'lucide-react';
import { TagActionsSheetProps } from './types';
declare global {
    interface Window {
        // eslint-disable-next-line @typescript-eslint/no-explicit-any
        Echo: any;
    }
}
export function TagActionsSheet({ 
    tag, 
    open, 
    onOpenChange, 
    onUpdateTag, 
    onDeleteTag 
}: TagActionsSheetProps) {
    const [isEditing, setIsEditing] = useState(false);
    const [formData, setFormData] = useState<TagFormData>({
        name: '',
        description: '',
        color_hex: '',
    });


    // Update form data when tag changes
    useEffect(() => {
        if (tag) {
            setFormData({
                name: tag.name ?? '',
                description: tag.description ?? '',
                color_hex: tag.color_hex ?? '',
            });
        }
    }, [tag]);

    const handleUpdate = (e: React.FormEvent) => {
        e.preventDefault();
        if (!tag) return;
        
        onUpdateTag(tag.id, {
            name: formData.name ?? '',
            description: formData.description ?? '',
            color_hex: formData.color_hex ?? '',
        });
        setIsEditing(false);
    };

    const handleDelete = () => {
        if (!tag) return;
        
        if (confirm(`Bạn có chắc chắn muốn xóa tag "${tag.name}"?`)) {
            onDeleteTag(tag.id);
            onOpenChange(false);
        }
    };

    const handleColorChange = (e: React.ChangeEvent<HTMLInputElement>) => {
        const value = (e.target.value || '').replace('#', '');
        setFormData(prev => ({ ...prev, color_hex: value }));
    };

    const handleCancel = () => {
        if (tag) {
            setFormData({
                name: tag.name ?? '',
                description: tag.description ?? '',
                color_hex: tag.color_hex ?? '',
            });
        }
        setIsEditing(false);
    };

    if (!tag) return null;

    return (
        <Sheet open={open} onOpenChange={onOpenChange}>
            <SheetContent side="right" className="w-[400px] sm:w-[540px]" aria-describedby={undefined}>
                <SheetHeader>
                    <div className="flex items-center">
                        <SheetTitle className="flex items-center gap-2">
                            {tag.color_with_hash && (
                                <div 
                                    className="w-5 h-5 rounded-full border border-border"
                                    style={{ backgroundColor: tag.color_with_hash }}
                                />
                            )}
                            {isEditing ? 'Chỉnh sửa' : 'Chi tiết'}
                        </SheetTitle>
                        
                        {!isEditing && (
                            <DropdownMenu>
                                <DropdownMenuTrigger asChild>
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        className="h-8 w-8 p-0 hover:bg-muted"
                                    >
                                        <MoreHorizontal className="h-4 w-4" />
                                        <span className="sr-only">More actions</span>
                                    </Button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent align="end" className="w-48">
                                    <DropdownMenuItem onClick={() => setIsEditing(true)}>
                                        <Edit className="h-3 w-3 mr-2" />
                                        Chỉnh sửa
                                    </DropdownMenuItem>
                                    <DropdownMenuItem 
                                        onClick={handleDelete}
                                        className="text-destructive focus:text-destructive"
                                    >
                                        <Trash2 className="h-3 w-3 mr-2" />
                                        Xóa Tag
                                    </DropdownMenuItem>
                                </DropdownMenuContent>
                            </DropdownMenu>
                        )}
                    </div>
                </SheetHeader>
                
                {isEditing ? (
                    <form onSubmit={handleUpdate} className="flex flex-col h-full">
                        <div className="flex-1 py-6 space-y-6 p-4">
                            <div className="space-y-2">
                                <Label htmlFor="name">Tên Tag *</Label>
                                <Input
                                    id="name"
                                    value={formData.name ?? ''}
                                    onChange={(e) => setFormData(prev => ({ ...prev, name: e.target.value }))}
                                    required
                                />
                            </div>
                            
                            <div className="space-y-2">
                                <Label htmlFor="description">Mô tả</Label>
                                <Textarea
                                    id="description"
                                    value={formData.description ?? ''}
                                    onChange={(e) => setFormData(prev => ({ ...prev, description: e.target.value }))}
                                    rows={4}
                                />
                            </div>
                            
                            <div className="space-y-2">
                                <Label htmlFor="color">Màu sắc</Label>
                                <div className="flex gap-3">
                                    <Input
                                        id="color"
                                        type="color"
                                        value={(formData.color_hex ? `#${formData.color_hex}` : '#000000')}
                                        onChange={handleColorChange}
                                        className="w-20 h-12 p-2"
                                    />
                                    <Input
                                        value={formData.color_hex ?? ''}
                                        onChange={(e) => setFormData(prev => ({ ...prev, color_hex: e.target.value }))}
                                        placeholder="FFFFFF"
                                        maxLength={6}
                                        className="flex-1"
                                    />
                                </div>
                                {formData.color_hex && (
                                    <div className="flex items-center gap-2 mt-2">
                                        <div 
                                            className="w-6 h-6 rounded border border-border"
                                            style={{ backgroundColor: `#${formData.color_hex}` }}
                                        />
                                        <span className="text-sm text-muted-foreground">Preview</span>
                                    </div>
                                )}
                            </div>
                        </div>
                        
                        <SheetFooter className="flex flex-col sm:flex-row gap-2">
                            <Button type="button" variant="outline" onClick={handleCancel}>
                                Hủy
                            </Button>
                            <Button type="submit">
                                Cập nhật
                            </Button>
                        </SheetFooter>
                    </form>
                ) : (
                    <div className="flex flex-col h-full">
                        <div className="flex-1 py-6 space-y-6 p-4">
                            <div>
                                <Label className="text-sm font-medium">Tên</Label>
                                <p className="text-sm text-muted-foreground mt-2">
                                    {tag.name}
                                </p>
                            </div>
                            <div>
                                <Label className="text-sm font-medium">Mô tả</Label>
                                <p className="text-sm text-muted-foreground mt-2">
                                    {tag.description ?? 'Không có mô tả'}
                                </p>
                            </div>
                            <div>
                                <Label className="text-sm font-medium">Ngày tạo</Label>
                                <p className="text-sm text-muted-foreground mt-2">
                                    {tag.created_at ? new Date(tag.created_at).toLocaleDateString('vi-VN', {
                                        year: 'numeric',
                                        month: 'long',
                                        day: 'numeric',
                                        hour: '2-digit',
                                        minute: '2-digit'
                                    }) : ''}
                                </p>
                            </div>
                            
                            <Separator />
                            
                            <div>
                                <Label className="text-sm font-medium">Thống kê</Label>
                                <div className="mt-2 space-y-1">
                                    <div className="text-sm text-muted-foreground">
                                        📁 {tag.folder_count} folders
                                    </div>
                                    <div className="text-sm text-muted-foreground">
                                        📄 {tag.file_count} files
                                    </div>
                                    <div className="text-sm text-muted-foreground">
                                        📊 {tag.total_usage_count} total usage
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                )}
            </SheetContent>
        </Sheet>
    );
}
