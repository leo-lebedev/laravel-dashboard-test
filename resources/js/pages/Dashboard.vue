<script lang="ts" setup>
import { Head, Link } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { dashboard } from '@/routes';
import { show as showOrder } from '@/routes/orders';
import { formatPrice } from '@/lib/format';
import { orderStatusLabel, orderStatusVariant } from '@/lib/orderStatus';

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

defineProps<{
    stats: Stats;
    recentOrders: RecentOrder[];
    ordersByStatus: Record<string, number>;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Дашборд', href: dashboard().url }],
    },
});

const statusVariant = orderStatusVariant;
</script>

<template>
    <Head title="Дашборд" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <Heading description="Обзор ERP-системы" title="Дашборд" />

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
            <Card>
                <CardHeader class="pb-2">
                    <CardTitle class="text-sm text-muted-foreground"
                        >Товары
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">{{ stats.products }}</div>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-2">
                    <CardTitle class="text-sm text-muted-foreground"
                        >Клиенты
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">{{ stats.clients }}</div>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-2">
                    <CardTitle class="text-sm text-muted-foreground"
                        >Заказы
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">{{ stats.orders }}</div>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-2">
                    <CardTitle class="text-sm text-muted-foreground"
                        >Пользователи
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">{{ stats.users }}</div>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-2">
                    <CardTitle class="text-sm text-muted-foreground"
                        >Выручка
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">
                        {{ formatPrice(stats.revenue) }}
                    </div>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-2">
                    <CardTitle class="text-sm text-muted-foreground"
                        >Мало на складе
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <div
                        :class="{ 'text-destructive': stats.low_stock > 0 }"
                        class="text-2xl font-bold"
                    >
                        {{ stats.low_stock }}
                    </div>
                </CardContent>
            </Card>
        </div>

        <div class="grid gap-4 lg:grid-cols-2">
            <Card>
                <CardHeader>
                    <CardTitle>Последние заказы</CardTitle>
                </CardHeader>
                <CardContent>
                    <table class="w-full text-sm">
                        <tbody>
                            <tr
                                v-for="order in recentOrders"
                                :key="order.id"
                                class="border-t"
                            >
                                <td class="py-2">
                                    <Link
                                        :href="showOrder(order.id).url"
                                        class="font-medium hover:underline"
                                    >
                                        #{{ order.id }}
                                    </Link>
                                </td>
                                <td class="py-2">
                                    {{ order.client?.name ?? '—' }}
                                </td>
                                <td class="py-2">
                                    <Badge
                                        :variant="
                                            statusVariant[order.status] ??
                                            'secondary'
                                        "
                                    >
                                        {{ orderStatusLabel(order.status) }}
                                    </Badge>
                                </td>
                                <td class="py-2 text-right">
                                    {{ formatPrice(order.total) }}
                                </td>
                            </tr>
                            <tr v-if="recentOrders.length === 0">
                                <td
                                    class="py-4 text-center text-muted-foreground"
                                >
                                    Заказов пока нет.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Заказы по статусам</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="space-y-2">
                        <div
                            v-for="(count, status) in ordersByStatus"
                            :key="status"
                            class="flex items-center justify-between text-sm"
                        >
                            <Badge
                                :variant="
                                    statusVariant[String(status)] ?? 'secondary'
                                "
                            >
                                {{ orderStatusLabel(String(status)) }}
                            </Badge>
                            <span class="font-medium">{{ count }}</span>
                        </div>
                        <div
                            v-if="Object.keys(ordersByStatus).length === 0"
                            class="text-sm text-muted-foreground"
                        >
                            Заказов пока нет.
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>
    </div>
</template>
