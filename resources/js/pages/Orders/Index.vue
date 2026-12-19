<script lang="ts" setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { watchDebounced } from '@vueuse/core';
import { computed, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { create, index, show } from '@/routes/orders';
import { orders as exportOrders } from '@/routes/export';
import { formatDate, formatPrice, paginationLabel } from '@/lib/format';
import { orderStatusLabel, orderStatusVariant } from '@/lib/orderStatus';

type Order = {
    id: number;
    status: string;
    total: string;
    created_at: string;
    client: { id: number; name: string; company: string | null } | null;
    user: { id: number; name: string } | null;
};

type Paginated<T> = {
    data: T[];
    links: { url: string | null; label: string; active: boolean }[];
};

const props = defineProps<{
    orders: Paginated<Order>;
    statuses: string[];
    filters: {
        search?: string;
        status?: string;
        user_id?: string;
        date_from?: string;
        date_to?: string;
        sort?: string;
    };
    managers: { id: number; name: string }[];
}>();

const page = usePage();
const can = (permission: string) =>
    page.props.auth.permissions.includes(permission);

const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status || 'all');
const dateFrom = ref(props.filters.date_from ?? '');
const dateTo = ref(props.filters.date_to ?? '');
const sortBy = ref(props.filters.sort || 'created_at');
const managerId = ref(props.filters.user_id || 'all');

const sortOptions = [
    { value: 'created_at', label: 'Дата (новые)' },
    { value: '-created_at', label: 'Дата (старые)' },
    { value: 'total', label: 'Сумма (по убыв.)' },
    { value: '-total', label: 'Сумма (по возр.)' },
    { value: 'id', label: 'ID' },
];

const statusVariant = orderStatusVariant;

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Заказы', href: '/orders' }],
    },
});

function applyFilters() {
    router.get(
        index().url,
        {
            search: search.value || undefined,
            status: status.value === 'all' ? undefined : status.value,
            date_from: dateFrom.value || undefined,
            date_to: dateTo.value || undefined,
            user_id: managerId.value === 'all' ? undefined : managerId.value,
            sort:
                typeof sortBy.value === 'string' &&
                sortBy.value !== 'created_at'
                    ? sortBy.value
                    : undefined,
        },
        { preserveState: true },
    );
}

const exportQuery = computed(() => ({
    search: search.value || undefined,
    status: status.value === 'all' ? undefined : status.value,
    user_id: managerId.value === 'all' ? undefined : managerId.value,
    date_from: dateFrom.value || undefined,
    date_to: dateTo.value || undefined,
}));

watchDebounced(search, applyFilters, { debounce: 400 });
</script>

<template>
    <Head title="Заказы" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4 lg:p-6">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <Heading
                description="Управление заказами клиентов"
                title="Заказы"
            />
            <div class="flex flex-wrap gap-2">
                <Button v-if="can('orders.create')" as-child>
                    <Link :href="create().url">Новый заказ</Link>
                </Button>
                <Button variant="outline" as-child>
                    <a :href="exportOrders({ query: exportQuery }).url"
                        >Экспорт CSV</a
                    >
                </Button>
            </div>
        </div>

        <div class="flex flex-wrap gap-2">
            <Input
                v-model="search"
                class="max-w-sm"
                placeholder="Поиск по клиенту..."
            />
            <Select v-model="status" @update:model-value="applyFilters">
                <SelectTrigger class="w-40">
                    <SelectValue placeholder="Все статусы" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">Все статусы</SelectItem>
                    <SelectItem v-for="s in statuses" :key="s" :value="s">
                        {{ orderStatusLabel(s) }}
                    </SelectItem>
                </SelectContent>
            </Select>
            <Select v-model="managerId" @update:model-value="applyFilters">
                <SelectTrigger class="w-44">
                    <SelectValue placeholder="Все менеджеры" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">Все менеджеры</SelectItem>
                    <SelectItem
                        v-for="m in managers"
                        :key="m.id"
                        :value="String(m.id)"
                    >
                        {{ m.name }}
                    </SelectItem>
                </SelectContent>
            </Select>
            <Input
                v-model="dateFrom"
                type="date"
                class="w-40"
                @change="applyFilters"
            />
            <Input
                v-model="dateTo"
                type="date"
                class="w-40"
                @change="applyFilters"
            />
            <Select v-model="sortBy" @update:model-value="applyFilters">
                <SelectTrigger class="w-44">
                    <SelectValue placeholder="Сортировка" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem
                        v-for="option in sortOptions"
                        :key="option.value"
                        :value="option.value"
                    >
                        {{ option.label }}
                    </SelectItem>
                </SelectContent>
            </Select>
        </div>

        <div
            class="overflow-hidden rounded-2xl border border-border/50 bg-card/70 shadow-lg shadow-black/5 backdrop-blur-md dark:shadow-black/30"
        >
            <div class="hidden md:block">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left">
                        <tr>
                            <th class="px-4 py-3 font-medium">#</th>
                            <th class="px-4 py-3 font-medium">Клиент</th>
                            <th class="px-4 py-3 font-medium">Менеджер</th>
                            <th class="px-4 py-3 font-medium">Статус</th>
                            <th class="px-4 py-3 font-medium">Сумма</th>
                            <th class="px-4 py-3 font-medium">Дата</th>
                            <th class="px-4 py-3 text-right font-medium">
                                Действия
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="order in orders.data"
                            :key="order.id"
                            class="border-t border-border/40 transition-colors hover:bg-muted/50"
                        >
                            <td class="px-4 py-3 font-mono text-xs">
                                #{{ order.id }}
                            </td>
                            <td class="px-4 py-3">
                                {{ order.client?.name ?? '—' }}
                            </td>
                            <td class="px-4 py-3">
                                {{ order.user?.name ?? '—' }}
                            </td>
                            <td class="px-4 py-3">
                                <Badge
                                    :variant="
                                        statusVariant[order.status] ??
                                        'secondary'
                                    "
                                >
                                    {{ orderStatusLabel(order.status) }}
                                </Badge>
                            </td>
                            <td class="px-4 py-3">
                                {{ formatPrice(order.total) }}
                            </td>
                            <td class="px-4 py-3">
                                {{ formatDate(order.created_at) }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <Button as-child size="sm" variant="outline">
                                    <Link :href="show(order.id).url"
                                        >Просмотр</Link
                                    >
                                </Button>
                            </td>
                        </tr>
                        <tr v-if="orders.data.length === 0">
                            <td
                                class="px-4 py-8 text-center text-muted-foreground"
                                colspan="7"
                            >
                                Заказы не найдены.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <ul class="divide-y divide-border/40 md:hidden">
                <li
                    v-for="order in orders.data"
                    :key="order.id"
                    class="space-y-2 p-4"
                >
                    <div class="flex items-center justify-between gap-2">
                        <Link
                            :href="show(order.id).url"
                            class="font-display font-medium hover:underline"
                        >
                            #{{ order.id }}
                        </Link>
                        <Badge
                            :variant="
                                statusVariant[order.status] ?? 'secondary'
                            "
                        >
                            {{ orderStatusLabel(order.status) }}
                        </Badge>
                    </div>
                    <dl class="grid grid-cols-2 gap-x-4 gap-y-1 text-sm">
                        <div>
                            <dt class="text-xs text-muted-foreground">
                                Клиент
                            </dt>
                            <dd>{{ order.client?.name ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-muted-foreground">
                                Менеджер
                            </dt>
                            <dd>{{ order.user?.name ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-muted-foreground">Сумма</dt>
                            <dd class="font-medium">
                                {{ formatPrice(order.total) }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-muted-foreground">Дата</dt>
                            <dd>{{ formatDate(order.created_at) }}</dd>
                        </div>
                    </dl>
                    <Button as-child size="sm" variant="outline" class="w-full">
                        <Link :href="show(order.id).url">Просмотр</Link>
                    </Button>
                </li>
                <li
                    v-if="orders.data.length === 0"
                    class="px-4 py-8 text-center text-muted-foreground"
                >
                    Заказы не найдены.
                </li>
            </ul>
        </div>

        <div v-if="orders.links.length > 3" class="flex flex-wrap gap-1">
            <Button
                v-for="link in orders.links"
                :key="link.label"
                :class="{ 'bg-primary text-primary-foreground': link.active }"
                :disabled="!link.url"
                size="sm"
                variant="outline"
                @click="link.url && router.get(link.url)"
                >{{ paginationLabel(link.label) }}
            </Button>
        </div>
    </div>
</template>
