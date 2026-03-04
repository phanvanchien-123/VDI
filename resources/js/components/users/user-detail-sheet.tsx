import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { UserData } from '@/types/user';
import usersRoutes from '@/routes/users';
import { router } from '@inertiajs/react';
import { Edit, MoreHorizontal, Trash2, User } from 'lucide-react';

interface UserDetailSheetProps {
    user: UserData | null;
    isOpen: boolean;
    onClose: () => void;
    onEdit: (user: UserData) => void;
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

export function UserDetailSheet({ user, isOpen, onClose, onEdit, currentUserRole }: UserDetailSheetProps) {
    if (!user) return null;

    const canEdit = user.role !== 'superadmin' || currentUserRole === 'superadmin';
    const canDelete = user.role !== 'superadmin';

    const handleDelete = () => {
        if (confirm('Are you sure you want to delete this user?')) {
            router.delete(usersRoutes.destroy(user.id).url, {
                onSuccess: () => {
                    onClose();
                }
            });
        }
    };

    return (
        <Sheet open={isOpen} onOpenChange={onClose}>
            <SheetContent className="w-[400px] sm:w-[540px]">
                <SheetHeader>
                    <div className="flex items-center gap-2">
                        <div className="flex items-center space-x-3">
                            <div className="flex h-12 w-12 items-center justify-center rounded-full bg-primary/10">
                                <User className="h-6 w-6 text-primary" />
                            </div>
                            <div>
                                <SheetTitle className="text-left">{user.name}</SheetTitle>
                                <SheetDescription className="text-left">{user.email}</SheetDescription>
                            </div>
                        </div>
                        
                        <DropdownMenu>
                            <DropdownMenuTrigger asChild>
                                <Button variant="outline" size="sm">
                                    <MoreHorizontal className="h-4 w-4" />
                                    <span className="sr-only">More actions</span>
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end">
                                {canEdit && (
                                    <DropdownMenuItem onClick={() => onEdit(user)}>
                                        <Edit className="mr-2 h-4 w-4" />
                                        Edit
                                    </DropdownMenuItem>
                                )}
                                {canDelete && (
                                    <DropdownMenuItem onClick={handleDelete} className="text-destructive">
                                        <Trash2 className="mr-2 h-4 w-4" />
                                        Delete
                                    </DropdownMenuItem>
                                )}
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </div>
                </SheetHeader>

                <div className="mt-6 space-y-6 p-4">
                    <div className="grid grid-cols-2 gap-4">
                        <div>
                            <h4 className="text-sm font-medium text-muted-foreground">Role</h4>
                            <Badge variant={getRoleBadgeVariant(user.role || 'user')} className="mt-1">
                                {(user.role || 'user').charAt(0).toUpperCase() + (user.role || 'user').slice(1)}
                            </Badge>
                        </div>
                        <div>
                            <h4 className="text-sm font-medium text-muted-foreground">Status</h4>
                            <Badge variant={user.email_verified_at ? 'default' : 'secondary'} className="mt-1">
                                {user.email_verified_at ? 'Verified' : 'Unverified'}
                            </Badge>
                        </div>
                    </div>

                    <div className="space-y-4">
                        <div>
                            <h4 className="text-sm font-medium text-muted-foreground">Email</h4>
                            <p className="mt-1">{user.email}</p>
                        </div>

                        <div className="grid grid-cols-2 gap-4">
                            <div>
                                <h4 className="text-sm font-medium text-muted-foreground">Created</h4>
                                <p className="mt-1 text-sm">{new Date(user.created_at).toLocaleDateString()}</p>
                            </div>
                            <div>
                                <h4 className="text-sm font-medium text-muted-foreground">Last Updated</h4>
                                <p className="mt-1 text-sm">{new Date(user.updated_at).toLocaleDateString()}</p>
                            </div>
                        </div>

                        {user.email_verified_at && (
                            <div>
                                <h4 className="text-sm font-medium text-muted-foreground">Email Verified</h4>
                                <p className="mt-1 text-sm">{new Date(user.email_verified_at).toLocaleDateString()}</p>
                            </div>
                        )}
                    </div>
                </div>
            </SheetContent>
        </Sheet>
    );
}
