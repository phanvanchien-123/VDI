import { Tag } from '@/types/tag';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';

interface TagCardProps {
    tag: Tag;
    onClick?: (tag: Tag) => void;
}

export function TagCard({ tag, onClick }: TagCardProps) {
    return (
        <Card 
            className="cursor-pointer hover:bg-accent/50 transition-colors bg-card text-card-foreground"
            onClick={() => onClick?.(tag)}
        >
            <CardHeader className="pb-3">
                <div className="flex items-center gap-3">
                    {tag.color_with_hash && (
                        <div 
                            className="w-4 h-4 rounded-full border border-border"
                            style={{ backgroundColor: tag.color_with_hash }}
                        />
                    )}
                    <h3 className="font-semibold text-foreground truncate">
                        {tag.name}
                    </h3>
                </div>
            </CardHeader>
            <CardContent className="pt-0">
                {tag.description && (
                    <p className="text-sm text-muted-foreground mb-3 line-clamp-2">
                        {tag.description}
                    </p>
                )}
                <div className="flex gap-2 flex-wrap">
                    <Badge variant="secondary" className="text-xs">
                        {tag.file_count} files
                    </Badge>
                    <Badge variant="secondary" className="text-xs">
                        {tag.folder_count} folders
                    </Badge>
                </div>
            </CardContent>
        </Card>
    );
}
