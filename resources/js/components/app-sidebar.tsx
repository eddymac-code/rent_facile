import { Link } from '@inertiajs/react';
import { BookOpen, FolderGit2, LayoutGrid, Building2, CreditCard, LifeBuoy, Users, BarChart3 } from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import type { NavItem } from '@/types';
import { useUserType } from "@/hooks/use-user-type";

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
];

const staffItems: NavItem[] = [
    { title: 'Properties', href: '/properties', icon: Building2 },
    { title: 'Tenants', href: '/tenants', icon: Users },
    { title: 'Payments', href: '/payments', icon: CreditCard },
    { title: 'Monthly report', href: '/reports/monthly', icon: BarChart3 },
];

const ticketsItem: NavItem[] = [{ title: 'Tickets', href: '/tickets', icon: LifeBuoy }];

const footerNavItems: NavItem[] = [
    {
        title: 'Repository',
        href: 'https://github.com/laravel/react-starter-kit',
        icon: FolderGit2,
    },
    {
        title: 'Documentation',
        href: 'https://laravel.com/docs/starter-kits#react',
        icon: BookOpen,
    },
];

export function AppSidebar() {
    const userType = useUserType();

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
                {userType !== 'tenant' && <NavMain items={staffItems} /> }
                <NavMain items={ticketsItem} />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
