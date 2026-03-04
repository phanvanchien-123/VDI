import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Dialog, DialogContent, DialogHeader, DialogTitle, DialogDescription } from '@/components/ui/dialog';
import { Tag, TagFormData } from '@/types/tag';
import { Edit, Trash2 } from 'lucide-react';

interface TagActionsDialogProps {
    tag: Tag;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    onUpdateTag: (id: number, data: TagFormData) => void;
    onDeleteTag: (id: number) => void;
}

export function TagActionsDialog({ 
    tag, 
    open, 
    onOpenChange, 
    onUpdateTag, 
    onDeleteTag 
}: TagActionsDialogProps) {
    const [isEditing, setIsEditing] = useState(false);
    const [formData, setFormData] = useState<TagFormData>({
        name: tag.name ?? '',
        description: tag.description ?? '',
        color_hex: tag.color_hex ?? '',
    });

    const handleUpdate = (e: React.FormEvent) => {
        e.preventDefault();
        onUpdateTag(tag.id, {
            name: formData.name ?? '',
            description: formData.description ?? '',
            color_hex: formData.color_hex ?? '',
        });
        setIsEditing(false);
    };

    const handleDelete = () => {
        if (confirm(`Bạn có chắc chắn muốn xóa tag "${tag.name}"?`)) {
            onDeleteTag(tag.id);
            onOpenChange(false);
        }
    };

    const handleColorChange = (e: React.ChangeEvent<HTMLInputElement>) => {
        const value = (e.target.value || '').replace('#', '');
        setFormData(prev => ({ ...prev, color_hex: value }));
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-[425px]">
                <DialogHeader>
                    <DialogTitle className="flex items-center gap-2">
                        {tag.color_with_hash && (
                            <div 
                                className="w-4 h-4 rounded-full border border-border"
                                style={{ backgroundColor: tag.color_with_hash }}
                            />
                        )}
                        {isEditing ? 'Chỉnh sửa Tag' : (tag.name ?? '')}
                    </DialogTitle>
                    <DialogDescription>
                        {isEditing ? 'Cập nhật thông tin tag và lưu lại.' : 'Xem chi tiết tag hoặc tiến hành chỉnh sửa/xóa.'}
                    </DialogDescription>
                </DialogHeader>
                
                {isEditing ? (
                    <form onSubmit={handleUpdate} className="space-y-4">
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
                                rows={3}
                            />
                        </div>
                        
                        <div className="space-y-2">
                            <Label htmlFor="color">Màu sắc</Label>
                            <div className="flex gap-2">
                                <Input
                                    id="color"
                                    type="color"
                                    value={(formData.color_hex ? `#${formData.color_hex}` : '#000000')}
                                    onChange={handleColorChange}
                                    className="w-16 h-10 p-1"
                                />
                                <Input
                                    value={formData.color_hex ?? ''}
                                    onChange={(e) => setFormData(prev => ({ ...prev, color_hex: e.target.value }))}
                                    placeholder="FFFFFF"
                                    maxLength={6}
                                    className="flex-1"
                                />
                            </div>
                        </div>
                        
                        <div className="flex justify-end gap-2">
                            <Button type="button" variant="outline" onClick={() => setIsEditing(false)}>
                                Hủy
                            </Button>
                            <Button type="submit">
                                Cập nhật
                            </Button>
                        </div>
                    </form>
                ) : (
                    <div className="space-y-4">
                        <div>
                            <Label className="text-sm font-medium">Mô tả</Label>
                            <p className="text-sm text-muted-foreground mt-1">
                                {tag.description ?? 'Không có mô tả'}
                            </p>
                        </div>
                        
                        <div>
                            <Label className="text-sm font-medium">Thống kê</Label>
                            <div className="flex gap-2 mt-1">
                                <span className="text-sm text-muted-foreground">
                                    {tag.file_count} files, {tag.folder_count} folders
                                </span>
                            </div>
                        </div>
                        
                        <div>
                            <Label className="text-sm font-medium">Ngày tạo</Label>
                            <p className="text-sm text-muted-foreground mt-1">
                                {tag.created_at ? new Date(tag.created_at).toLocaleDateString('vi-VN') : ''}
                            </p>
                        </div>
                        
                        <div className="flex justify-end gap-2">
                            <Button variant="outline" onClick={() => setIsEditing(true)}>
                                <Edit className="h-4 w-4 mr-2" />
                                Chỉnh sửa
                            </Button>
                            <Button variant="destructive" onClick={handleDelete}>
                                <Trash2 className="h-4 w-4 mr-2" />
                                Xóa
                            </Button>
                        </div>
                    </div>
                )}
            </DialogContent>
        </Dialog>
    );
}
