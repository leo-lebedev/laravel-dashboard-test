<script lang="ts" setup>
import { Head } from '@inertiajs/vue3';
import { Printer } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { formatDateTime, formatPrice } from '@/lib/format';
import { orderStatusLabel } from '@/lib/orderStatus';

type OrderItem = {
    id: number;
    quantity: number;
    price: string;
    product: { id: number; name: string; sku: string } | null;
};

type Payment = {
    id: number;
    amount: string;
    method: string;
    status: string;
    paid_at: string | null;
};

type Order = {
    id: number;
    status: string;
    total: string;
    notes: string | null;
    created_at: string;
    client: {
        id: number;
        name: string;
        company: string | null;
        email: string | null;
        phone: string | null;
    } | null;
    user: { id: number; name: string } | null;
    items: OrderItem[];
    payments: Payment[];
};

const props = defineProps<{ order: Order }>();

const paidTotal = props.order.payments
    .filter((p) => p.status === 'paid')
    .reduce((sum, p) => sum + Number(p.amount), 0);

const methodLabels: Record<string, string> = {
    cash: 'Наличные',
    card: 'Карта',
    transfer: 'Перевод',
    other: 'Другое',
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Заказы', href: '/orders' },
            { title: 'Инвойс', href: '#' },
        ],
    },
});

function print() {
    window.print();
}
</script>

<template>
    <Head :title="`Инвойс #${order.id}`" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4 lg:p-6">
        <div class="no-print flex items-center justify-between">
            <h1 class="font-display text-2xl font-semibold">
                Инвойс #{{ order.id }}
            </h1>
            <Button class="no-print" @click="print">
                <Printer class="mr-2 h-4 w-4" /> Печать / PDF
            </Button>
        </div>

        <div
            class="mx-auto w-full max-w-3xl rounded-xl border border-border/60 bg-white p-10 text-neutral-900 shadow-sm dark:bg-neutral-900 dark:text-neutral-100 print:border-0 print:shadow-none"
        >
            <div
                class="flex items-start justify-between border-b border-neutral-200 pb-6 dark:border-neutral-700"
            >
                <div>
                    <h2 class="text-xl font-bold">ERP Dashboard</h2>
                    <p class="text-sm text-neutral-500">Счёт на оплату</p>
                </div>
                <div class="text-right text-sm">
                    <p class="font-semibold">Заказ #{{ order.id }}</p>
                    <p class="text-neutral-500">
                        {{ formatDateTime(order.created_at) }}
                    </p>
                    <p class="mt-1">
                        Статус:
                        <strong>{{ orderStatusLabel(order.status) }}</strong>
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-6 py-6 text-sm">
                <div>
                    <p class="mb-1 font-semibold text-neutral-500 uppercase">
                        Клиент
                    </p>
                    <p class="font-medium">{{ order.client?.name ?? '—' }}</p>
                    <p v-if="order.client?.company">
                        {{ order.client.company }}
                    </p>
                    <p v-if="order.client?.email">{{ order.client.email }}</p>
                    <p v-if="order.client?.phone">{{ order.client.phone }}</p>
                </div>
                <div class="text-right">
                    <p class="mb-1 font-semibold text-neutral-500 uppercase">
                        Менеджер
                    </p>
                    <p class="font-medium">{{ order.user?.name ?? '—' }}</p>
                </div>
            </div>

            <table class="w-full text-sm">
                <thead>
                    <tr
                        class="border-b border-neutral-200 text-left dark:border-neutral-700"
                    >
                        <th class="py-2 font-medium">Товар</th>
                        <th class="py-2 font-medium">Артикул</th>
                        <th class="py-2 text-right font-medium">Кол-во</th>
                        <th class="py-2 text-right font-medium">Цена</th>
                        <th class="py-2 text-right font-medium">Сумма</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="item in order.items"
                        :key="item.id"
                        class="border-b border-neutral-100 dark:border-neutral-800"
                    >
                        <td class="py-2.5">{{ item.product?.name ?? '—' }}</td>
                        <td class="py-2.5 font-mono text-xs">
                            {{ item.product?.sku ?? '—' }}
                        </td>
                        <td class="py-2.5 text-right">{{ item.quantity }}</td>
                        <td class="py-2.5 text-right">
                            {{ formatPrice(item.price) }}
                        </td>
                        <td class="py-2.5 text-right font-medium">
                            {{
                                formatPrice(Number(item.price) * item.quantity)
                            }}
                        </td>
                    </tr>
                </tbody>
            </table>

            <div class="mt-6 flex justify-end">
                <div class="w-64 space-y-1.5 text-sm">
                    <div class="flex justify-between">
                        <span class="text-neutral-500">Итого</span>
                        <span class="font-semibold">
                            {{ formatPrice(order.total) }}
                        </span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-neutral-500">Оплачено</span>
                        <span>{{ formatPrice(paidTotal) }}</span>
                    </div>
                    <div
                        class="flex justify-between border-t border-neutral-200 pt-1.5 dark:border-neutral-700"
                    >
                        <span class="font-semibold">Остаток</span>
                        <span class="font-bold">
                            {{ formatPrice(Number(order.total) - paidTotal) }}
                        </span>
                    </div>
                </div>
            </div>

            <div v-if="order.payments.length > 0" class="mt-8">
                <p class="mb-2 font-semibold text-neutral-500 uppercase">
                    Платежи
                </p>
                <table class="w-full text-sm">
                    <tbody>
                        <tr
                            v-for="payment in order.payments"
                            :key="payment.id"
                            class="border-b border-neutral-100 dark:border-neutral-800"
                        >
                            <td class="py-2">
                                {{
                                    payment.paid_at
                                        ? formatDateTime(payment.paid_at)
                                        : '—'
                                }}
                            </td>
                            <td class="py-2">
                                {{
                                    methodLabels[payment.method] ??
                                    payment.method
                                }}
                            </td>
                            <td class="py-2 text-right font-medium">
                                {{ formatPrice(payment.amount) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <p v-if="order.notes" class="mt-8 text-sm text-neutral-500">
                {{ order.notes }}
            </p>

            <p class="mt-10 text-center text-xs text-neutral-400">
                Спасибо за заказ! Документ сформирован автоматически.
            </p>
        </div>
    </div>
</template>
