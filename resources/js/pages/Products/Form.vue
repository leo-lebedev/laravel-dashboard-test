<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index, store, update } from '@/routes/products';

type Product = {
    id: number;
    name: string;
    sku: string;
    description: string | null;
    price: string;
    stock: number;
    is_active: boolean;
};

const props = defineProps<{ product: Product | null }>();

const isEdit = !!props.product;

const form = useForm({
    name: props.product?.name ?? '',
    sku: props.product?.sku ?? '',
    description: props.product?.description ?? '',
    price: props.product?.price ?? '',
    stock: props.product?.stock ?? 0,
    is_active: props.product?.is_active ?? true,
});

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Товары', href: '/products' },
            { title: 'Товар', href: '#' },
        ],
    },
});

function submit() {
    if (isEdit && props.product) {
        form.put(update(props.product.id).url);
    } else {
        form.post(store().url);
    }
}
</script>

<template>
    <Head :title="isEdit ? 'Редактировать товар' : 'Новый товар'" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <Heading
            :title="isEdit ? 'Редактировать товар' : 'Новый товар'"
            :description="
                isEdit
                    ? 'Обновить данные товара'
                    : 'Добавить новый товар в каталог'
            "
        />

        <form class="max-w-2xl space-y-6" @submit.prevent="submit">
            <div class="grid gap-2">
                <Label for="name">Название</Label>
                <Input id="name" v-model="form.name" required />
                <InputError :message="form.errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="sku">SKU</Label>
                <Input id="sku" v-model="form.sku" required />
                <InputError :message="form.errors.sku" />
            </div>

            <div class="grid gap-2">
                <Label for="description">Описание</Label>
                <textarea
                    id="description"
                    v-model="form.description"
                    rows="3"
                    class="flex min-h-16 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                />
                <InputError :message="form.errors.description" />
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div class="grid gap-2">
                    <Label for="price">Цена</Label>
                    <Input
                        id="price"
                        v-model="form.price"
                        type="number"
                        step="0.01"
                        min="0"
                        required
                    />
                    <InputError :message="form.errors.price" />
                </div>
                <div class="grid gap-2">
                    <Label for="stock">Остаток</Label>
                    <Input
                        id="stock"
                        v-model="form.stock"
                        type="number"
                        min="0"
                        required
                    />
                    <InputError :message="form.errors.stock" />
                </div>
            </div>

            <div class="flex items-center gap-2">
                <Checkbox id="is_active" v-model:checked="form.is_active" />
                <Label for="is_active">Активен</Label>
            </div>

            <div class="flex gap-2">
                <Button type="submit" :disabled="form.processing">
                    {{ isEdit ? 'Сохранить изменения' : 'Создать товар' }}
                </Button>
                <Button variant="outline" as-child>
                    <Link :href="index().url">Отмена</Link>
                </Button>
            </div>
        </form>
    </div>
</template>
