import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Dialog, DialogContent, DialogHeader, DialogTitle, DialogTrigger, DialogDescription } from '@/components/ui/dialog';
import { TagFormData } from '@/types/tag';
import { Plus } from 'lucide-react';

interface CreateTagDialogProps {
    onCreateTag: (data: TagFormData) => void;
}

export function CreateTagDialog({ onCreateTag }: CreateTagDialogProps) {
    const [open, setOpen] = useState(false);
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
        setOpen(false);
    };

    const handleColorChange = (e: React.ChangeEvent<HTMLInputElement>) => {
        const value = (e.target.value || '').replace('#', '');
        setFormData(prev => ({ ...prev, color_hex: value }));
    };

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button className="bg-primary text-primary-foreground hover:bg-primary/90">
                    <Plus className="h-4 w-4 mr-2" />
                    Thêm Tag
                </Button>
            </DialogTrigger>
            <DialogContent className="sm:max-w-[425px]">
                <DialogHeader>
                    <DialogTitle>Tạo Tag Mới</DialogTitle>
                    <DialogDescription>Nhập thông tin tag mới và lưu lại.</DialogDescription>
                </DialogHeader>
                <form onSubmit={handleSubmit} className="space-y-4">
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
                        <Button type="button" variant="outline" onClick={() => setOpen(false)}>
                            Hủy
                        </Button>
                        <Button type="submit">
                            Tạo Tag
                        </Button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>
    );
}
