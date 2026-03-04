import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetFooter,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { UserData, UserFormData } from '@/types/user';
import usersRoutes from '@/routes/users';
import { useForm } from '@inertiajs/react';
import { FormEventHandler, useEffect } from 'react';

interface UserFormSheetProps {
    user?: UserData | null;
    isOpen: boolean;
    onClose: () => void;
    currentUserRole?: string;
}

export function UserFormSheet({ user, isOpen, onClose, currentUserRole }: UserFormSheetProps) {
    const isEdit = !!user;
    const isEditingSuperAdmin = user?.role === 'superadmin';
    
    // Available roles based on current user and target user
    const getAvailableRoles = () => {
        if (currentUserRole === 'superadmin') {
            if (isEditingSuperAdmin) {
                // Editing superadmin: only superadmin can edit, but can't change role
                return { superadmin: 'Super Admin' };
            } else {
                // Superadmin can assign any role to non-superadmin users
                return {
                    user: 'User',
                    admin: 'Admin',
                    superadmin: 'Super Admin'
                };
            }
        } else {
            // Non-superadmin users can only assign user and admin roles
            return {
                user: 'User',
                admin: 'Admin'
            };
        }
    };

    const availableRoles = getAvailableRoles();

    const { data, setData, post, put, processing, errors, reset } = useForm<UserFormData>({
        name: '',
        email: '',
        role: 'user',
        password: '',
        password_confirmation: '',
    });

    // Update form data when user changes or sheet opens
    useEffect(() => {
        if (isOpen) {
            if (user) {
                // Edit mode: fill with existing data
                setData({
                    name: user.name || '',
                    email: user.email || '',
                    role: (user.role as any) || 'user',
                    password: '',
                    password_confirmation: '',
                });
            } else {
                // Create mode: reset to defaults
                setData({
                    name: '',
                    email: '',
                    role: 'user',
                    password: '',
                    password_confirmation: '',
                });
            }
        }
    }, [user, isOpen]);

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        if (isEdit && user) {
            put(usersRoutes.update(user.id).url, {
                onSuccess: () => {
                    reset('password', 'password_confirmation');
                    onClose();
                },
            });
        } else {
            post(usersRoutes.store().url, {
                onSuccess: () => {
                    reset();
                    onClose();
                },
            });
        }
    };

    const handleClose = () => {
        // Reset form to default values
        setData({
            name: '',
            email: '',
            role: 'user',
            password: '',
            password_confirmation: '',
        });
        reset();
        onClose();
    };

    return (
        <Sheet open={isOpen} onOpenChange={handleClose}>
            <SheetContent className="w-[400px] sm:w-[540px]">
                <form onSubmit={submit}>
                    <SheetHeader>
                        <SheetTitle>{isEdit ? 'Edit User' : 'Create New User'}</SheetTitle>
                        <SheetDescription>
                            {isEdit 
                                ? `Update ${user?.name || 'user'}'s information` 
                                : 'Add a new user to the system'
                            }
                        </SheetDescription>
                    </SheetHeader>

                    <div className="grid gap-4 py-4 p-4">
                        <div className="grid grid-cols-2 gap-4">
                            <div className="space-y-2">
                                <Label htmlFor="name">Name</Label>
                                <Input
                                    id="name"
                                    type="text"
                                    value={data.name}
                                    onChange={(e) => setData('name', e.target.value)}
                                    required
                                />
                                {errors.name && <div className="text-sm text-destructive">{errors.name}</div>}
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="email">Email</Label>
                                <Input
                                    id="email"
                                    type="email"
                                    value={data.email}
                                    onChange={(e) => setData('email', e.target.value)}
                                    required
                                />
                                {errors.email && <div className="text-sm text-destructive">{errors.email}</div>}
                            </div>
                        </div>

                        <div className="space-y-2">
                            <Label htmlFor="role">Role</Label>
                            <Select 
                                value={data.role || undefined} 
                                onValueChange={(value: any) => setData('role', value)}
                                disabled={isEditingSuperAdmin && currentUserRole !== 'superadmin'}
                            >
                                <SelectTrigger>
                                    <SelectValue placeholder="Select a role" />
                                </SelectTrigger>
                                <SelectContent>
                                    {Object.entries(availableRoles).map(([value, label]) => (
                                        <SelectItem key={value} value={value}>
                                            {label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            {errors.role && <div className="text-sm text-destructive">{errors.role}</div>}
                            {isEditingSuperAdmin && currentUserRole !== 'superadmin' && (
                                <div className="text-sm text-muted-foreground">
                                    Super Admin role cannot be modified
                                </div>
                            )}
                        </div>

                        <div className="grid grid-cols-2 gap-4">
                            <div className="space-y-2">
                                <Label htmlFor="password">
                                    Password {isEdit && <span className="text-muted-foreground">(leave blank to keep current)</span>}
                                </Label>
                                <Input
                                    id="password"
                                    type="password"
                                    value={data.password}
                                    onChange={(e) => setData('password', e.target.value)}
                                    required={!isEdit}
                                />
                                {errors.password && <div className="text-sm text-destructive">{errors.password}</div>}
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="password_confirmation">Confirm Password</Label>
                                <Input
                                    id="password_confirmation"
                                    type="password"
                                    value={data.password_confirmation}
                                    onChange={(e) => setData('password_confirmation', e.target.value)}
                                    required={!isEdit && !!data.password}
                                />
                                {errors.password_confirmation && (
                                    <div className="text-sm text-destructive">{errors.password_confirmation}</div>
                                )}
                            </div>
                        </div>
                    </div>

                    <SheetFooter className="px-6 py-4">
                        <Button type="button" variant="outline" onClick={handleClose}>
                            Cancel
                        </Button>
                        <Button type="submit" disabled={processing}>
                            {processing ? 'Saving...' : isEdit ? 'Update User' : 'Create User'}
                        </Button>
                    </SheetFooter>
                </form>
            </SheetContent>
        </Sheet>
    );
}
