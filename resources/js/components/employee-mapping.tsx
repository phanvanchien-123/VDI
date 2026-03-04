import React, { useState, useEffect } from 'react';
import { router } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Autocomplete, type AutocompleteOption } from '@/components/ui/autocomplete';
import { RefreshCw, Save, ChevronLeft, ChevronRight } from 'lucide-react';
import { toast } from 'sonner';

interface MappingItem {
    local_field: string;
    local_field_type: string;
    zoho_field: string;
    label: string;
    is_required: boolean;
    type_label?: string;
}

interface ZohoField {
    id: string;
    field_name: string;
    field_label: string;
    field_type: string;
    ismandatory: boolean;
}

interface Props {
    initialMappings: MappingItem[];
    zohoFields: ZohoField[];
}

export default function EmployeeMappingTable({ initialMappings, zohoFields }: Props) {
    const [mappings, setMappings] = useState<MappingItem[]>([]);
    const [isSaving, setIsSaving] = useState(false);

    // Khởi tạo dữ liệu 1 lần
    useEffect(() => {
        setMappings(initialMappings);
    }, [initialMappings]);

    // === Pagination ===
    const [currentPage, setCurrentPage] = useState(1);
    const itemsPerPage = 20;
    const totalPages = Math.ceil(mappings.length / itemsPerPage);
    const startIndex = (currentPage - 1) * itemsPerPage;
    const currentItems = mappings.slice(startIndex, startIndex + itemsPerPage);

    // Cập nhật field chính xác bằng local_field
    function handleChange(localField: string, value: string) {
        setMappings((prev) =>
            prev.map((item) =>
                item.local_field === localField ? { ...item, zoho_field: value } : item
            )
        );
    }

    // Lưu toàn bộ mapping
    function handleSaveAll() {
        setIsSaving(true);
        router.post(
            '/employees/mapping/bulk',
            { mappings: mappings as any },
            {
                preserveScroll: true,
                onSuccess: () => {
                    toast.success('Lưu thành công', {
                        description: 'Mapping đã được cập nhật.',
                    });
                },
                onError: (errors) => {
                    toast.error('Lưu thất bại', {
                        description: Object.values(errors).join(', ') || 'Đã có lỗi xảy ra.',
                    });
                },
                onFinish: () => setIsSaving(false),
            }
        );
    }

    // Reset về ban đầu
    function handleReset() {
        setMappings(initialMappings);
        toast.info('Đã reset', {
            description: 'Mapping đã được khôi phục về trạng thái ban đầu.',
        });
    }

    // Chuyển trang
    function nextPage() {
        if (currentPage < totalPages) setCurrentPage(currentPage + 1);
    }
    function prevPage() {
        if (currentPage > 1) setCurrentPage(currentPage - 1);
    }

    // Hàm lọc các zoho fields phù hợp theo kiểu dữ liệu local field
    function getFilteredZohoFields(localFieldType: string): AutocompleteOption[] {
        const normalized = (localFieldType || '').toLowerCase();
        const isCompatible = (zohoType: string, dbType: string) => {
            const zType = zohoType.toLowerCase();
            if (dbType.includes('bpchar') || dbType.includes('text')) {
                return ['text', 'email', 'lookup'].includes(zType);
            }
            if (dbType.includes('varchar')) {
                return zType === 'lookup_id';
            }
            if (dbType.includes('int8')) {
                return zType === 'bigint';
            }

            return false;
        };

        return zohoFields
            .filter((zohoField) => isCompatible(zohoField.field_type, normalized))
            .map((field) => ({
                value: field.id,
                label: field.field_name,
                description: field.field_label !== field.field_name ? field.field_label : undefined,
            }));
    }

    return (
        <div className="space-y-4">
            <div className="overflow-x-auto border rounded-lg">
                <table className="min-w-full text-sm">
                    <thead className="bg-muted">
                        <tr>
                            <th className="px-4 py-2 text-left w-12">#</th>
                            <th className="px-4 py-2 text-left">Local Field</th>
                            <th className="px-4 py-2 text-left">Zoho Field</th>
                        </tr>
                    </thead>
                    <tbody>
                        {currentItems.map((m, i) => {
                            const options = getFilteredZohoFields(m.local_field_type);
                            const rowIndex = startIndex + i;
                            const currentValue = m.zoho_field || '';

                            return (
                                <tr key={m.local_field} className="border-t hover:bg-muted/30">
                                    <td className="px-4 py-2">{rowIndex + 1}</td>
                                    <td className="px-4 py-2">
                                        <div className="space-y-1">
                                            <div className="font-medium text-sm">{m.local_field}</div>
                                            {m.label && m.label !== m.local_field && (
                                                <div className="text-xs text-muted-foreground">
                                                    {m.label}
                                                </div>
                                            )}
                                        </div>
                                    </td>
                                    <td className="px-4 py-2">
                                        <Autocomplete
                                            value={currentValue}
                                            options={options}
                                            onChange={(value) => handleChange(m.local_field, value)}
                                            placeholder="-- Chọn Zoho field --"
                                            searchPlaceholder="Tìm kiếm field..."
                                            emptyMessage="Không tìm thấy field."
                                            clearLabel="-- Không chọn --"
                                        />
                                    </td>
                                </tr>
                            );
                        })}
                    </tbody>
                </table>
            </div>

            {/* Pagination Controls */}
            <div className="flex items-center justify-between">
                <div className="text-sm text-muted-foreground">
                    Trang {currentPage} / {totalPages} ({mappings.length} Field)
                </div>
                <div className="flex gap-2">
                    <Button
                        variant="outline"
                        size="sm"
                        onClick={prevPage}
                        disabled={currentPage === 1}
                    >
                        <ChevronLeft className="h-4 w-4 mr-1" /> Trước
                    </Button>
                    <Button
                        variant="outline"
                        size="sm"
                        onClick={nextPage}
                        disabled={currentPage === totalPages}
                    >
                        Sau <ChevronRight className="h-4 w-4 ml-1" />
                    </Button>
                </div>
            </div>

            {/* Actions */}
            <div className="flex items-center justify-end gap-2">
                <Button onClick={handleReset} variant="outline">
                    <RefreshCw className="h-4 w-4 mr-2" /> Reset
                </Button>
                <Button onClick={handleSaveAll} disabled={isSaving}>
                    {isSaving ? (
                        <>
                            <RefreshCw className="h-4 w-4 animate-spin mr-2" />
                            Đang lưu...
                        </>
                    ) : (
                        <>
                            <Save className="h-4 w-4 mr-2" />
                            Save
                        </>
                    )}
                </Button>
            </div>
        </div>
    );
}
