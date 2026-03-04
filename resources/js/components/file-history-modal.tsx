import { useState, useEffect } from 'react';
import { Dialog, DialogContent, DialogHeader, DialogTitle, DialogDescription } from '@/components/ui/dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { File,Info, Clock, Download, CheckCircle2, Circle } from 'lucide-react';

interface FileVersion {
    id: number;
    name: string;
    size: string;
    mime_type: string;
    version_number: number;
    is_active: boolean;
    created_at: string;
    modifile_time?: string;
    storage_uri: string;
    metadata?: Record<string, any>;
    replaces?: number;
    replaced_by?: number;
}

interface FileHistoryModalProps {
    fileId: number | null;
    fileName: string;
    open: boolean;
    onOpenChange: (open: boolean) => void;
}

export function FileHistoryModal({ fileId, fileName, open, onOpenChange }: FileHistoryModalProps) {
    const [versions, setVersions] = useState<FileVersion[]>([]);
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState<string | null>(null);

    useEffect(() => {
        if (open && fileId) {
            fetchFileHistory(fileId);
        }
    }, [open, fileId]);

    const fetchFileHistory = async (id: number) => {
        setLoading(true);
        setError(null);
        try {
            const response = await fetch(`/file/${id}/history`);
            if (!response.ok) {
                throw new Error('Không thể tải lịch sử file');
            }
            const data = await response.json();
            setVersions(data.versions || []);
        } catch (err) {
            setError(err instanceof Error ? err.message : 'Đã xảy ra lỗi');
        } finally {
            setLoading(false);
        }
    };

    const formatDate = (dateString: string | undefined) => {
        if (!dateString) return '—';
        try {
            const date = new Date(dateString);
            return date.toLocaleString('vi-VN', {
                year: 'numeric',
                month: '2-digit',
                day: '2-digit',
                hour: '2-digit',
                minute: '2-digit',
            });
        } catch {
            return dateString;
        }
    };

    const handleDownload = (version: FileVersion) => {
        if (version.storage_uri) {
            window.open(version.storage_uri, '_blank');
        }
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-2xl max-h-[80vh] overflow-hidden flex flex-col">
                <DialogHeader>
                    <DialogTitle className="flex items-center gap-2">
                        <File className="h-5 w-5" />
                        Lịch sử File: {fileName}
                    </DialogTitle>
                    <DialogDescription>
                        Xem tất cả các phiên bản của file này theo thời gian
                    </DialogDescription>
                </DialogHeader>

                <div className="flex-1 overflow-y-auto mt-4">
                    {loading && (
                        <div className="flex items-center justify-center py-8">
                            <div className="text-muted-foreground">Đang tải...</div>
                        </div>
                    )}

                    {error && (
                        <div className="flex items-center justify-center py-8">
                            <div className="text-destructive">{error}</div>
                        </div>
                    )}

                    {!loading && !error && versions.length === 0 && (
                        <div className="flex items-center justify-center py-8">
                            <div className="text-muted-foreground">Không có phiên bản nào</div>
                        </div>
                    )}

                    {!loading && !error && versions.length > 0 && (
                        <div className="space-y-3">
                            {versions.map((version, index) => (
                                <div
                                    key={version.id}
                                    className={`p-4 border rounded-lg ${
                                        version.is_active
                                            ? 'border-primary bg-primary/5'
                                            : 'border-border bg-card'
                                    }`}
                                >
                                    <div className="flex items-start justify-between gap-4">
                                        <div className="flex-1 min-w-0">
                                            <div className="flex items-center gap-2 mb-2">
                                                <Badge
                                                    variant={version.is_active ? 'default' : 'secondary'}
                                                    className="flex items-center gap-1"
                                                >
                                                    {version.is_active ? (
                                                        <CheckCircle2 className="h-3 w-3" />
                                                    ) : (
                                                        <Circle className="h-3 w-3" />
                                                    )}
                                                    Phiên bản {version.version_number}
                                                    {version.is_active && (
                                                        <span className="ml-1">(Hiện tại)</span>
                                                    )}
                                                </Badge>
                                            </div>

                                            <div className="space-y-1 text-sm">
                                                <div className="flex items-center gap-2 text-muted-foreground">
                                                    <File className="h-4 w-4" />
                                                    <span>
                                                        Tên file: {version.name}
                                                    </span>
                                                </div>

                                                {version.modifile_time && (
                                                    <div className="flex items-center gap-2 text-muted-foreground">
                                                        <Clock className="h-4 w-4" />
                                                        <span>
                                                            Ngày lưu file: {formatDate(version.modifile_time)}
                                                        </span>
                                                    </div>
                                                )}

                                                <div className="flex items-center gap-2 text-muted-foreground">
                                                    <Info className="h-4 w-4" />
                                                    <span>{version.size}</span>
                                                    <span className="text-xs">•</span>
                                                    <span className="text-xs">{version.mime_type}</span>
                                                </div>

                                                {version.metadata?.zohofieldname && (
                                                    <div className="text-xs text-muted-foreground mt-1">
                                                       Tên Field Upload: {version.metadata.zohofieldname}
                                                    </div>
                                                )}
                                            </div>
                                        </div>

                                        <div className="flex flex-col gap-2">
                                            {version.storage_uri && (
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() => handleDownload(version)}
                                                    className="flex items-center gap-2"
                                                >
                                                    <Download className="h-4 w-4" />
                                                    Tải xuống
                                                </Button>
                                            )}
                                        </div>
                                    </div>

                                    {index < versions.length - 1 && (
                                        <div className="flex items-center justify-center mt-3 pt-3 border-t border-border">
                                            <div className="h-4 w-0.5 bg-border" />
                                            <div className="text-xs text-muted-foreground px-2">
                                                ↓ Phiên bản tiếp theo
                                            </div>
                                            <div className="h-4 w-0.5 bg-border" />
                                        </div>
                                    )}
                                </div>
                            ))}
                        </div>
                    )}
                </div>

                <div className="mt-4 pt-4 border-t border-border">
                    <div className="text-sm text-muted-foreground text-center">
                        Tổng cộng {versions.length} phiên bản
                    </div>
                </div>
            </DialogContent>
        </Dialog>
    );
}

