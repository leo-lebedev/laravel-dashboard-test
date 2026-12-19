<script lang="ts" setup>
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { destroy, edit as editOrder, invoice, update } from '@/routes/orders';
import { store as storePayment } from '@/routes/orders/payments';
import { destroy as destroyPayment } from '@/routes/payments';
import { formatDateTime, formatPrice } from '@/lib/format';
import { orderStatusLabel, orderStatusVariant } from '@/lib/orderStatus';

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
    note: string | null;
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

const props = defineProps<{
    order: Order;
    statuses: string[];
    paymentMethods: string[];
}>();

const page = usePage();
const can = (permission: string) =>
    page.props.auth.permissions.includes(permission);

const statusForm = useForm({
    status: props.order.status,
    notes: props.order.notes ?? '',
});

const statusVariant = orderStatusVariant;

const isTerminal = computed(() =>
    ['completed', 'cancelled'].includes(props.order.status),
);

const paymentMethodLabels: Record<string, string> = {
    cash: 'Наличные',
    card: 'Карта',
    transfer: 'Перевод',
    other: 'Другое',
};

const paymentForm = useForm({
    amount: '',
    method: 'cash',
    paid_at: '',
    note: '',
});

const paidTotal = computed(() =>
    props.order.payments
        .filter((p) => p.status === 'paid')
        .reduce((sum, p) => sum + Number(p.amount), 0),
);

function submitPayment() {
    paymentForm.post(storePayment(props.order.id).url, {
        preserveScroll: true,
        onSuccess: () => paymentForm.reset(),
    });
}

function removePayment(payment: Payment) {
    router.delete(destroyPayment(payment.id).url, { preserveScroll: true });
}

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Заказы', href: '/orders' },
            { title: 'Заказ', href: '#' },
        ],
    },
});

function saveStatus() {
    statusForm.put(update(props.order.id).url);
}

const deleteOpen = ref(false);

function remove() {
    deleteOpen.value = true;
}

function confirmRemove() {
    router.delete(destroy(props.order.id).url);
    deleteOpen.value = false;
}
</script>

<template>
    <Head :title="`Заказ #${order.id}`" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4 lg:p-6">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <Heading
                :description="`Создан ${formatDateTime(order.created_at)}`"
                :title="`Заказ #${order.id}`"
            />
            <div class="flex flex-wrap gap-2">
                <Button variant="outline" as-child>
                    <Link :href="invoice(order.id).url">Инвойс</Link>
                </Button>
                <Button
                    v-if="
                        can('orders.edit') &&
                        !['completed', 'cancelled'].includes(order.status)
                    "
                    variant="outline"
                    as-child
                >
                    <Link :href="editOrder(order.id).url"
                        >Изменить позиции</Link
                    >
                </Button>
                <Button
                    v-if="can('orders.delete')"
                    variant="destructive"
                    @click="remove"
                >
                    Удалить заказ
                </Button>
            </div>
        </div>

        <div class="grid gap-4 lg:grid-cols-3">
            <Card class="lg:col-span-2">
                <CardHeader>
                    <CardTitle>Позиции</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="text-left text-muted-foreground">
                                <tr>
                                    <th class="pb-2 font-medium">Товар</th>
                                    <th class="pb-2 font-medium">Артикул</th>
                                    <th class="pb-2 font-medium">Кол-во</th>
                                    <th class="pb-2 font-medium">Цена</th>
                                    <th class="pb-2 text-right font-medium">
                                        Сумма
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="item in order.items"
                                    :key="item.id"
                                    class="border-t border-border/40 transition-colors hover:bg-muted/50"
                                >
                                    <td class="py-2">
                                        {{ item.product?.name ?? '—' }}
                                    </td>
                                    <td class="py-2 font-mono text-xs">
                                        {{ item.product?.sku ?? '—' }}
                                    </td>
                                    <td class="py-2">{{ item.quantity }}</td>
                                    <td class="py-2">
                                        {{ formatPrice(item.price) }}
                                    </td>
                                    <td class="py-2 text-right">
                                        {{
                                            formatPrice(
                                                Number(item.price) *
                                                    item.quantity,
                                            )
                                        }}
                                    </td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="border-t font-semibold">
                                    <td class="py-2 text-right" colspan="4">
                                        Итого
                                    </td>
                                    <td class="py-2 text-right">
                                        {{ formatPrice(order.total) }}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </CardContent>
            </Card>

            <div class="space-y-4">
                <Card>
                    <CardHeader>
                        <CardTitle>Клиент</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-1 text-sm">
                        <div class="font-medium">
                            {{ order.client?.name ?? '—' }}
                        </div>
                        <div class="text-muted-foreground">
                            {{ order.client?.company ?? '' }}
                        </div>
                        <div class="text-muted-foreground">
                            {{ order.client?.email ?? '' }}
                        </div>
                        <div class="text-muted-foreground">
                            {{ order.client?.phone ?? '' }}
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Детали</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <div class="flex items-center gap-2">
                            <span class="text-sm text-muted-foreground"
                                >Статус:</span
                            >
                            <Badge
                                :variant="
                                    statusVariant[order.status] ?? 'secondary'
                                "
                            >
                                {{ orderStatusLabel(order.status) }}
                            </Badge>
                        </div>
                        <div class="text-sm text-muted-foreground">
                            Менеджер: {{ order.user?.name ?? '—' }}
                        </div>
                        <div
                            v-if="order.notes"
                            class="text-sm text-muted-foreground"
                        >
                            {{ order.notes }}
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>
                            Оплаты
                            <span
                                class="ml-2 text-sm font-normal text-muted-foreground"
                            >
                                {{ formatPrice(paidTotal) }} из
                                {{ formatPrice(order.total) }}
                            </span>
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <div
                            v-for="payment in order.payments"
                            :key="payment.id"
                            class="flex items-center justify-between gap-2 text-sm"
                        >
                            <div class="min-w-0">
                                <div class="font-medium">
                                    {{ formatPrice(payment.amount) }}
                                    <span class="text-muted-foreground">
                                        ·
                                        {{
                                            paymentMethodLabels[
                                                payment.method
                                            ] ?? payment.method
                                        }}
                                    </span>
                                </div>
                                <div class="text-xs text-muted-foreground">
                                    {{
                                        payment.paid_at
                                            ? formatDateTime(payment.paid_at)
                                            : '—'
                                    }}
                                    <span v-if="payment.note">
                                        · {{ payment.note }}</span
                                    >
                                </div>
                            </div>
                            <Button
                                v-if="can('orders.edit') && !isTerminal"
                                variant="ghost"
                                size="sm"
                                class="shrink-0 text-destructive"
                                @click="removePayment(payment)"
                            >
                                ✕
                            </Button>
                        </div>
                        <p
                            v-if="order.payments.length === 0"
                            class="text-sm text-muted-foreground"
                        >
                            Платежей пока нет.
                        </p>

                        <form
                            v-if="can('orders.edit') && !isTerminal"
                            class="space-y-2 border-t border-border/40 pt-3"
                            @submit.prevent="submitPayment"
                        >
                            <div class="grid grid-cols-2 gap-2">
                                <div class="grid gap-1">
                                    <Label class="text-xs">Сумма</Label>
                                    <Input
                                        v-model="paymentForm.amount"
                                        type="number"
                                        step="0.01"
                                        min="0.01"
                                        placeholder="0.00"
                                        required
                                    />
                                </div>
                                <div class="grid gap-1">
                                    <Label class="text-xs">Способ</Label>
                                    <Select v-model="paymentForm.method">
                                        <SelectTrigger>
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem
                                                v-for="m in paymentMethods"
                                                :key="m"
                                                :value="m"
                                            >
                                                {{
                                                    paymentMethodLabels[m] ?? m
                                                }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>
                            </div>
                            <div class="grid gap-1">
                                <Label class="text-xs">Дата оплаты</Label>
                                <Input
                                    v-model="paymentForm.paid_at"
                                    type="date"
                                />
                            </div>
                            <div class="grid gap-1">
                                <Label class="text-xs">Комментарий</Label>
                                <Input
                                    v-model="paymentForm.note"
                                    placeholder="Необязательно"
                                />
                            </div>
                            <Button
                                type="submit"
                                size="sm"
                                class="w-full"
                                :disabled="paymentForm.processing"
                            >
                                Добавить платёж
                            </Button>
                        </form>
                    </CardContent>
                </Card>

                <Card v-if="can('orders.edit') && !isTerminal">
                    <CardHeader>
                        <CardTitle>Обновить</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <div class="grid gap-2">
                            <Label>Статус</Label>
                            <Select
                                v-model="statusForm.status"
                                :disabled="isTerminal"
                            >
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="s in statuses"
                                        :key="s"
                                        :value="s"
                                    >
                                        {{ orderStatusLabel(s) }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <div class="grid gap-2">
                            <Label for="notes">Примечания</Label>
                            <Input
                                id="notes"
                                v-model="statusForm.notes"
                                :disabled="isTerminal"
                            />
                        </div>
                        <Button
                            :disabled="statusForm.processing || isTerminal"
                            class="w-full"
                            @click="saveStatus"
                        >
                            Сохранить изменения
                        </Button>
                    </CardContent>
                </Card>
            </div>
        </div>

        <ConfirmDialog
            v-model:open="deleteOpen"
            :title="`Удалить заказ #${order.id}?`"
            description="Остаток на складе будет восстановлен. Это действие нельзя отменить."
            confirm-text="Удалить заказ"
            @confirm="confirmRemove"
        />
    </div>
</template>
