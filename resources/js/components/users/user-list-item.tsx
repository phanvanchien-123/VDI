import { Badge } from '@/components/ui/badge';
import { UserData } from '@/types/user';
import { User } from 'lucide-react';

interface UserListItemProps {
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

export function UserListItem({ user, onClick, currentUserRole }: UserListItemProps) {
    return (
        <div 
            className="flex items-center justify-between border-b py-4 last:border-0 cursor-pointer hover:bg-accent/50 px-4 -mx-4 rounded-lg transition-colors"
            onClick={onClick}
        >
            <div className="flex items-center space-x-4 flex-1 min-w-0">
                <div className="flex h-10 w-10 items-center justify-center rounded-full bg-primary/10">
                    <User className="h-5 w-5 text-primary" />
                </div>
                <div className="flex-1 min-w-0">
                    <div className="flex items-center space-x-2">
                        <h3 className="font-medium truncate">{user.name}</h3>
                        <Badge variant={getRoleBadgeVariant(user.role || 'user')}>
                            {(user.role || 'user').charAt(0).toUpperCase() + (user.role || 'user').slice(1)}
                        </Badge>
                    </div>
                    <p className="text-sm text-muted-foreground truncate">{user.email}</p>
                    <div className="flex items-center space-x-4 text-xs text-muted-foreground mt-1">
                        <span>Created: {new Date(user.created_at).toLocaleDateString()}</span>
                        {user.email_verified_at && (
                            <span>Verified: {new Date(user.email_verified_at).toLocaleDateString()}</span>
                        )}
                    </div>
                </div>
            </div>
        </div>
    );
}