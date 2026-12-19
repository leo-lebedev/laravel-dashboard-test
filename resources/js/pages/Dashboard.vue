<script lang="ts" setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import {
    Package,
    ShoppingCart,
    TriangleAlert,
    UserCog,
    Users,
    Wallet,
} from '@lucide/vue';
import { dashboard } from '@/routes';
import { index as clientsIndex } from '@/routes/clients';
import { index as ordersIndex, show as showOrder } from '@/routes/orders';
import { index as productsIndex, edit as editProduct } from '@/routes/products';
import { index as reportsIndex } from '@/routes/reports';
import { index as usersIndex } from '@/routes/users';
import { formatDateTime, formatPrice } from '@/lib/format';
import { orderStatusLabel } from '@/lib/orderStatus';

type Stats = {
    products: number;
    clients: number;
    orders: number;
    users: number;
    revenue: number;
    low_stock: number;
};

type RecentOrder = {
    id: number;
    status: string;
    total: string;
    created_at: string;
    client: { id: number; name: string } | null;
};

type LowStockProduct = {
    id: number;
    name: string;
    sku: string;
    stock: number;
};

const props = defineProps<{
    stats: Stats;
    recentOrders: RecentOrder[];
    ordersByStatus: Record<string, number>;
    lowStockProducts: LowStockProduct[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Дашборд', href: dashboard().url }],
    },
});

const glass =
    'rounded-2xl border border-border/50 bg-card/60 backdrop-blur-xl shadow-lg shadow-black/5 dark:shadow-black/40';

const today = computed(() =>
    new Date().toLocaleDateString('ru-RU', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }),
);

const kpis = computed(() => [
    {
        label: 'Товары',
        value: props.stats.products,
        icon: Package,
        chip: 'from-sky-400/20 to-blue-500/20 text-sky-500 dark:text-sky-300',
        href: productsIndex().url,
        permission: 'products.view',
    },
    {
        label: 'Клиенты',
        value: props.stats.clients,
        icon: Users,
        chip: 'from-violet-400/20 to-purple-500/20 text-violet-500 dark:text-violet-300',
        href: clientsIndex().url,
        permission: 'clients.view',
    },
    {
        label: 'Заказы',
        value: props.stats.orders,
        icon: ShoppingCart,
        chip: 'from-amber-400/20 to-orange-500/20 text-amber-500 dark:text-amber-300',
        href: ordersIndex().url,
        permission: 'orders.view',
    },
    {
        label: 'Пользователи',
        value: props.stats.users,
        icon: UserCog,
        chip: 'from-emerald-400/20 to-teal-500/20 text-emerald-500 dark:text-emerald-300',
        href: usersIndex().url,
        permission: 'users.view',
    },
]);

const STATUS_BAR_COLORS: Record<string, string> = {
    pending: 'bg-chart-4',
    processing: 'bg-chart-1',
    shipped: 'bg-chart-3',
    completed: 'bg-chart-2',
    cancelled: 'bg-chart-5',
};

const statusSegments = computed(() => {
    const total = Object.values(props.ordersByStatus).reduce(
        (sum, count) => sum + count,
        0,
    );

    return Object.entries(props.ordersByStatus).map(([status, count]) => ({
        status,
        count,
        pct: total > 0 ? (count / total) * 100 : 0,
    }));
});

const statusTotal = computed(() =>
    Object.values(props.ordersByStatus).reduce((sum, count) => sum + count, 0),
);

const hasLowStockProducts = computed(() => props.lowStockProducts.length > 0);

const hasMoreLowStockProducts = computed(
    () => props.stats.low_stock > props.lowStockProducts.length,
);

const lowStockRemaining = computed(
    () => props.stats.low_stock - props.lowStockProducts.length,
);

const lowStockCardBorderClass = computed(() =>
    props.stats.low_stock > 0
        ? 'border-amber-400/30 dark:border-amber-300/30'
        : '',
);

const lowStockIconClass = computed(() =>
    props.stats.low_stock > 0
        ? 'bg-gradient-to-br from-amber-400/20 to-orange-500/20 text-amber-500 dark:text-amber-300'
        : 'bg-muted text-muted-foreground',
);

const lowStockValueClass = computed(() =>
    props.stats.low_stock > 0
        ? 'text-amber-500 dark:text-amber-300'
        : 'text-foreground',
);

function statusBarColor(status: string): string {
    return STATUS_BAR_COLORS[status] ?? 'bg-muted-foreground';
}

function orderStatusBadgeClass(status: string): string {
    if (status === 'completed') {
        return 'border-emerald-400/30 bg-emerald-400/10 text-emerald-600 dark:text-emerald-300';
    }
    if (status === 'cancelled') {
        return 'border-red-400/30 bg-red-400/10 text-red-600 dark:text-red-300';
    }
    return 'border-border bg-muted/60 text-muted-foreground';
}

const page = usePage();
const permissions = computed(() => page.props.auth.permissions as string[]);
const can = (permission: string) => permissions.value.includes(permission);

const canViewOrders = computed(() => can('orders.view'));

const ordersByStatusUrl = (status: string) =>
    ordersIndex({ query: { status } }).url;
</script>

<template>
    <Head title="Дашборд" />

    <div class="relative flex h-full flex-1 flex-col gap-6 p-4 lg:p-6">
        <!-- Ambient glow -->
        <div
            class="pointer-events-none absolute -top-32 left-1/4 h-72 w-72 rounded-full bg-cyan-500/10 blur-3xl dark:bg-cyan-400/15"
        />
        <div
            class="pointer-events-none absolute top-40 right-0 h-80 w-80 rounded-full bg-violet-500/10 blur-3xl dark:bg-violet-400/15"
        />

        <!-- Header -->
        <header
            class="relative flex animate-in flex-wrap items-end justify-between gap-3 duration-700 fill-mode-both fade-in slide-in-from-bottom-2"
        >
            <div>
                <p
                    class="text-xs font-medium tracking-[0.2em] text-muted-foreground uppercase"
                >
                    ERP · Обзор
                </p>
                <h1
                    class="font-display text-3xl font-semibold tracking-tight sm:text-4xl"
                >
                    Дашборд
                </h1>
            </div>
            <p class="text-sm text-muted-foreground">{{ today }}</p>
        </header>

        <!-- Revenue + low stock -->
        <div class="relative grid gap-4 lg:grid-cols-3">
            <section
                :class="[
                    glass,
                    'relative animate-in overflow-hidden p-6 duration-700 fill-mode-both fade-in slide-in-from-bottom-4 lg:col-span-2',
                ]"
                style="animation-delay: 100ms"
            >
                <div
                    class="pointer-events-none absolute -top-16 -right-16 h-48 w-48 rounded-full bg-emerald-400/10 blur-3xl"
                />
                <div class="flex items-center gap-3">
                    <div
                        class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-400/20 to-teal-500/20 text-emerald-500 dark:text-emerald-300"
                    >
                        <Wallet class="h-5 w-5" />
                    </div>
                    <span
                        class="text-sm font-medium tracking-wide text-muted-foreground uppercase"
                    >
                        Выручка · завершённые заказы
                    </span>
                    <Link
                        v-if="can('reports.view')"
                        :href="reportsIndex().url"
                        class="ml-auto text-xs text-muted-foreground transition-colors hover:text-foreground"
                    >
                        Отчёты →
                    </Link>
                </div>
                <p
                    class="mt-4 bg-gradient-to-r from-emerald-400 via-teal-300 to-cyan-300 bg-clip-text font-display text-4xl font-semibold text-transparent sm:text-5xl"
                >
                    {{ formatPrice(stats.revenue) }}
                </p>
            </section>

            <section
                :class="[
                    glass,
                    'relative animate-in overflow-hidden p-6 duration-700 fill-mode-both fade-in slide-in-from-bottom-4',
                    lowStockCardBorderClass,
                ]"
                style="animation-delay: 175ms"
            >
                <div class="flex items-center gap-3">
                    <div
                        :class="[
                            'flex h-10 w-10 items-center justify-center rounded-xl',
                            lowStockIconClass,
                        ]"
                    >
                        <TriangleAlert class="h-5 w-5" />
                    </div>
                    <span
                        class="text-sm font-medium tracking-wide text-muted-foreground uppercase"
                    >
                        Мало на складе
                    </span>
                    <Link
                        v-if="can('products.view')"
                        :href="productsIndex().url"
                        class="ml-auto text-xs text-muted-foreground transition-colors hover:text-foreground"
                    >
                        Товары →
                    </Link>
                </div>
                <p
                    :class="[
                        'mt-4 font-display text-4xl font-semibold sm:text-5xl',
                        lowStockValueClass,
                    ]"
                >
                    {{ stats.low_stock }}
                </p>
                <ul v-if="hasLowStockProducts" class="mt-4 space-y-2">
                    <li
                        v-for="product in lowStockProducts"
                        :key="product.id"
                        class="flex items-center gap-2 text-sm"
                    >
                        <Link
                            :href="editProduct(product.id).url"
                            class="min-w-0 flex-1 truncate font-medium hover:underline"
                        >
                            {{ product.name }}
                        </Link>
                        <span
                            class="shrink-0 font-mono text-xs text-muted-foreground"
                        >
                            {{ product.sku }}
                        </span>
                        <span
                            class="shrink-0 rounded-full bg-amber-400/15 px-2 py-0.5 text-xs font-semibold text-amber-600 dark:text-amber-300"
                        >
                            {{ product.stock }} шт.
                        </span>
                    </li>
                    <li
                        v-if="hasMoreLowStockProducts"
                        class="text-xs text-muted-foreground"
                    >
                        и ещё {{ lowStockRemaining }}…
                    </li>
                </ul>
                <p v-else class="mt-1 text-xs text-muted-foreground">
                    товаров с остатком ≤ 5 шт.
                </p>
            </section>
        </div>

        <!-- KPI cards -->
        <div class="relative grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <section
                v-for="(kpi, i) in kpis"
                :key="kpi.label"
                :class="[
                    glass,
                    'group relative animate-in overflow-hidden p-5 transition-transform duration-300 duration-700 fill-mode-both fade-in slide-in-from-bottom-4 hover:-translate-y-1',
                ]"
                :style="{ animationDelay: `${200 + i * 75}ms` }"
            >
                <div
                    class="pointer-events-none absolute -top-10 -right-10 h-28 w-28 rounded-full bg-gradient-to-br opacity-0 blur-2xl transition-opacity duration-500 group-hover:opacity-100"
                    :class="kpi.chip"
                />
                <div class="flex items-center justify-between">
                    <span
                        class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                    >
                        {{ kpi.label }}
                    </span>
                    <div
                        class="flex h-9 w-9 items-center justify-center rounded-lg bg-gradient-to-br"
                        :class="kpi.chip"
                    >
                        <component :is="kpi.icon" class="h-4 w-4" />
                    </div>
                </div>
                <p class="mt-3 font-display text-3xl font-semibold">
                    {{ kpi.value }}
                </p>
                <Link
                    v-if="can(kpi.permission)"
                    :href="kpi.href"
                    class="absolute inset-0 z-10 rounded-2xl"
                    :aria-label="`Перейти: ${kpi.label}`"
                />
            </section>
        </div>

        <!-- Status distribution + recent orders -->
        <div class="relative grid gap-4 lg:grid-cols-5">
            <section
                :class="[
                    glass,
                    'animate-in p-6 duration-700 fill-mode-both fade-in slide-in-from-bottom-4 lg:col-span-2',
                ]"
                style="animation-delay: 500ms"
            >
                <h2 class="text-sm font-semibold tracking-wide uppercase">
                    Заказы по статусам
                </h2>

                <div
                    v-if="statusTotal > 0"
                    class="mt-5 flex h-3 w-full overflow-hidden rounded-full bg-muted"
                >
                    <component
                        :is="canViewOrders ? Link : 'div'"
                        v-for="seg in statusSegments"
                        :key="seg.status"
                        :href="
                            canViewOrders
                                ? ordersByStatusUrl(seg.status)
                                : undefined
                        "
                        :class="[
                            statusBarColor(seg.status),
                            'block h-full transition-all duration-700',
                        ]"
                        :style="{ width: `${seg.pct}%` }"
                        :title="`${orderStatusLabel(seg.status)}: ${seg.count}`"
                    />
                </div>

                <div class="mt-5 space-y-2.5">
                    <component
                        :is="canViewOrders ? Link : 'div'"
                        v-for="seg in statusSegments"
                        :key="seg.status"
                        :href="
                            canViewOrders
                                ? ordersByStatusUrl(seg.status)
                                : undefined
                        "
                        class="flex items-center gap-3 rounded-lg px-2 py-1.5 text-sm transition-colors hover:bg-muted/50"
                    >
                        <span
                            class="h-2.5 w-2.5 shrink-0 rounded-full"
                            :class="statusBarColor(seg.status)"
                        />
                        <span class="flex-1 text-muted-foreground">
                            {{ orderStatusLabel(seg.status) }}
                        </span>
                        <span class="font-display font-medium">
                            {{ seg.count }}
                        </span>
                    </component>
                    <p
                        v-if="statusTotal === 0"
                        class="text-sm text-muted-foreground"
                    >
                        Заказов пока нет.
                    </p>
                </div>
            </section>

            <section
                :class="[
                    glass,
                    'animate-in overflow-hidden p-0 duration-700 fill-mode-both fade-in slide-in-from-bottom-4 lg:col-span-3',
                ]"
                style="animation-delay: 600ms"
            >
                <div class="flex items-center justify-between px-6 pt-6 pb-4">
                    <h2 class="text-sm font-semibold tracking-wide uppercase">
                        Последние заказы
                    </h2>
                    <Link
                        :href="ordersIndex().url"
                        class="text-xs text-muted-foreground transition-colors hover:text-foreground"
                    >
                        Все заказы →
                    </Link>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <tbody>
                            <tr
                                v-for="order in recentOrders"
                                :key="order.id"
                                class="border-t border-border/40 transition-colors hover:bg-muted/50"
                            >
                                <td class="px-6 py-3">
                                    <Link
                                        :href="showOrder(order.id).url"
                                        class="font-display font-medium hover:underline"
                                    >
                                        #{{ order.id }}
                                    </Link>
                                </td>
                                <td class="px-4 py-3 text-muted-foreground">
                                    {{ order.client?.name ?? '—' }}
                                </td>
                                <td class="px-4 py-3">
                                    <span
                                        class="inline-flex items-center justify-center rounded-full border px-2.5 py-0.5 text-center text-xs font-medium"
                                        :class="
                                            orderStatusBadgeClass(order.status)
                                        "
                                    >
                                        {{ orderStatusLabel(order.status) }}
                                    </span>
                                </td>
                                <td class="px-6 py-3 text-right">
                                    <span class="font-medium">
                                        {{ formatPrice(order.total) }}
                                    </span>
                                    <span
                                        class="block text-xs text-muted-foreground"
                                    >
                                        {{ formatDateTime(order.created_at) }}
                                    </span>
                                </td>
                            </tr>
                            <tr v-if="recentOrders.length === 0">
                                <td
                                    class="px-6 py-8 text-center text-muted-foreground"
                                >
                                    Заказов пока нет.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</template>
