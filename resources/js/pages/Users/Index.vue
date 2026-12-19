<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { index, update } from '@/routes/users';
import { formatDate, paginationLabel } from '@/lib/format';

type Role = { id: number; name: string };

type User = {
    id: number;
    name: string;
    email: string;
    created_at: string;
    roles: Role[];
};

type Paginated<T> = {
    data: T[];
    links: { url: string | null; label: string; active: boolean }[];
};

const props = defineProps<{
    users: Paginated<User>;
    roles: string[];
}>();

const page = usePage();
const currentUserId = page.props.auth.user.id;
const canEdit = page.props.auth.permissions.includes('users.edit');

const pendingRoles = ref<Record<number, string>>({});

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Пользователи', href: '/users' }],
    },
});

const roleLabels: Record<string, string> = {
    admin: 'Администратор',
    manager: 'Менеджер',
    accountant: 'Бухгалтер',
    viewer: 'Наблюдатель',
};

function currentRole(user: User): string {
    return user.roles[0]?.name ?? '';
}

function roleLabel(name: string): string {
    return roleLabels[name] ?? name;
}

function saveRole(user: User) {
    const role = pendingRoles.value[user.id];
    if (!role || role === currentRole(user)) {
        return;
    }
    router.put(update(user.id).url, { role }, { preserveScroll: true });
    delete pendingRoles.value[user.id];
}
</script>

<template>
    <Head title="Пользователи" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4 lg:p-6">
        <Heading
            title="Пользователи"
            description="Управление пользователями и их ролями"
        />

        <div
            class="overflow-hidden rounded-2xl border border-border/50 bg-card/70 shadow-lg shadow-black/5 backdrop-blur-md dark:shadow-black/30"
        >
            <div class="hidden md:block">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left">
                        <tr>
                            <th class="px-4 py-3 font-medium">Имя</th>
                            <th class="px-4 py-3 font-medium">Email</th>
                            <th class="px-4 py-3 font-medium">Роль</th>
                            <th class="px-4 py-3 font-medium">
                                Дата регистрации
                            </th>
                            <th class="px-4 py-3 text-right font-medium">
                                Действия
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="user in users.data"
                            :key="user.id"
                            class="border-t border-border/40 transition-colors hover:bg-muted/50"
                        >
                            <td class="px-4 py-3">
                                {{ user.name }}
                                <Badge
                                    v-if="user.id === currentUserId"
                                    variant="secondary"
                                    class="ml-2"
                                    >вы</Badge
                                >
                            </td>
                            <td class="px-4 py-3">{{ user.email }}</td>
                            <td class="px-4 py-3">
                                <Badge variant="outline">{{
                                    roleLabel(currentRole(user)) || '—'
                                }}</Badge>
                            </td>
                            <td class="px-4 py-3">
                                {{ formatDate(user.created_at) }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div
                                    v-if="user.id !== currentUserId && canEdit"
                                    class="flex justify-end gap-2"
                                >
                                    <Select
                                        :model-value="
                                            pendingRoles[user.id] ??
                                            currentRole(user)
                                        "
                                        @update:model-value="
                                            (v) =>
                                                (pendingRoles[user.id] =
                                                    String(v))
                                        "
                                    >
                                        <SelectTrigger class="w-36">
                                            <SelectValue placeholder="Роль" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem
                                                v-for="role in roles"
                                                :key="role"
                                                :value="role"
                                            >
                                                {{ roleLabel(role) }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                    <Button
                                        size="sm"
                                        :disabled="
                                            !pendingRoles[user.id] ||
                                            pendingRoles[user.id] ===
                                                currentRole(user)
                                        "
                                        @click="saveRole(user)"
                                    >
                                        Сохранить
                                    </Button>
                                </div>
                                <span
                                    v-else
                                    class="text-xs text-muted-foreground"
                                    >—</span
                                >
                            </td>
                        </tr>
                        <tr v-if="users.data.length === 0">
                            <td
                                colspan="5"
                                class="px-4 py-8 text-center text-muted-foreground"
                            >
                                Пользователи не найдены.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <ul class="divide-y divide-border/40 md:hidden">
                <li
                    v-for="user in users.data"
                    :key="user.id"
                    class="space-y-2 p-4"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-display font-medium">
                            {{ user.name }}
                            <Badge
                                v-if="user.id === currentUserId"
                                variant="secondary"
                                class="ml-2"
                                >вы</Badge
                            >
                        </span>
                        <Badge variant="outline">{{
                            roleLabel(currentRole(user)) || '—'
                        }}</Badge>
                    </div>
                    <dl class="grid grid-cols-2 gap-x-4 gap-y-1 text-sm">
                        <div>
                            <dt class="text-xs text-muted-foreground">Email</dt>
                            <dd class="break-all">{{ user.email }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-muted-foreground">
                                Регистрация
                            </dt>
                            <dd>{{ formatDate(user.created_at) }}</dd>
                        </div>
                    </dl>
                    <div
                        v-if="user.id !== currentUserId && canEdit"
                        class="flex gap-2"
                    >
                        <Select
                            :model-value="
                                pendingRoles[user.id] ?? currentRole(user)
                            "
                            @update:model-value="
                                (v) => (pendingRoles[user.id] = String(v))
                            "
                        >
                            <SelectTrigger class="flex-1">
                                <SelectValue placeholder="Роль" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="role in roles"
                                    :key="role"
                                    :value="role"
                                >
                                    {{ roleLabel(role) }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <Button
                            size="sm"
                            :disabled="
                                !pendingRoles[user.id] ||
                                pendingRoles[user.id] === currentRole(user)
                            "
                            @click="saveRole(user)"
                        >
                            Сохранить
                        </Button>
                    </div>
                </li>
                <li
                    v-if="users.data.length === 0"
                    class="px-4 py-8 text-center text-muted-foreground"
                >
                    Пользователи не найдены.
                </li>
            </ul>
        </div>

        <div v-if="users.links.length > 3" class="flex flex-wrap gap-1">
            <Button
                v-for="link in users.links"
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
