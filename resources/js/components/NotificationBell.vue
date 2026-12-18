<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Bell, CheckCheck } from '@lucide/vue';
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { formatDateTime } from '@/lib/format';

type AppNotification = {
    id: string;
    data: { title: string; body?: string; url?: string; type?: string };
    read_at: string | null;
    created_at: string;
};

const open = ref(false);
const items = ref<AppNotification[]>([]);
const loading = ref(false);
const page = usePage();

const unreadCount = () =>
    (page.props.unreadNotifications as number | undefined) ?? 0;

async function load() {
    loading.value = true;
    try {
        const response = await fetch('/notifications', {
            headers: { Accept: 'application/json' },
        });
        if (response.ok) {
            items.value = await response.json();
        }
    } finally {
        loading.value = false;
    }
}

function toggle() {
    open.value = !open.value;
    if (open.value) {
        load();
    }
}

async function markRead(notification: AppNotification) {
    if (!notification.read_at) {
        await fetch(`/notifications/${notification.id}/read`, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN':
                    document
                        .querySelector('meta[name="csrf-token"]')
                        ?.getAttribute('content') ?? '',
            },
        });
        notification.read_at = new Date().toISOString();
        router.reload({ only: ['unreadNotifications'] });
    }
    if (notification.data.url) {
        open.value = false;
        router.visit(notification.data.url);
    }
}

async function markAllRead() {
    await fetch('/notifications/read-all', {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'X-CSRF-TOKEN':
                document
                    .querySelector('meta[name="csrf-token"]')
                    ?.getAttribute('content') ?? '',
        },
    });
    items.value.forEach(
        (n) => (n.read_at = n.read_at ?? new Date().toISOString()),
    );
    router.reload({ only: ['unreadNotifications'] });
}

function onClickOutside(event: MouseEvent) {
    const el = event.target as HTMLElement;
    if (!el.closest('[data-notification-bell]')) {
        open.value = false;
    }
}

let pollTimer: ReturnType<typeof setInterval> | null = null;

onMounted(() => {
    document.addEventListener('click', onClickOutside);
    pollTimer = setInterval(() => {
        router.reload({ only: ['unreadNotifications'] });
    }, 60000);
});

onBeforeUnmount(() => {
    document.removeEventListener('click', onClickOutside);
    if (pollTimer) {
        clearInterval(pollTimer);
    }
});
</script>

<template>
    <div class="relative" data-notification-bell>
        <button
            type="button"
            class="relative flex h-9 w-9 items-center justify-center rounded-lg border border-border/60 bg-muted/40 text-muted-foreground transition-colors hover:bg-muted/70"
            @click.stop="toggle"
        >
            <Bell class="h-4 w-4" />
            <span
                v-if="unreadCount() > 0"
                class="absolute -top-1 -right-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold text-white"
            >
                {{ unreadCount() > 9 ? '9+' : unreadCount() }}
            </span>
        </button>

        <div
            v-if="open"
            class="absolute right-0 z-50 mt-2 w-80 overflow-hidden rounded-2xl border border-border/50 bg-card/95 shadow-2xl backdrop-blur-xl"
        >
            <div
                class="flex items-center justify-between border-b border-border/40 px-4 py-2.5"
            >
                <span class="text-sm font-semibold">Уведомления</span>
                <button
                    type="button"
                    class="flex items-center gap-1 text-xs text-muted-foreground transition-colors hover:text-foreground"
                    @click="markAllRead"
                >
                    <CheckCheck class="h-3.5 w-3.5" /> Прочитать все
                </button>
            </div>

            <div class="max-h-96 overflow-y-auto">
                <p
                    v-if="loading"
                    class="px-4 py-6 text-center text-sm text-muted-foreground"
                >
                    Загрузка…
                </p>
                <p
                    v-else-if="items.length === 0"
                    class="px-4 py-6 text-center text-sm text-muted-foreground"
                >
                    Уведомлений нет.
                </p>
                <button
                    v-for="n in items"
                    :key="n.id"
                    type="button"
                    class="flex w-full items-start gap-3 border-b border-border/30 px-4 py-3 text-left transition-colors last:border-0 hover:bg-muted/50"
                    :class="{ 'bg-muted/30': !n.read_at }"
                    @click="markRead(n)"
                >
                    <span
                        class="mt-1.5 h-2 w-2 shrink-0 rounded-full"
                        :class="n.read_at ? 'bg-transparent' : 'bg-cyan-500'"
                    />
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-medium">
                            {{ n.data.title }}
                        </span>
                        <span
                            v-if="n.data.body"
                            class="block truncate text-xs text-muted-foreground"
                        >
                            {{ n.data.body }}
                        </span>
                        <span
                            class="mt-0.5 block text-[10px] text-muted-foreground"
                        >
                            {{ formatDateTime(n.created_at) }}
                        </span>
                    </span>
                </button>
            </div>
        </div>
    </div>
</template>
