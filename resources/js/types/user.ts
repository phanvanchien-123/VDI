export interface UserData {
    id: number;
    name: string;
    email: string;
    role: string | null;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
}

export interface UserFormData {
    name: string;
    email: string;
    role: string | null;
    password?: string;
    password_confirmation?: string;
}

export interface UsersPageProps {
    users: {
        data: UserData[];
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
        links: Array<{
            url: string | null;
            label: string;
            active: boolean;
        }>;
    };
    filters: {
        search?: string;
        role?: string;
    };
    roles: Record<string, string>;
}

export interface UserViewMode {
    mode: 'grid' | 'list';
}
