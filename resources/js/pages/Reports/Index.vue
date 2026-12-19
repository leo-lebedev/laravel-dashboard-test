<script lang="ts" setup>
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import Heading from '@/components/Heading.vue';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { index as reportsIndex } from '@/routes/reports';
import { formatPrice } from '@/lib/format';

type MonthRevenue = {
    month: string;
    label: string;
    total: number;
};

type TopProduct = {
    id: number;
    name: string;
    qty: number;
    revenue: number;
};

type TopClient = {
    id: number;
    name: string;
    orders_count: number;
    revenue: number;
};

const props = defineProps<{
    revenueByMonth: MonthRevenue[];
    topProducts: TopProduct[];
    topClients: TopClient[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Отчёты', href: reportsIndex().url }],
    },
});

const glass =
    'rounded-2xl border border-border/50 bg-card/60 backdrop-blur-xl shadow-lg shadow-black/5 dark:shadow-black/40';

const maxRevenue = computed(() =>
    Math.max(...props.revenueByMonth.map((m) => m.total), 1),
);

const totalYear = computed(() =>
    props.revenueByMonth.reduce((sum, m) => sum + m.total, 0),
);
</script>

<template>
    <Head title="Отчёты" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4 lg:p-6">
        <Heading
            title="Отчёты"
            description="Выручка и ключевые показатели за последние 12 месяцев"
        />

        <div class="grid gap-4 lg:grid-cols-3">
            <!-- Revenue chart -->
            <Card :class="['lg:col-span-2', glass]">
                <CardHeader class="flex-row items-baseline justify-between">
                    <CardTitle>Выручка по месяцам</CardTitle>
                    <span class="text-sm text-muted-foreground">
                        Итого:
                        <span class="font-semibold text-foreground">{{
                            formatPrice(totalYear)
                        }}</span>
                    </span>
                </CardHeader>
                <CardContent>
                    <div
                        v-if="revenueByMonth.every((m) => m.total === 0)"
                        class="flex h-48 items-center justify-center text-sm text-muted-foreground"
                    >
                        Нет завершённых заказов за период.
                    </div>
                    <div v-else class="flex h-48 items-end gap-1.5">
                        <div
                            v-for="m in revenueByMonth"
                            :key="m.month"
                            class="group flex h-full flex-1 flex-col items-center justify-end gap-1"
                        >
                            <span
                                class="text-[10px] text-muted-foreground opacity-0 transition-opacity group-hover:opacity-100"
                            >
                                {{ formatPrice(m.total) }}
                            </span>
                            <div
                                class="w-full rounded-t-md bg-gradient-to-t from-cyan-500/60 to-violet-400/80 transition-all duration-300 group-hover:from-cyan-400 group-hover:to-violet-300"
                                :style="{
                                    height: `${Math.max((m.total / maxRevenue) * 100, m.total > 0 ? 3 : 0)}%`,
                                }"
                            />
                            <span
                                class="truncate text-[10px] text-muted-foreground"
                                :title="m.label"
                            >
                                {{ m.label }}
                            </span>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- Top clients -->
            <Card :class="glass">
                <CardHeader>
                    <CardTitle>Топ клиентов</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="space-y-3">
                        <div
                            v-for="(client, i) in topClients"
                            :key="client.id"
                            class="flex items-center gap-3"
                        >
                            <span
                                class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-cyan-400/20 to-violet-500/20 text-xs font-bold text-cyan-600 dark:text-cyan-300"
                            >
                                {{ i + 1 }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="truncate text-sm font-medium">
                                    {{ client.name }}
                                </div>
                                <div class="text-xs text-muted-foreground">
                                    {{ client.orders_count }} заказов
                                </div>
                            </div>
                            <span class="text-sm font-semibold">
                                {{ formatPrice(client.revenue) }}
                            </span>
                        </div>
                        <p
                            v-if="topClients.length === 0"
                            class="text-sm text-muted-foreground"
                        >
                            Нет данных.
                        </p>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Top products -->
        <Card :class="glass">
            <CardHeader>
                <CardTitle>Топ товаров по выручке</CardTitle>
            </CardHeader>
            <CardContent>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="text-left text-muted-foreground">
                            <tr>
                                <th class="pb-2 font-medium">#</th>
                                <th class="pb-2 font-medium">Товар</th>
                                <th class="pb-2 font-medium">Продано</th>
                                <th class="pb-2 text-right font-medium">
                                    Выручка
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="(product, i) in topProducts"
                                :key="product.id"
                                class="border-t border-border/40 transition-colors hover:bg-muted/50"
                            >
                                <td class="py-2.5 text-muted-foreground">
                                    {{ i + 1 }}
                                </td>
                                <td class="py-2.5 font-medium">
                                    {{ product.name }}
                                </td>
                                <td class="py-2.5 text-muted-foreground">
                                    {{ product.qty }} шт.
                                </td>
                                <td class="py-2.5 text-right font-semibold">
                                    {{ formatPrice(product.revenue) }}
                                </td>
                            </tr>
                            <tr v-if="topProducts.length === 0">
                                <td
                                    colspan="4"
                                    class="py-6 text-center text-muted-foreground"
                                >
                                    Нет данных.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
