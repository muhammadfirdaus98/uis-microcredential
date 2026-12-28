import { Link, usePage } from '@inertiajs/react';
import { Award, GraduationCap, Search, ShieldCheck } from 'lucide-react';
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
import { index as certificates } from '@/routes/certificates';
import { index as courses } from '@/routes/courses';
import { dashboard as adminPanel } from '@/routes/filament/admin/pages';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'My courses',
        href: dashboard(),
        icon: GraduationCap,
    },
    {
        title: 'My certificates',
        href: certificates(),
        icon: Award,
    },
    {
        title: 'Browse courses',
        href: courses(),
        icon: Search,
    },
];

const staffNavItems: NavItem[] = [
    {
        title: 'Admin panel',
        href: adminPanel(),
        icon: ShieldCheck,
    },
];

export function AppSidebar() {
    const { auth } = usePage().props;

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
            </SidebarContent>

            <SidebarFooter>
                {auth.user.role !== 'student' && (
                    <NavFooter items={staffNavItems} className="mt-auto" />
                )}
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
