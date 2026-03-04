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
import { Download, FileDown } from 'lucide-react';
import { toast } from 'sonner';

interface PullFilesModalProps {
  isOpen: boolean;
  onClose: () => void;
  formLinkName: string;
  formName: string;
}

export default function PullFilesModal({ isOpen, onClose, formLinkName, formName }: PullFilesModalProps) {
  const [recordId, setRecordId] = useState('');
  const [isLoading, setIsLoading] = useState(false);

  useEffect(() => {
    if (isOpen) {
      setRecordId('');
    }
  }, [isOpen]);

  function handleSubmit() {
    if (!recordId.trim()) return;

    setIsLoading(true);
    router.post('/zoho-people-mapping/pull-files', {
      form_link_name: formLinkName,
      record_id: recordId.trim(),
    }, {
      preserveScroll: true,
      onSuccess: (res) => {
        const flash = (res.props as any).flash;
        if (flash?.status === 'success') {
          toast.success(flash.message);
        }
        if (flash?.status === 'error') {
          toast.error(flash.errorMessage);
        }
      },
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
    setRecordId('');
    onClose();
  }

  function handleKeyDown(event: React.KeyboardEvent) {
    if (event.key === 'Enter' && !isLoading && recordId.trim()) {
      handleSubmit();
    }
  }

  return (
    <Sheet open={isOpen} onOpenChange={onClose}>
      <SheetContent 
        side="right" 
        className="w-full sm:w-[400px] md:w-[500px] lg:w-[600px] h-full"
      >
        <SheetHeader className="space-y-3">
          <SheetTitle className="flex items-center gap-2">
            <FileDown className="h-5 w-5" />
            <span>Tải File từ Zoho People</span>
          </SheetTitle>
          <SheetDescription>
            Nhập Record ID để tải file từ form <strong>{formName}</strong>
          </SheetDescription>
        </SheetHeader>
        
        <div className="flex-1 py-6 p-4">
          <div className="space-y-6">
            <div className="space-y-2">
              <Label className="text-sm font-medium text-muted-foreground">
                Form Name
              </Label>
              <Input
                value={formName}
                disabled
                className="w-full bg-muted"
              />
            </div>
            
            <div className="space-y-2">
              <Label className="text-sm font-medium text-muted-foreground">
                Form Link Name
              </Label>
              <div className="p-3 bg-muted rounded-md">
                <code className="text-xs font-mono">{formLinkName}</code>
              </div>
            </div>

            <div className="space-y-2">
              <Label htmlFor="recordId" className="text-sm font-medium">
                Record ID <span className="text-red-500">*</span>
              </Label>
              <Input
                id="recordId"
                value={recordId}
                onChange={(e) => setRecordId(e.target.value)}
                onKeyDown={handleKeyDown}
                placeholder="Nhập Record ID (VD: 425479000027528151)"
                className="w-full"
                autoFocus
              />
              <p className="text-xs text-muted-foreground">
                Record ID là ID duy nhất của record trong Zoho People
              </p>
            </div>

            <div className="rounded-lg border border-border bg-muted/50 p-4">
              <div className="flex items-start gap-3">
                <Download className="h-5 w-5 text-blue-500 mt-0.5" />
                <div className="space-y-1">
                  <p className="text-sm font-medium">Quá trình tải file</p>
                  <p className="text-xs text-muted-foreground">
                    • File sẽ được tải xuống và lưu trữ tự động<br/>
                    • Bạn sẽ nhận được thông báo khi hoàn thành<br/>
                    • Quá trình có thể mất vài phút tùy thuộc vào số lượng file
                  </p>
                </div>
              </div>
            </div>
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
            onClick={handleSubmit}
            disabled={isLoading || !recordId.trim()}
            className="w-full sm:w-auto"
          >
            {isLoading ? 'Đang xử lý...' : 'Bắt đầu tải file'}
          </Button>
        </SheetFooter>
      </SheetContent>
    </Sheet>
  );
}
