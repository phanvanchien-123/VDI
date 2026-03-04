import { TagsHeaderProps } from './types';

export function TagsHeader({ title = "Tất cả Tags", totalCount }: TagsHeaderProps) {
    return (
        <div className="mb-6">
            <h2 className="text-lg font-semibold text-foreground">
                {title} ({totalCount})
            </h2>
        </div>
    );
}
