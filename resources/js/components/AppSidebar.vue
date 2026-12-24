<script setup lang="ts">
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';

import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';

import { Link, usePage } from '@inertiajs/vue3';

import {
    ArrowRightLeft,
    Banknote,
    Bell,
    BookMarked,
    BriefcaseConveyorBelt,
    Calculator,
    ClipboardList,
    ContactRound,
    DatabaseZap,
    FileSignature,
    FileText,
    Folder,
    HandCoins,
    LayoutGrid,
    NotebookTabs,
    Package,
    Settings,
    Shield,
    Ticket,
    User,
    UserCheck,
    UserCog,
    Users,
} from 'lucide-vue-next';

import type { AppPageProps } from '@/types';
import type { LucideIcon } from 'lucide-vue-next';
import AppLogo from './AppLogo.vue';

const page = usePage<AppPageProps>();

const user = page.props?.auth?.user ?? null;

// Types

export interface NavItem {
    title: string;
    href?: string;
    routeName?: string;
    icon?: LucideIcon;
    isActive?: boolean;
    children?: NavItem[];
    roles?: string[];
}

// Member Navigation

const memberNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: route('dashboard'),
        routeName: 'dashboard',
        icon: LayoutGrid,
    },

    {
        title: 'Accounts',
        href: route('my-accounts'),
        routeName: 'my-accounts',
        icon: NotebookTabs,
    },

    {
        title: 'Loans',
        icon: BriefcaseConveyorBelt,
        children: [
            {
                title: 'My Loans',
                href: route('my-loans'),
                routeName: 'my-loans',
                icon: FileText,
            },

            {
                title: 'Loan Calculator',
                href: route('loan-calculator.index'),
                routeName: 'loan-calculator.index',
                icon: Calculator,
            },

            {
                title: 'My Guarantees',
                href: route('my-guarantees'),
                routeName: 'my-guarantees',
                icon: Shield,
            },

            {
                title: 'Loan Application',
                href: route('loans.create'),
                routeName: 'loans.create',
                icon: FileSignature,
            },
        ],
    },

    {
        title: 'Transactions',
        href: route('my-transactions'),
        routeName: 'my-transactions',
        icon: ArrowRightLeft,
    },

    {
        title: 'Dividends',
        href: route('my-dividends'),
        routeName: 'my-dividends',
        icon: HandCoins,
    },

    {
        title: 'My Profile',
        href: route('member.profile'),
        routeName: 'member.profile',
        icon: User,
    },
];

const ALL = ['admin', 'management', 'accountant', 'loan_officer'];
const FINANCE = ['admin', 'management', 'accountant'];
const ADMIN_MANAGEMENT = ['admin', 'management'];

const staffNavItems: NavItem[] = [
    { title: 'Dashboard', href: route('dashboard'), routeName: 'dashboard', icon: LayoutGrid, roles: ALL },

    {
        title: 'Members',
        icon: Users,
        roles: ALL,
        children: [
            {
                title: 'Members Overview',
                href: route('members.index'),
                routeName: 'members.index',
                icon: ContactRound,
                roles: ALL,
            },
            {
                title: 'Member Approval',
                href: route('members.pending'),
                routeName: 'members.pending',
                icon: UserCheck,
                roles: ADMIN_MANAGEMENT,
            },
        ],
    },

    {
        title: 'Loans',
        icon: BriefcaseConveyorBelt,
        roles: ALL,
        children: [
            {
                title: 'Loans Overview',
                href: route('loans.index'),
                routeName: 'loans.index',
                icon: FileText,
                roles: ALL,
            },
            {
                title: 'Loan Application',
                href: route('loans.create'),
                routeName: 'loans.create',
                icon: FileSignature,
                roles: ['admin', 'loan_officer'],
            },
            {
                title: 'Loan Products',
                href: route('loan-products.index'),
                routeName: 'loan-products.index',
                icon: Package,
                roles: ADMIN_MANAGEMENT,
            },
            {
                title: 'Loan Guarantors',
                href: route('loans.all-guarantors'),
                routeName: 'loans.all-guarantors',
                icon: Shield,
                roles: ALL,
            },
            {
                title: 'Loan Calculator',
                href: route('loan-calculator.index'),
                routeName: 'loan-calculator.index',
                icon: Calculator,
                roles: ALL,
            },
        ],
    },

    {
        title: 'Loan Migration',
        icon: DatabaseZap,
        roles: ['admin', 'loan_officer', 'accountant'],
        children: [
            {
                title: 'Migration Dashboard',
                href: route('loan-migration.index'),
                routeName: 'loan-migration.index',
                icon: LayoutGrid,
            },
            {
                title: 'New Migration Batch',
                href: route('loan-migration.create'),
                routeName: 'loan-migration.create',
                icon: FileSignature,
            },
        ],
    },

    {
        title: 'Accounts',
        href: route('accounts.index'),
        routeName: 'accounts.index',
        icon: NotebookTabs,
        roles: FINANCE,
    },
    {
        title: 'Transactions',
        href: route('transactions.index'),
        routeName: 'transactions.index',
        icon: ArrowRightLeft,
        roles: ALL,
    },

    {
        title: 'Dividends',
        icon: HandCoins,
        roles: FINANCE,
        children: [
            { title: 'All Dividends', href: route('dividends.index'), routeName: 'dividends.index', icon: HandCoins },
            {
                title: 'History',
                href: route('dividends.analytics.history'),
                routeName: 'dividends.analytics.history',
                icon: FileText,
            },
            {
                title: 'Projections',
                href: route('dividends.analytics.projections'),
                routeName: 'dividends.analytics.projections',
                icon: Calculator,
            },
        ],
    },

    { title: 'Budgets', href: route('budgets.index'), routeName: 'budgets.index', icon: ClipboardList, roles: FINANCE },

    {
        title: 'Vouchers',
        icon: Ticket,
        roles: FINANCE,
        children: [
            { title: 'All Vouchers', href: route('vouchers.index'), routeName: 'vouchers.index', icon: Ticket },
            {
                title: 'Pending',
                href: route('vouchers.reports.pending'),
                routeName: 'vouchers.reports.pending',
                icon: FileText,
            },
            {
                title: 'Approved',
                href: route('vouchers.reports.approved'),
                routeName: 'vouchers.reports.approved',
                icon: FileText,
            },
            { title: 'Paid', href: route('vouchers.reports.paid'), routeName: 'vouchers.reports.paid', icon: FileText },
        ],
    },

    {
        title: 'Finance',
        icon: Banknote,
        roles: FINANCE,
        children: [
            {
                title: 'Chart of Accounts',
                href: route('chart-of-accounts.index'),
                routeName: 'chart-of-accounts.index',
                icon: BookMarked,
            },
        ],
    },

    {
        title: 'Schedule',
        href: route('schedule.index'),
        routeName: 'schedule.index',
        icon: ClipboardList,
        roles: ['admin', 'accountant'],
    },

    {
        title: 'System Users',
        icon: UserCog,
        roles: ['admin'],
        children: [
            { title: 'All Users', href: route('system-users.index'), routeName: 'system-users.index', icon: Users },
            {
                title: 'Roles & Permissions',
                href: route('system-users.roles'),
                routeName: 'system-users.roles',
                icon: Shield,
            },
        ],
    },

    {
        title: 'Reports',
        icon: FileText,
        roles: ALL,
        children: [
            {
                title: 'Reports Dashboard',
                href: route('reports.index'),
                routeName: 'reports.index',
                icon: FileText,
                roles: ALL,
            },
            {
                title: 'Financial Reports',
                href: route('reports.financial.index'),
                routeName: 'reports.financial.index',
                icon: Calculator,
                roles: FINANCE,
            },
            {
                title: 'Monthly Report Packs',
                href: route('reports.generated.index'),
                routeName: 'reports.generated.index',
                icon: Folder,
                roles: FINANCE,
            },
            {
                title: 'Member Reports',
                href: route('reports.membersReport.index'),
                routeName: 'reports.membersReport.index',
                icon: Users,
                roles: FINANCE,
            },
            {
                title: 'Loan Reports',
                href: route('reports.loansReport.index'),
                routeName: 'reports.loansReport.index',
                icon: BriefcaseConveyorBelt,
                roles: ALL,
            },
            {
                title: 'Transaction Reports',
                href: route('reports.transactionsReport.index'),
                routeName: 'reports.transactionsReport.index',
                icon: ArrowRightLeft,
                roles: ALL,
            },
            {
                title: 'Regulatory Reports',
                href: route('reports.regulatoryReport.index'),
                routeName: 'reports.regulatoryReport.index',
                icon: Shield,
                roles: ADMIN_MANAGEMENT,
            },
            {
                title: 'Custom Reports',
                href: route('reports.custom.builder'),
                routeName: 'reports.custom.builder',
                icon: Folder,
                roles: ADMIN_MANAGEMENT,
            },
        ],
    },

    {
        title: 'Notifications',
        href: route('notifications.index'),
        routeName: 'notifications.index',
        icon: Bell,
        roles: ALL,
    },
    {
        title: 'System Settings',
        href: route('admin.settings.index'),
        routeName: 'admin.settings.index',
        icon: Settings,
        roles: ['admin'],
    },
];

const userRole: string | null = user?.role ?? null;

// Keeps the entries a role may open and drops parents left with no visible children.
function visibleFor(items: NavItem[], role: string | null): NavItem[] {
    return items
        .filter((item) => !item.roles || (role !== null && item.roles.includes(role)))
        .map((item) => (item.children ? { ...item, children: visibleFor(item.children, role) } : item))
        .filter((item) => !item.children || item.children.length > 0);
}

const navigationItems = ALL.includes(userRole ?? '') ? visibleFor(staffNavItems, userRole) : memberNavItems;

const footerNavItems: NavItem[] = [];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="route('dashboard')">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>
        <SidebarContent>
            <NavMain :items="navigationItems" />
        </SidebarContent>
        <SidebarFooter>
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>

    <slot />
</template>
