import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { UserData } from '@/types/user';
import { User } from 'lucide-react';

interface UserGridItemProps {
    user: UserData;
    onClick: () => void;
    currentUserRole?: string;
}

const getRoleBadgeVariant = (role: string) => {
    switch (role) {
        case 'superadmin':
            return 'destructive';
        case 'admin':
            return 'secondary';
        default:
            return 'outline';
    }
};

export function UserGridItem({ user, onClick, currentUserRole }: UserGridItemProps) {
    return (
        <Card 
            className="h-full cursor-pointer transition-colors hover:bg-accent/50" 
            onClick={onClick}
        >
            <CardHeader className="flex flex-row items-center space-y-0 pb-4">
                <div className="flex items-center space-x-3 flex-1">
                    <div className="flex h-10 w-10 items-center justify-center rounded-full bg-primary/10">
                        <User className="h-5 w-5 text-primary" />
                    </div>
                    <div className="flex-1 min-w-0">
                        <h3 className="font-semibold text-sm truncate">{user.name}</h3>
                        <p className="text-xs text-muted-foreground truncate">{user.email}</p>
                    </div>
                </div>
            </CardHeader>
            <CardContent>
                <div className="space-y-2">
                    <Badge variant={getRoleBadgeVariant(user.role || 'user')}>
                        {(user.role || 'user').charAt(0).toUpperCase() + (user.role || 'user').slice(1)}
                    </Badge>
                    <div className="text-xs text-muted-foreground">
                        <p>Created: {new Date(user.created_at).toLocaleDateString()}</p>
                        {user.email_verified_at && (
                            <p>Verified: {new Date(user.email_verified_at).toLocaleDateString()}</p>
                        )}
                    </div>
                </div>
            </CardContent>
        </Card>
    );
}
