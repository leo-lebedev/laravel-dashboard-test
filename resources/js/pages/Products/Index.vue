<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { watchDebounced } from '@vueuse/core';
import { computed, ref } from 'vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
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
import { create, destroy, edit, index } from '@/routes/products';
import { products as exportProducts } from '@/routes/export';
import { formatPrice, paginationLabel } from '@/lib/format';

type Product = {
    id: number;
    name: string;
    sku: string;
    price: string;
    stock: number;
    is_active: boolean;
};

type Paginated<T> = {
    data: T[];
    links: { url: string | null; label: string; active: boolean }[];
};

const props = defineProps<{
    products: Paginated<Product>;
    filters: {
        search?: string;
        sort?: string;
        active?: string;
        min_stock?: string;
    };
}>();

const page = usePage();
const can = (permission: string) =>
    page.props.auth.permissions.includes(permission);

const search = ref(props.filters.search ?? '');
const sortBy = ref(props.filters.sort || 'created_at');
const active = ref(props.filters.active || 'all');
const minStock = ref(props.filters.min_stock ?? '');

const sortOptions = [
    { value: 'created_at', label: 'Новые' },
    { value: '-created_at', label: 'Старые' },
    { value: 'name', label: 'Название (А-Я)' },
    { value: '-name', label: 'Название (Я-А)' },
    { value: 'price', label: 'Цена (дороже)' },
    { value: '-price', label: 'Цена (дешевле)' },
    { value: 'stock', label: 'Остаток (меньше)' },
    { value: '-stock', label: 'Остаток (больше)' },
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
            active: active.value === 'all' ? undefined : active.value,
            min_stock: minStock.value || undefined,
        },
        { preserveState: true },
    );
}

const exportQuery = computed(() => ({
    search: search.value || undefined,
    active: active.value === 'all' ? undefined : active.value,
    min_stock: minStock.value || undefined,
}));

watchDebounced(search, applyFilters, { debounce: 400 });

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Товары', href: '/products' }],
    },
});

const deleteTarget = ref<Product | null>(null);

function remove(product: Product) {
    deleteTarget.value = product;
}

function confirmRemove() {
    if (deleteTarget.value) {
        router.delete(destroy(deleteTarget.value.id).url);
    }
    deleteTarget.value = null;
}
</script>

<template>
    <Head title="Товары" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4 lg:p-6">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <Heading
                title="Товары"
                description="Управление каталогом товаров"
            />
            <div class="flex flex-wrap gap-2">
                <Button variant="outline" as-child>
                    <a :href="exportProducts({ query: exportQuery }).url"
                        >Экспорт CSV</a
                    >
                </Button>
                <Button v-if="can('products.create')" as-child>
                    <Link :href="create().url">Добавить товар</Link>
                </Button>
            </div>
        </div>

        <div class="flex flex-wrap gap-2">
            <Input
                v-model="search"
                placeholder="Поиск по названию или SKU..."
                class="max-w-sm"
            />
            <Select v-model="active" @update:model-value="applyFilters">
                <SelectTrigger class="w-36">
                    <SelectValue placeholder="Активность" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">Все</SelectItem>
                    <SelectItem value="1">Активные</SelectItem>
                    <SelectItem value="0">Неактивные</SelectItem>
                </SelectContent>
            </Select>
            <Input
                v-model="minStock"
                type="number"
                min="0"
                placeholder="Остаток от…"
                class="w-32"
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
                            <th class="px-4 py-3 font-medium">Название</th>
                            <th class="px-4 py-3 font-medium">SKU</th>
                            <th class="px-4 py-3 font-medium">Цена</th>
                            <th class="px-4 py-3 font-medium">Остаток</th>
                            <th class="px-4 py-3 font-medium">Статус</th>
                            <th class="px-4 py-3 text-right font-medium">
                                Действия
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="product in products.data"
                            :key="product.id"
                            class="border-t border-border/40 transition-colors hover:bg-muted/50"
                        >
                            <td class="px-4 py-3">{{ product.name }}</td>
                            <td class="px-4 py-3 font-mono text-xs">
                                {{ product.sku }}
                            </td>
                            <td class="px-4 py-3">
                                {{ formatPrice(product.price) }}
                            </td>
                            <td class="px-4 py-3">
                                <Badge
                                    :variant="
                                        product.stock <= 5
                                            ? 'destructive'
                                            : 'secondary'
                                    "
                                >
                                    {{ product.stock }}
                                </Badge>
                            </td>
                            <td class="px-4 py-3">
                                <Badge
                                    :variant="
                                        product.is_active
                                            ? 'default'
                                            : 'outline'
                                    "
                                >
                                    {{
                                        product.is_active
                                            ? 'Активен'
                                            : 'Неактивен'
                                    }}
                                </Badge>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-2">
                                    <Button
                                        v-if="can('products.edit')"
                                        variant="outline"
                                        size="sm"
                                        as-child
                                    >
                                        <Link :href="edit(product.id).url"
                                            >Редактировать</Link
                                        >
                                    </Button>
                                    <Button
                                        v-if="can('products.delete')"
                                        variant="destructive"
                                        size="sm"
                                        @click="remove(product)"
                                    >
                                        Удалить
                                    </Button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="products.data.length === 0">
                            <td
                                colspan="6"
                                class="px-4 py-8 text-center text-muted-foreground"
                            >
                                Товары не найдены.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <ul class="divide-y divide-border/40 md:hidden">
                <li
                    v-for="product in products.data"
                    :key="product.id"
                    class="space-y-2 p-4"
                >
                    <div class="flex items-center justify-between gap-2">
                        <Link
                            v-if="can('products.edit')"
                            :href="edit(product.id).url"
                            class="font-display font-medium hover:underline"
                        >
                            {{ product.name }}
                        </Link>
                        <span v-else class="font-display font-medium">
                            {{ product.name }}
                        </span>
                        <Badge
                            :variant="product.is_active ? 'default' : 'outline'"
                        >
                            {{ product.is_active ? 'Активен' : 'Неактивен' }}
                        </Badge>
                    </div>
                    <dl class="grid grid-cols-2 gap-x-4 gap-y-1 text-sm">
                        <div>
                            <dt class="text-xs text-muted-foreground">SKU</dt>
                            <dd class="font-mono text-xs">{{ product.sku }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-muted-foreground">Цена</dt>
                            <dd class="font-medium">
                                {{ formatPrice(product.price) }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-muted-foreground">
                                Остаток
                            </dt>
                            <dd>
                                <Badge
                                    :variant="
                                        product.stock <= 5
                                            ? 'destructive'
                                            : 'secondary'
                                    "
                                >
                                    {{ product.stock }}
                                </Badge>
                            </dd>
                        </div>
                    </dl>
                    <div class="flex gap-2">
                        <Button
                            v-if="can('products.edit')"
                            variant="outline"
                            size="sm"
                            class="flex-1"
                            as-child
                        >
                            <Link :href="edit(product.id).url"
                                >Редактировать</Link
                            >
                        </Button>
                        <Button
                            v-if="can('products.delete')"
                            variant="destructive"
                            size="sm"
                            class="flex-1"
                            @click="remove(product)"
                        >
                            Удалить
                        </Button>
                    </div>
                </li>
                <li
                    v-if="products.data.length === 0"
                    class="px-4 py-8 text-center text-muted-foreground"
                >
                    Товары не найдены.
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

        <div v-if="products.links.length > 3" class="flex flex-wrap gap-1">
            <Button
                v-for="link in products.links"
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
