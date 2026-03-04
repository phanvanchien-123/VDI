import { Grid3X3, List } from 'lucide-react';
import { Button } from '@/components/ui/button';

export type ViewType = 'grid' | 'list';

interface ViewToggleProps {
    currentView: ViewType;
    onViewChange: (view: ViewType) => void;
}

export function ViewToggle({ currentView, onViewChange }: ViewToggleProps) {
    return (
        <div className="flex items-center gap-1">
            <Button
                variant={currentView === 'grid' ? 'default' : 'ghost'}
                size="sm"
                onClick={() => onViewChange('grid')}
                className="h-8 w-8 p-0"
            >
                <Grid3X3 className="h-4 w-4" />
            </Button>
            <Button
                variant={currentView === 'list' ? 'default' : 'ghost'}
                size="sm"
                onClick={() => onViewChange('list')}
                className="h-8 w-8 p-0"
            >
                <List className="h-4 w-4" />
            </Button>
        </div>
    );
}
