import { Button } from '@/components/ui/button';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { ChevronLeft, ChevronRight, ChevronsLeft, ChevronsRight } from 'lucide-react';
import { cn } from '@/lib/utils';
import { PaginationProps } from './types';

export function Pagination({
    pagination,
    onPageChange,
    onPerPageChange,
    showInfo = true,
    className
}: PaginationProps) {
    const { current_page, last_page, per_page, total, from, to } = pagination;

    // Wrapper to validate page number before calling onPageChange
    const handlePageChange = (page: number) => {
        const validPage = Math.max(1, Math.min(page, last_page));
        onPageChange(validPage);
    };
    
    // Generate page numbers to show
    const getPageNumbers = () => {
        const pages: (number | string)[] = [];
        const maxVisiblePages = 5;
        
        if (last_page <= maxVisiblePages) {
            // Show all pages if total pages is small
            for (let i = 1; i <= last_page; i++) {
                pages.push(i);
            }
        } else {
            // Show first page
            pages.push(1);
            
            if (current_page > 3) {
                pages.push('...');
            }
            
            // Show pages around current page
            const start = Math.max(2, current_page - 1);
            const end = Math.min(last_page - 1, current_page + 1);
            
            for (let i = start; i <= end; i++) {
                pages.push(i);
            }
            
            if (current_page < last_page - 2) {
                pages.push('...');
            }
            
            // Show last page
            if (last_page > 1) {
                pages.push(last_page);
            }
        }
        
        return pages;
    };

    const pageNumbers = getPageNumbers();

    // Always show pagination controls and info

    return (
        <div className={cn("flex flex-col sm:flex-row items-center justify-between gap-4", className)}>
            {showInfo && (
                <div className="text-sm text-muted-foreground">
                    Hiển thị {from} - {to} của {total} kết quả
                </div>
            )}
            
            <div className="flex items-center gap-2">
                {/* First page */}
                <Button
                    variant="outline"
                    size="sm"
                    onClick={() => handlePageChange(1)}
                    disabled={current_page === 1 || last_page <= 1}
                    className="h-8 w-8 p-0"
                >
                    <ChevronsLeft className="h-4 w-4" />
                </Button>

                {/* Previous page */}
                <Button
                    variant="outline"
                    size="sm"
                    onClick={() => handlePageChange(current_page - 1)}
                    disabled={current_page === 1 || last_page <= 1}
                    className="h-8 w-8 p-0"
                >
                    <ChevronLeft className="h-4 w-4" />
                </Button>

                {/* Page numbers */}
                <div className="flex items-center gap-1">
                    {pageNumbers.map((page, index) => {
                        const isActive = Number(current_page) === Number(page);
                        return (
                            <div key={index}>
                                {page === '...' ? (
                                    <span className="px-2 py-1 text-sm text-muted-foreground">...</span>
                                ) : (
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={() => !isActive && handlePageChange(page as number)}
                                        disabled={last_page <= 1 && !isActive}
                                        className={cn(
                                            "h-8 min-w-8 px-2",
                                            isActive && "!bg-primary !text-primary-foreground !font-bold !border-primary cursor-default"
                                        )}
                                    >
                                        {page}
                                    </Button>
                                )}
                            </div>
                        );
                    })}
                </div>

                {/* Next page */}
                <Button
                    variant="outline"
                    size="sm"
                    onClick={() => handlePageChange(current_page + 1)}
                    disabled={current_page === last_page || last_page <= 1}
                    className="h-8 w-8 p-0"
                >
                    <ChevronRight className="h-4 w-4" />
                </Button>

                {/* Last page */}
                <Button
                    variant="outline"
                    size="sm"
                    onClick={() => handlePageChange(last_page)}
                    disabled={current_page === last_page || last_page <= 1}
                    className="h-8 w-8 p-0"
                >
                    <ChevronsRight className="h-4 w-4" />
                </Button>
            </div>
            
            {/* Page size selector */}
            <div className="flex items-center gap-2">
                <span className="text-sm text-muted-foreground">Hiển thị:</span>
                <Select 
                    value={per_page.toString()} 
                    onValueChange={(value) => {
                        const newPerPage = parseInt(value);
                        if (onPerPageChange) {
                            onPerPageChange(newPerPage);
                        }
                    }}
                >
                    <SelectTrigger className="w-20 h-8">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="10">10</SelectItem>
                        <SelectItem value="15">15</SelectItem>
                        <SelectItem value="25">25</SelectItem>
                        <SelectItem value="50">50</SelectItem>
                        <SelectItem value="100">100</SelectItem>
                    </SelectContent>
                </Select>
            </div>
        </div>
    );
}
