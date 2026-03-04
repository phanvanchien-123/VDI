import { cn } from '@/lib/utils';
import { ListViewProps, ViewItem } from './types';

export function ListView<T extends ViewItem>({ 
    items, 
    renderItem, 
    className 
}: ListViewProps<T>) {
    return (
        <div className={cn("space-y-2", className)}>
            {items.map((item, index) => renderItem(item, index))}
        </div>
    );
}
