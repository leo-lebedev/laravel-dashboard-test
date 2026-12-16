<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index, store, update } from '@/routes/clients';

type Client = {
    id: number;
    name: string;
    company: string | null;
    email: string | null;
    phone: string | null;
    address: string | null;
};

const props = defineProps<{ client: Client | null }>();

const isEdit = !!props.client;

const form = useForm({
    name: props.client?.name ?? '',
    company: props.client?.company ?? '',
    email: props.client?.email ?? '',
    phone: props.client?.phone ?? '',
    address: props.client?.address ?? '',
});

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Клиенты', href: '/clients' },
            { title: 'Клиент', href: '#' },
        ],
    },
});

function submit() {
    if (isEdit && props.client) {
        form.put(update(props.client.id).url);
    } else {
        form.post(store().url);
    }
}
</script>

<template>
    <Head :title="isEdit ? 'Редактировать клиента' : 'Новый клиент'" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <Heading
            :title="isEdit ? 'Редактировать клиента' : 'Новый клиент'"
            :description="
                isEdit ? 'Обновить данные клиента' : 'Добавить нового клиента'
            "
        />

        <form class="max-w-2xl space-y-6" @submit.prevent="submit">
            <div class="grid gap-2">
                <Label for="name">Имя</Label>
                <Input id="name" v-model="form.name" required />
                <InputError :message="form.errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="company">Компания</Label>
                <Input id="company" v-model="form.company" />
                <InputError :message="form.errors.company" />
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div class="grid gap-2">
                    <Label for="email">Email</Label>
                    <Input id="email" v-model="form.email" type="email" />
                    <InputError :message="form.errors.email" />
                </div>
                <div class="grid gap-2">
                    <Label for="phone">Телефон</Label>
                    <Input id="phone" v-model="form.phone" />
                    <InputError :message="form.errors.phone" />
                </div>
            </div>

            <div class="grid gap-2">
                <Label for="address">Адрес</Label>
                <textarea
                    id="address"
                    v-model="form.address"
                    rows="3"
                    class="flex min-h-16 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                />
                <InputError :message="form.errors.address" />
            </div>

            <div class="flex gap-2">
                <Button type="submit" :disabled="form.processing">
                    {{ isEdit ? 'Сохранить изменения' : 'Создать клиента' }}
                </Button>
                <Button variant="outline" as-child>
                    <Link :href="index().url">Отмена</Link>
                </Button>
            </div>
        </form>
    </div>
</template>
