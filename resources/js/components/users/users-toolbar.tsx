import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { ViewToggle, ViewType } from '@/components/view-toggle';
import { Search, Plus } from 'lucide-react';
import { useEffect, useState } from 'react';
import { router } from '@inertiajs/react';

interface UsersToolbarProps {
    searchQuery: string;
    onSearch: (query: string) => void;
    onApplySearch: () => void;
    selectedRole: string;
    onRoleChange: (role: string) => void;
    roles: Record<string, string>;
    currentView: ViewType;
    onViewChange: (view: ViewType) => void;
    onCreateUser: () => void;
}

export function UsersToolbar({
    searchQuery,
    onSearch,
    onApplySearch,
    selectedRole,
    onRoleChange,
    roles,
    currentView,
    onViewChange,
    onCreateUser
}: UsersToolbarProps) {
    return (
        <div className="flex items-center justify-between space-x-4">
            <div className="flex items-center space-x-4 flex-1">
                <div className="relative max-w-sm">
                    <Search className="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        placeholder="Search users..."
                        value={searchQuery}
                        onChange={(e) => onSearch(e.target.value)}
                        onKeyDown={(e) => {
                            if (e.key === 'Enter') {
                                onApplySearch();
                            }
                        }}
                        className="pl-10"
                    />
                </div>
                
                <Select value={selectedRole} onValueChange={onRoleChange}>
                    <SelectTrigger className="w-40">
                        <SelectValue placeholder="All roles" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">All roles</SelectItem>
                        {Object.entries(roles).map(([value, label]) => (
                            <SelectItem key={value} value={value}>
                                {label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>

                <Button onClick={onApplySearch} size="sm">
                    Search
                </Button>
            </div>

            <div className="flex items-center space-x-2">
                <ViewToggle currentView={currentView} onViewChange={onViewChange} />
                <Button onClick={onCreateUser}>
                    <Plus className="mr-2 h-4 w-4" />
                    Add User
                </Button>
            </div>
        </div>
    );
}
