import React, { useState, useEffect } from 'react';
import { router } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
  Sheet,
  SheetContent,
  SheetDescription,
  SheetFooter,
  SheetHeader,
  SheetTitle,
} from '@/components/ui/sheet';
import { X } from 'lucide-react';

interface SectionEditSidebarProps {
  isOpen: boolean;
  onClose: () => void;
  section: {
    id: string;
    section_name: string;
    section_label: string;
  } | null;
}

export default function SectionEditSidebar({ isOpen, onClose, section }: SectionEditSidebarProps) {
  const [name, setName] = useState('');
  const [isLoading, setIsLoading] = useState(false);

  useEffect(() => {
    if (section) {
      setName(section.section_name);
    }
  }, [section]);

  function handleSave() {
    if (!section || !name.trim()) return;

    setIsLoading(true);
    router.put(`/zoho-people-mapping/sections/${section.id}`, { name }, {
      preserveScroll: true,
      onFinish: () => {
        setIsLoading(false);
        onClose();
      },
      onError: () => {
        setIsLoading(false);
      }
    });
  }

  function handleCancel() {
    setName(section?.section_name || '');
    onClose();
  }

  return (
    <Sheet open={isOpen} onOpenChange={onClose}>
      <SheetContent 
        side="right" 
        className="w-full sm:w-[400px] md:w-[500px] lg:w-[600px] h-full"
      >
        <SheetHeader>
          <SheetTitle className="flex items-center gap-2">
            <span>Cập nhật</span>
          </SheetTitle>
        </SheetHeader>
        
        <div className="flex-1 py-6 p-4">
          <div className="space-y-6">
            <div className="space-y-2">
              <Label htmlFor="name" className="text-sm font-medium">
                Section Name
              </Label>
              <Input
                id="name"
                value={name}
                onChange={(e) => setName(e.target.value)}
                placeholder="Nhập tên section..."
                className="w-full"
              />
            </div>
            
            <div className="space-y-2">
              <Label className="text-sm font-medium text-muted-foreground">
                Section Label
              </Label>
              <Input
                value={section?.section_label || ''}
                disabled
                className="w-full bg-muted"
              />
            </div>

            {section && (
              <div className="space-y-2">
                <Label className="text-sm font-medium text-muted-foreground">
                  Section ID
                </Label>
                <div className="p-3 bg-muted rounded-md">
                  <code className="text-xs font-mono">{section.id}</code>
                </div>
              </div>
            )}
          </div>
        </div>
        
        <SheetFooter className="flex flex-col sm:flex-row gap-2">
          <Button
            type="button"
            variant="outline"
            onClick={handleCancel}
            disabled={isLoading}
            className="w-full sm:w-auto"
          >
            Hủy
          </Button>
          <Button
            type="button"
            onClick={handleSave}
            disabled={isLoading || !name.trim()}
            className="w-full sm:w-auto"
          >
            {isLoading ? 'Đang lưu...' : 'Lưu thay đổi'}
          </Button>
        </SheetFooter>
      </SheetContent>
    </Sheet>
  );
}
