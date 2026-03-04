import { cn } from '@/lib/utils';
import { GridViewProps, ViewItem } from './types';

export function GridView<T extends ViewItem>({ 
    items, 
    renderItem, 
    className,
    itemsPerRow = {
        sm: 2,
        md: 3,
        lg: 4,
        xl: 4
    }
}: GridViewProps<T>) {
    const gridClasses = cn(
        "grid grid-cols-1 gap-4",
        `sm:grid-cols-${itemsPerRow.sm}`,
        `md:grid-cols-${itemsPerRow.md}`,
        `lg:grid-cols-${itemsPerRow.lg}`,
        `xl:grid-cols-${itemsPerRow.xl}`,
        className
    );

    return (
        <div className={gridClasses}>
            {items.map((item, index) => renderItem(item, index))}
        </div>
    );
}
