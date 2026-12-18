<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    BarChart3,
    LayoutGrid,
    Package,
    ShoppingCart,
    UserCog,
    Users,
} from '@lucide/vue';
import AppLogo from '@/components/AppLogo.vue';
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
import { dashboard } from '@/routes';
import { index as clientsIndex } from '@/routes/clients';
import { index as ordersIndex } from '@/routes/orders';
import { index as productsIndex } from '@/routes/products';
import { index as usersIndex } from '@/routes/users';
import { index as reportsIndex } from '@/routes/reports';
import type { NavItem } from '@/types';

const page = usePage();
const permissions = page.props.auth.permissions as string[];
const can = (permission: string) => permissions.includes(permission);

const allNavItems: (NavItem & { permission: string })[] = [
    {
        title: 'Дашборд',
        href: dashboard(),
        icon: LayoutGrid,
        permission: 'dashboard.view',
    },
    {
        title: 'Товары',
        href: productsIndex(),
        icon: Package,
        permission: 'products.view',
    },
    {
        title: 'Клиенты',
        href: clientsIndex(),
        icon: Users,
        permission: 'clients.view',
    },
    {
        title: 'Заказы',
        href: ordersIndex(),
        icon: ShoppingCart,
        permission: 'orders.view',
    },
    {
        title: 'Пользователи',
        href: usersIndex(),
        icon: UserCog,
        permission: 'users.view',
    },
    {
        title: 'Отчёты',
        href: reportsIndex(),
        icon: BarChart3,
        permission: 'reports.view',
    },
];

const mainNavItems: NavItem[] = allNavItems
    .filter((item) => can(item.permission))
    .map(({ permission: _permission, ...item }) => item);
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
