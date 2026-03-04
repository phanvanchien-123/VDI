import { TagsEmptyStateProps } from './types';

export function TagsEmptyState({ hasSearchQuery, searchQuery }: TagsEmptyStateProps) {
    return (
        <div className="text-center py-12">
            <div className="text-muted-foreground mb-4">
                <svg className="mx-auto h-12 w-12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1} d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                </svg>
            </div>
            <h3 className="text-lg font-medium text-foreground mb-2">
                {hasSearchQuery ? 'Không tìm thấy tag nào' : 'Chưa có tag nào'}
            </h3>
            <p className="text-muted-foreground">
                {hasSearchQuery 
                    ? 'Thử thay đổi từ khóa tìm kiếm của bạn.' 
                    : 'Tạo tag đầu tiên để bắt đầu tổ chức tài liệu.'
                }
            </p>
        </div>
    );
}
