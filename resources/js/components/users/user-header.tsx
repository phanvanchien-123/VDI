import Heading from '@/components/heading';

interface UserHeaderProps {
    totalUsers: number;
}

export function UserHeader({ totalUsers }: UserHeaderProps) {
    return (
        <Heading 
            title="Users" 
            description={`Manage system users and their roles (${totalUsers} users)`} 
        />
    );
}
