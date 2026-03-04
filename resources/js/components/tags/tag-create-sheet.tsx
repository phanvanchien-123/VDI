import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Sheet, SheetContent, SheetHeader, SheetFooter, SheetTitle, SheetTrigger } from '@/components/ui/sheet';
import { TagFormData } from '@/types/tag';
import { Plus } from 'lucide-react';
import { TagCreateSheetProps } from './types';

interface CreateTagTriggerProps {
    onOpenChange: (open: boolean) => void;
}

function CreateTagTrigger({ onOpenChange }: CreateTagTriggerProps) {
    return (
        <SheetTrigger asChild>
            <Button 
                className="bg-primary text-primary-foreground hover:bg-primary/90"
                onClick={() => onOpenChange(true)}
            >
                <Plus className="h-4 w-4 mr-2" />
                Thêm mới
            </Button>
        </SheetTrigger>
    );
}

export function TagCreateSheet({ open, onOpenChange, onCreateTag }: TagCreateSheetProps) {
    const [formData, setFormData] = useState<TagFormData>({
        name: '',
        description: '',
        color_hex: '',
    });

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        onCreateTag({
            name: formData.name ?? '',
            description: formData.description ?? '',
            color_hex: formData.color_hex ?? '',
        });
        setFormData({ name: '', description: '', color_hex: '' });
        onOpenChange(false);
    };

    const handleColorChange = (e: React.ChangeEvent<HTMLInputElement>) => {
        const value = (e.target.value || '').replace('#', '');
        setFormData(prev => ({ ...prev, color_hex: value }));
    };

    const handleCancel = () => {
        setFormData({ name: '', description: '', color_hex: '' });
        onOpenChange(false);
    };

    return (
        <Sheet open={open} onOpenChange={onOpenChange}>
            <CreateTagTrigger onOpenChange={onOpenChange} />
            <SheetContent side="right" className="w-[400px] sm:w-[540px]">
                <SheetHeader>
                    <SheetTitle>Thêm mới</SheetTitle>
                </SheetHeader>
                
                <form onSubmit={handleSubmit} className="flex flex-col h-full">
                    <div className="flex-1 py-6 space-y-6 p-4">
                        <div className="space-y-2">
                            <Label htmlFor="name">Tên Tag *</Label>
                            <Input
                                id="name"
                                value={formData.name ?? ''}
                                onChange={(e) => setFormData(prev => ({ ...prev, name: e.target.value }))}
                                placeholder="Nhập tên tag..."
                                required
                            />
                        </div>
                        
                        <div className="space-y-2">
                            <Label htmlFor="description">Mô tả</Label>
                            <Textarea
                                id="description"
                                value={formData.description ?? ''}
                                onChange={(e) => setFormData(prev => ({ ...prev, description: e.target.value }))}
                                placeholder="Nhập mô tả tag..."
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
                            Lưu
                        </Button>
                    </SheetFooter>
                </form>
            </SheetContent>
        </Sheet>
    );
}
