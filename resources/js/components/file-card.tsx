import { File } from 'lucide-react';
import { Card } from '@/components/ui/card';

interface FileCardProps {
    name: string;
    size?: string;
    isActive?: boolean;
    onClick?: () => void;
}

export function FileCard({ name, size, onClick ,isActive = true }: FileCardProps) {
    return (
        <Card
            className={`p-4 cursor-pointer transition-all duration-200 border-border 
                ${isActive 
                    ? 'hover:shadow-md hover:bg-accent/50 bg-card text-card-foreground' 
                    : 'opacity-50 grayscale bg-muted/40 text-muted-foreground'}`
            }
            onClick={onClick}
        >
            <div className="flex items-center gap-3">
                <div className="flex-shrink-0">
                    <File className="h-8 w-8 text-muted-foreground" />
                </div>
                <div className="flex-1 min-w-0">
                    <h3 className="font-medium truncate">{name}</h3>
                    {size && <p className="text-sm text-muted-foreground">{size}</p>}
                </div>
            </div>
        </Card>
    );
}
