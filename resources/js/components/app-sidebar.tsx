import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { dashboard, folder, tags } from '@/routes';
import oauth2 from '@/routes/oauth2';
import usersRoutes from '@/routes/users';
import zohoPeopleMapping from '@/routes/zoho-people-mapping';
import employee from '@/routes/employee';
import { type NavItem, type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import { BookOpen, Folder, LayoutGrid, Tags, RefreshCw, Users ,User } from 'lucide-react';
import AppLogo from './app-logo';
import { useEcho } from "@laravel/echo-react";

const mainNavItems: NavItem[] = [
    // {
    //     title: 'Dashboard',
    //     href: dashboard(),
    //     icon: LayoutGrid,
    // },
    {
        title: 'Tài Liệu',
        href: folder(),
        icon: Folder,
    },
    {
        title: 'Tags',
        href: tags(),
        icon: Tags,
    }
];

const footerNavItems: NavItem[] = [
    {
        title: 'Zoho People Mapping',
        href: zohoPeopleMapping.index().url,
        icon: RefreshCw,
    },
    {
        title: 'OAuth2',
        href: oauth2.index().url,
        icon: BookOpen,
    }
];

export function AppSidebar() {
    const { user_role } = usePage<SharedData>().props;
    const isSuperAdmin = user_role === 'superadmin';
    const isAdmin = user_role === 'admin' || user_role === 'superadmin';

    const dynamicMainNavItems = [
        ...mainNavItems,
        ...(isAdmin || isSuperAdmin ? [{
            title: 'Employee',
            href: employee.index().url,
            icon: Users,
        }] : []),
        ...(isSuperAdmin ? [{
            title: 'Users',
            href: usersRoutes.index(),
            icon: User,
        }] : []),
    ];

    const dynamicFooterNavItems = [
        ...(isAdmin ? footerNavItems : []),
    ];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={folder()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={dynamicMainNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={dynamicFooterNavItems} className="mt-auto" />
                {/* <NavUser /> */}
            </SidebarFooter>
        </Sidebar>
    );
}
