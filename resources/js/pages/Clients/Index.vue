<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { watchDebounced } from '@vueuse/core';
import { computed, ref } from 'vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { create, destroy, edit, index } from '@/routes/clients';
import { clients as exportClients } from '@/routes/export';
import { paginationLabel } from '@/lib/format';

type Client = {
    id: number;
    name: string;
    company: string | null;
    email: string | null;
    phone: string | null;
    orders_count: number;
};

type Paginated<T> = {
    data: T[];
    links: { url: string | null; label: string; active: boolean }[];
};

const props = defineProps<{
    clients: Paginated<Client>;
    filters: { search?: string; sort?: string; has_orders?: string };
}>();

const page = usePage();
const can = (permission: string) =>
    page.props.auth.permissions.includes(permission);

const search = ref(props.filters.search ?? '');
const sortBy = ref(props.filters.sort || 'created_at');
const hasOrders = ref(props.filters.has_orders || 'all');

const sortOptions = [
    { value: 'created_at', label: 'Новые' },
    { value: '-created_at', label: 'Старые' },
    { value: 'name', label: 'Имя (А-Я)' },
    { value: '-name', label: 'Имя (Я-А)' },
    { value: 'orders_count', label: 'Заказов (больше)' },
    { value: '-orders_count', label: 'Заказов (меньше)' },
];

function applyFilters() {
    router.get(
        index().url,
        {
            search: search.value || undefined,
            sort:
                typeof sortBy.value === 'string' &&
                sortBy.value !== 'created_at'
                    ? sortBy.value
                    : undefined,
            has_orders: hasOrders.value === 'all' ? undefined : hasOrders.value,
        },
        { preserveState: true },
    );
}

const exportQuery = computed(() => ({
    search: search.value || undefined,
    has_orders: hasOrders.value === 'all' ? undefined : hasOrders.value,
}));

watchDebounced(search, applyFilters, { debounce: 400 });

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Клиенты', href: '/clients' }],
    },
});

const deleteTarget = ref<Client | null>(null);

function remove(client: Client) {
    deleteTarget.value = client;
}

function confirmRemove() {
    if (deleteTarget.value) {
        router.delete(destroy(deleteTarget.value.id).url);
    }
    deleteTarget.value = null;
}
</script>

<template>
    <Head title="Клиенты" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4 lg:p-6">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <Heading title="Клиенты" description="Управление базой клиентов" />
            <div class="flex flex-wrap gap-2">
                <Button variant="outline" as-child>
                    <a :href="exportClients({ query: exportQuery }).url"
                        >Экспорт CSV</a
                    >
                </Button>
                <Button v-if="can('clients.create')" as-child>
                    <Link :href="create().url">Добавить клиента</Link>
                </Button>
            </div>
        </div>

        <div class="flex flex-wrap gap-2">
            <Input
                v-model="search"
                placeholder="Поиск по имени, компании или email..."
                class="max-w-sm"
            />
            <Select v-model="hasOrders" @update:model-value="applyFilters">
                <SelectTrigger class="w-44">
                    <SelectValue placeholder="Заказы" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">Все</SelectItem>
                    <SelectItem value="1">С заказами</SelectItem>
                    <SelectItem value="0">Без заказов</SelectItem>
                </SelectContent>
            </Select>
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
                            <th class="px-4 py-3 font-medium">Имя</th>
                            <th class="px-4 py-3 font-medium">Компания</th>
                            <th class="px-4 py-3 font-medium">Email</th>
                            <th class="px-4 py-3 font-medium">Телефон</th>
                            <th class="px-4 py-3 font-medium">Заказы</th>
                            <th class="px-4 py-3 text-right font-medium">
                                Действия
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="client in clients.data"
                            :key="client.id"
                            class="border-t border-border/40 transition-colors hover:bg-muted/50"
                        >
                            <td class="px-4 py-3">{{ client.name }}</td>
                            <td class="px-4 py-3">
                                {{ client.company ?? '—' }}
                            </td>
                            <td class="px-4 py-3">{{ client.email ?? '—' }}</td>
                            <td class="px-4 py-3">{{ client.phone ?? '—' }}</td>
                            <td class="px-4 py-3">{{ client.orders_count }}</td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-2">
                                    <Button
                                        v-if="can('clients.edit')"
                                        variant="outline"
                                        size="sm"
                                        as-child
                                    >
                                        <Link :href="edit(client.id).url"
                                            >Редактировать</Link
                                        >
                                    </Button>
                                    <Button
                                        v-if="can('clients.delete')"
                                        variant="destructive"
                                        size="sm"
                                        @click="remove(client)"
                                    >
                                        Удалить
                                    </Button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="clients.data.length === 0">
                            <td
                                colspan="6"
                                class="px-4 py-8 text-center text-muted-foreground"
                            >
                                Клиенты не найдены.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <ul class="divide-y divide-border/40 md:hidden">
                <li
                    v-for="client in clients.data"
                    :key="client.id"
                    class="space-y-2 p-4"
                >
                    <div class="flex items-center justify-between gap-2">
                        <Link
                            v-if="can('clients.edit')"
                            :href="edit(client.id).url"
                            class="font-display font-medium hover:underline"
                        >
                            {{ client.name }}
                        </Link>
                        <span v-else class="font-display font-medium">
                            {{ client.name }}
                        </span>
                        <span class="text-sm text-muted-foreground">
                            {{ client.orders_count }} зак.
                        </span>
                    </div>
                    <dl class="grid grid-cols-2 gap-x-4 gap-y-1 text-sm">
                        <div>
                            <dt class="text-xs text-muted-foreground">
                                Компания
                            </dt>
                            <dd>{{ client.company ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-muted-foreground">Email</dt>
                            <dd class="break-all">{{ client.email ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-muted-foreground">
                                Телефон
                            </dt>
                            <dd>{{ client.phone ?? '—' }}</dd>
                        </div>
                    </dl>
                    <div class="flex gap-2">
                        <Button
                            v-if="can('clients.edit')"
                            variant="outline"
                            size="sm"
                            class="flex-1"
                            as-child
                        >
                            <Link :href="edit(client.id).url"
                                >Редактировать</Link
                            >
                        </Button>
                        <Button
                            v-if="can('clients.delete')"
                            variant="destructive"
                            size="sm"
                            class="flex-1"
                            @click="remove(client)"
                        >
                            Удалить
                        </Button>
                    </div>
                </li>
                <li
                    v-if="clients.data.length === 0"
                    class="px-4 py-8 text-center text-muted-foreground"
                >
                    Клиенты не найдены.
                </li>
            </ul>
        </div>

        <ConfirmDialog
            :open="deleteTarget !== null"
            :title="`Удалить «${deleteTarget?.name}»?`"
            description="Это действие нельзя отменить."
            confirm-text="Удалить"
            @update:open="(v) => !v && (deleteTarget = null)"
            @confirm="confirmRemove"
        />

        <div v-if="clients.links.length > 3" class="flex flex-wrap gap-1">
            <Button
                v-for="link in clients.links"
                :key="link.label"
                variant="outline"
                size="sm"
                :disabled="!link.url"
                :class="{ 'bg-primary text-primary-foreground': link.active }"
                @click="link.url && router.get(link.url)"
                >{{ paginationLabel(link.label) }}</Button
            >
        </div>
    </div>
</template>
