import { useState } from 'react';
import { Head, router, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { dashboard } from '@/routes';
import usersRoutes from '@/routes/users';
import { UserViewMode, UsersPageProps, UserData } from '@/types/user';
import { ViewType } from '@/components/view-toggle';
import { SharedData } from '@/types';
import {
    UserHeader,
    UsersToolbar,
    UserContentView,
    UserDetailSheet,
    UserFormSheet,
} from '@/components/users';

export default function UsersIndex({ users, filters, roles }: UsersPageProps) {
    const { auth } = usePage<SharedData>().props;
    const currentUserRole = auth.user?.role;
    
    const [searchQuery, setSearchQuery] = useState(filters.search || '');
    const [currentView, setCurrentView] = useState<ViewType>('grid');
    const [selectedRole, setSelectedRole] = useState(filters.role || 'all');
    
    // Sheet states
    const [selectedUser, setSelectedUser] = useState<UserData | null>(null);
    const [isDetailSheetOpen, setIsDetailSheetOpen] = useState(false);
    const [isFormSheetOpen, setIsFormSheetOpen] = useState(false);
    const [editingUser, setEditingUser] = useState<UserData | null>(null);

    const handleSearch = (query: string) => {
        setSearchQuery(query);
    };

    const handleApplySearch = () => {
        const params = new URLSearchParams();
        
        if (searchQuery) {
            params.set('search', searchQuery);
        }
        
        if (selectedRole && selectedRole !== 'all') {
            params.set('role', selectedRole);
        }

        const newUrl = `${window.location.pathname}${params.toString() ? '?' + params.toString() : ''}`;
        router.get(newUrl, {}, { 
            preserveState: true,
            preserveScroll: true,
        });
    };

    const handleRoleChange = (role: string) => {
        setSelectedRole(role);
        // Auto-apply when role changes
        const params = new URLSearchParams();
        
        if (searchQuery) {
            params.set('search', searchQuery);
        }
        
        if (role && role !== 'all') {
            params.set('role', role);
        }

        const newUrl = `${window.location.pathname}${params.toString() ? '?' + params.toString() : ''}`;
        router.get(newUrl, {}, { 
            preserveState: true,
            preserveScroll: true,
        });
    };

    const handleUserClick = (user: UserData) => {
        setSelectedUser(user);
        setIsDetailSheetOpen(true);
    };

    const handleCreateUser = () => {
        setEditingUser(null);
        setIsFormSheetOpen(true);
    };

    const handleEditUser = (user: UserData) => {
        setEditingUser(user);
        setIsDetailSheetOpen(false);
        setIsFormSheetOpen(true);
    };

    const handlePageChange = (page: number) => {
        const url = new URL(window.location.href);
        url.searchParams.set('page', page.toString());
        router.get(url.toString(), {}, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const handlePerPageChange = (perPage: number) => {
        const url = new URL(window.location.href);
        url.searchParams.set('per_page', perPage.toString());
        url.searchParams.set('page', '1'); // Reset to page 1
        router.get(url.toString(), {}, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    return (
        <AppLayout
            breadcrumbs={[
                // { title: 'Dashboard', href: dashboard().url },
                { title: 'Users', href: usersRoutes.index().url },
            ]}
        >
            <Head title="Users" />
            
            <div className="flex h-full flex-1 flex-col bg-background text-foreground">
                {/* Header */}
                <div className="flex items-center justify-between p-6 border-b border-border">
                    <UserHeader totalUsers={users.total} />
                    
                    <UsersToolbar
                        searchQuery={searchQuery}
                        onSearch={handleSearch}
                        onApplySearch={handleApplySearch}
                        selectedRole={selectedRole}
                        onRoleChange={handleRoleChange}
                        roles={roles}
                        currentView={currentView}
                        onViewChange={setCurrentView}
                        onCreateUser={handleCreateUser}
                    />
                </div>

                {/* Content */}
                <div className="flex-1 flex flex-col p-6">
                    <UserContentView
                        users={users.data}
                        currentView={currentView}
                        onUserClick={handleUserClick}
                        searchQuery={searchQuery}
                        pagination={{
                            current_page: users.current_page,
                            last_page: users.last_page,
                            per_page: users.per_page,
                            total: users.total,
                            from: (users.current_page - 1) * users.per_page + 1,
                            to: Math.min(users.current_page * users.per_page, users.total)
                        }}
                        onPageChange={handlePageChange}
                        onPerPageChange={handlePerPageChange}
                        currentUserRole={currentUserRole || undefined}
                    />
                </div>
            </div>

            {/* Detail Sheet */}
            <UserDetailSheet
                user={selectedUser}
                isOpen={isDetailSheetOpen}
                onClose={() => setIsDetailSheetOpen(false)}
                onEdit={handleEditUser}
                currentUserRole={currentUserRole || undefined}
            />

            {/* Form Sheet */}
            <UserFormSheet
                user={editingUser}
                isOpen={isFormSheetOpen}
                onClose={() => setIsFormSheetOpen(false)}
                currentUserRole={currentUserRole || undefined}
            />
        </AppLayout>
    );
}
