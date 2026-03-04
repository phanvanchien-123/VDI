import { EmptyStateProps } from './types';

export function EmptyState({ 
    hasSearchQuery, 
    searchQuery, 
    title,
    description,
    icon,
    action 
}: EmptyStateProps) {
    const defaultIcon = (
        <svg className="mx-auto h-12 w-12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1} d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
        </svg>
    );

    const defaultTitle = hasSearchQuery ? 'Không tìm thấy kết quả' : 'Không có dữ liệu';
    const defaultDescription = hasSearchQuery 
        ? 'Thử thay đổi từ khóa tìm kiếm của bạn.' 
        : 'Chưa có nội dung nào.';

    return (
        <div className="text-center py-12">
            <div className="text-muted-foreground mb-4">
                {icon || defaultIcon}
            </div>
            <h3 className="text-lg font-medium text-foreground mb-2">
                {title || defaultTitle}
            </h3>
            <p className="text-muted-foreground mb-4">
                {description || defaultDescription}
            </p>
            {action && (
                <div className="mt-6">
                    {action}
                </div>
            )}
        </div>
    );
}
