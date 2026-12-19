<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { index, store } from '@/routes/orders';
import { update as updateItems } from '@/routes/orders/items';
import { formatPrice } from '@/lib/format';
import { orderStatusLabel } from '@/lib/orderStatus';

type Client = { id: number; name: string; company: string | null };
type Product = {
    id: number;
    name: string;
    sku: string;
    price: string;
    stock: number;
};

type OrderItem = {
    product_id: number;
    quantity: number;
    price: string;
};

type Order = {
    id: number;
    client_id: number;
    client: { id: number; name: string } | null;
    items: OrderItem[];
};

const props = defineProps<{
    order: Order | null;
    clients: Client[];
    products: Product[];
    statuses: string[];
}>();

const isEdit = !!props.order;

const form = useForm({
    client_id: props.order ? String(props.order.client_id) : '',
    status: 'pending',
    notes: '',
    items: (props.order?.items.length
        ? props.order.items.map((i) => ({
              product_id: String(i.product_id),
              quantity: i.quantity,
          }))
        : [{ product_id: '', quantity: 1 }]) as {
        product_id: string;
        quantity: number;
    }[],
});

const productMap = computed(
    () => new Map(props.products.map((p) => [String(p.id), p])),
);

const estimatedTotal = computed(() =>
    form.items.reduce((sum, item) => {
        const product = productMap.value.get(String(item.product_id));
        return sum + (product ? Number(product.price) * item.quantity : 0);
    }, 0),
);

const pageTitle = computed(() =>
    isEdit ? `Заказ #${props.order?.id} — позиции` : 'Новый заказ',
);

const headingTitle = computed(() =>
    isEdit ? `Позиции заказа #${props.order?.id}` : 'Новый заказ',
);

const pageDescription = computed(() =>
    isEdit
        ? 'Изменить состав заказа. Остатки будут пересчитаны.'
        : 'Создать заказ для клиента',
);

const submitLabel = computed(() =>
    isEdit ? 'Сохранить позиции' : 'Создать заказ',
);

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Заказы', href: '/orders' },
            { title: 'Заказ', href: '#' },
        ],
    },
});

function clientLabel(client: Client): string {
    return client.company ? `${client.name} (${client.company})` : client.name;
}

function addItem() {
    form.items.push({ product_id: '', quantity: 1 });
}

function removeItem(index: number) {
    form.items.splice(index, 1);
}

function submit() {
    const transformed = form.transform((data) => ({
        ...data,
        items: data.items
            .filter((i) => i.product_id)
            .map((i) => ({
                product_id: Number(i.product_id),
                quantity: Number(i.quantity),
            })),
    }));

    if (isEdit && props.order) {
        transformed.put(updateItems(props.order.id).url);
    } else {
        transformed.post(store().url);
    }
}
</script>

<template>
    <Head :title="pageTitle" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4 lg:p-6">
        <Heading :title="headingTitle" :description="pageDescription" />

        <form class="max-w-3xl space-y-6" @submit.prevent="submit">
            <div v-if="!isEdit" class="grid grid-cols-2 gap-4">
                <div class="grid gap-2">
                    <Label>Клиент</Label>
                    <Select v-model="form.client_id">
                        <SelectTrigger>
                            <SelectValue placeholder="Выберите клиента" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="client in clients"
                                :key="client.id"
                                :value="String(client.id)"
                            >
                                {{ clientLabel(client) }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.client_id" />
                </div>

                <div class="grid gap-2">
                    <Label>Статус</Label>
                    <Select v-model="form.status">
                        <SelectTrigger>
                            <SelectValue placeholder="Выберите статус" />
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
                    <InputError :message="form.errors.status" />
                </div>
            </div>

            <div
                v-if="isEdit"
                class="rounded-lg border border-border/50 bg-muted/40 px-4 py-3 text-sm"
            >
                Клиент:
                <span class="font-medium">{{ order?.client?.name }}</span>
            </div>

            <div class="grid gap-2">
                <div class="flex items-center justify-between">
                    <Label>Позиции</Label>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="addItem"
                    >
                        Добавить позицию
                    </Button>
                </div>

                <div
                    v-for="(item, i) in form.items"
                    :key="i"
                    class="flex items-end gap-2"
                >
                    <div class="grid flex-1 gap-1">
                        <Select v-model="item.product_id">
                            <SelectTrigger>
                                <SelectValue placeholder="Выберите товар" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="product in products"
                                    :key="product.id"
                                    :value="String(product.id)"
                                >
                                    {{ product.name }} —
                                    {{ formatPrice(product.price) }} (остаток:
                                    {{ product.stock }})
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <div class="grid w-28 gap-1">
                        <Input
                            v-model.number="item.quantity"
                            type="number"
                            min="1"
                        />
                    </div>
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        :disabled="form.items.length === 1"
                        @click="removeItem(i)"
                    >
                        Удалить
                    </Button>
                </div>
                <InputError :message="form.errors.items" />
                <InputError :message="form.errors['items.0.product_id']" />
            </div>

            <div v-if="!isEdit" class="grid gap-2">
                <Label for="notes">Примечания</Label>
                <textarea
                    id="notes"
                    v-model="form.notes"
                    rows="2"
                    class="flex min-h-16 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                />
                <InputError :message="form.errors.notes" />
            </div>

            <div
                class="flex flex-wrap items-center justify-between gap-2 border-t pt-4"
            >
                <div class="text-lg font-semibold">
                    Предварительная сумма: {{ formatPrice(estimatedTotal) }}
                </div>
                <div class="flex flex-wrap gap-2">
                    <Button type="submit" :disabled="form.processing">
                        {{ submitLabel }}
                    </Button>
                    <Button variant="outline" as-child>
                        <Link :href="index().url">Отмена</Link>
                    </Button>
                </div>
            </div>
        </form>
    </div>
</template>
