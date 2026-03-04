import { Folder } from 'lucide-react';
import { Card } from '@/components/ui/card';

interface FolderCardProps {
    name: string;
    fileCount: number;
    onClick?: () => void;
}

export function FolderCard({ name, fileCount, onClick }: FolderCardProps) {
    return (
        <Card 
            className="p-4 cursor-pointer hover:shadow-md transition-shadow duration-200 bg-card text-card-foreground border-border hover:bg-accent/50"
            onClick={onClick}
        >
            <div className="flex items-center gap-3">
                <div className="flex-shrink-0">
                    <Folder className="h-8 w-8 text-blue-600 dark:text-blue-400" />
                </div>
                <div className="flex-1 min-w-0">
                    <h3 className="font-medium text-foreground truncate">
                        {name}
                    </h3>
                    <p className="text-sm text-muted-foreground">
                        {fileCount} tệp
                    </p>
                </div>
            </div>
        </Card>
    );
}
