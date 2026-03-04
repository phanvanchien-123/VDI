import { TagCard } from '@/components/tag-card';
import { TagItemProps } from './types';

export function TagItem({ tag, onTagClick, viewType }: TagItemProps) {
    if (viewType === 'grid') {
        return (
            <TagCard
                tag={tag}
                onClick={onTagClick}
            />
        );
    }

    // List view
    return (
        <div 
            className="flex items-center gap-4 p-4 border border-border rounded-lg hover:bg-accent/50 cursor-pointer bg-card text-card-foreground" 
            onClick={() => onTagClick(tag)}
        >
            <div className="flex-shrink-0">
                {tag.color_with_hash ? (
                    <div 
                        className="h-8 w-8 rounded-full border border-border"
                        style={{ backgroundColor: tag.color_with_hash }}
                    />
                ) : (
                    <div className="h-8 w-8 bg-gray-100 dark:bg-gray-800 rounded flex items-center justify-center">
                        <svg className="h-5 w-5 text-gray-600 dark:text-gray-400" fill="currentColor" viewBox="0 0 20 20">
                            <path fillRule="evenodd" d="M17.707 9.293a1 1 0 010 1.414l-7 7a1 1 0 01-1.414 0l-7-7A.997.997 0 012 10V5a3 3 0 013-3h5c.256 0 .512.098.707.293l7 7zM5 6a1 1 0 100-2 1 1 0 000 2z" clipRule="evenodd" />
                        </svg>
                    </div>
                )}
            </div>
            <div className="flex-1">
                <h3 className="font-medium text-foreground">{tag.name}</h3>
                <p className="text-sm text-muted-foreground">
                    {tag.description || 'Không có mô tả'}
                </p>
            </div>
            <div className="text-right">
                <div className="text-sm text-muted-foreground">
                    {tag.file_count} files, {tag.folder_count} folders
                </div>
                <div className="text-xs text-muted-foreground">
                    {new Date(tag.created_at).toLocaleDateString('vi-VN')}
                </div>
            </div>
        </div>
    );
}
