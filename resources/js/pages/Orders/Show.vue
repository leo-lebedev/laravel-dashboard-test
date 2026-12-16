<script lang="ts" setup>
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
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
import { destroy, update } from '@/routes/orders';
import { formatDateTime } from '@/lib/format';

type OrderItem = {
    id: number;
    quantity: number;
    price: string;
    product: { id: number; name: string; sku: string } | null;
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
};

const props = defineProps<{
    order: Order;
    statuses: string[];
}>();

const page = usePage();
const can = (permission: string) =>
    page.props.auth.permissions.includes(permission);

const statusForm = useForm({
    status: props.order.status,
    notes: props.order.notes ?? '',
});

const statusVariant: Record<
    string,
    'default' | 'secondary' | 'destructive' | 'outline'
> = {
    pending: 'secondary',
    processing: 'default',
    shipped: 'default',
    completed: 'outline',
    cancelled: 'destructive',
};

const statusLabels: Record<string, string> = {
    pending: 'Ожидает',
    processing: 'В обработке',
    shipped: 'Отправлен',
    completed: 'Завершён',
    cancelled: 'Отменён',
};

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

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <div class="flex items-center justify-between">
            <Heading
                :description="`Создан ${formatDateTime(order.created_at)}`"
                :title="`Заказ #${order.id}`"
            />
            <Button
                v-if="can('orders.delete')"
                variant="destructive"
                @click="remove"
            >
                Удалить заказ
            </Button>
        </div>

        <div class="grid gap-4 lg:grid-cols-3">
            <Card class="lg:col-span-2">
                <CardHeader>
                    <CardTitle>Позиции</CardTitle>
                </CardHeader>
                <CardContent>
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
                                class="border-t"
                            >
                                <td class="py-2">
                                    {{ item.product?.name ?? '—' }}
                                </td>
                                <td class="py-2 font-mono text-xs">
                                    {{ item.product?.sku ?? '—' }}
                                </td>
                                <td class="py-2">{{ item.quantity }}</td>
                                <td class="py-2">{{ item.price }}</td>
                                <td class="py-2 text-right">
                                    {{
                                        (
                                            Number(item.price) * item.quantity
                                        ).toFixed(2)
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
                                    {{ order.total }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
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
                                {{ statusLabels[order.status] || order.status }}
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

                <Card v-if="can('orders.edit')">
                    <CardHeader>
                        <CardTitle>Обновить</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <div class="grid gap-2">
                            <Label>Статус</Label>
                            <Select v-model="statusForm.status">
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="s in statuses"
                                        :key="s"
                                        :value="s"
                                    >
                                        {{ statusLabels[s] || s }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <div class="grid gap-2">
                            <Label for="notes">Примечания</Label>
                            <Input id="notes" v-model="statusForm.notes" />
                        </div>
                        <Button
                            :disabled="statusForm.processing"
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
