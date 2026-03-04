import { ContentView } from '@/components/views/content-view';
import { UserData } from '@/types/user';
import { ViewType } from '@/components/view-toggle';
import { UserGridItem } from './user-grid-item';
import { UserListItem } from './user-list-item';

interface UserContentViewProps {
    users: UserData[];
    currentView: ViewType;
    onUserClick: (user: UserData) => void;
    searchQuery?: string;
    pagination?: {
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
        from: number;
        to: number;
    };
    onPageChange?: (page: number) => void;
    onPerPageChange?: (perPage: number) => void;
    currentUserRole?: string;
}

export function UserContentView({
    users,
    currentView,
    onUserClick,
    searchQuery = '',
    pagination,
    onPageChange,
    onPerPageChange,
    currentUserRole
}: UserContentViewProps) {
    return (
        <ContentView
            items={users}
            currentView={currentView}
            onItemClick={onUserClick}
            searchQuery={searchQuery}
            pagination={pagination}
            onPageChange={onPageChange}
            onPerPageChange={onPerPageChange}
            emptyState={
                <div className="flex flex-col items-center justify-center py-12 text-center">
                    <div className="mx-auto max-w-md">
                        <h3 className="text-lg font-medium text-muted-foreground">
                            {searchQuery ? 'No users found' : 'No users yet'}
                        </h3>
                        <p className="mt-2 text-sm text-muted-foreground">
                            {searchQuery 
                                ? 'Try adjusting your search or filter criteria.'
                                : 'Get started by creating your first user.'
                            }
                        </p>
                    </div>
                </div>
            }
            renderGridItem={(user, index) => (
                <UserGridItem
                    key={user.id}
                    user={user}
                    onClick={() => onUserClick(user)}
                    currentUserRole={currentUserRole}
                />
            )}
            renderListItem={(user, index) => (
                <UserListItem
                    key={user.id}
                    user={user}
                    onClick={() => onUserClick(user)}
                    currentUserRole={currentUserRole}
                />
            )}
        />
    );
}
