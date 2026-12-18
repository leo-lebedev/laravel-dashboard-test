<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Package, Search, ShoppingCart, Users, X } from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { index as clientsIndex, edit as editClient } from '@/routes/clients';
import { show as showOrder } from '@/routes/orders';
import { index as productsIndex, edit as editProduct } from '@/routes/products';
import { formatPrice } from '@/lib/format';
import { orderStatusLabel } from '@/lib/orderStatus';

type ProductResult = {
    id: number;
    name: string;
    sku: string;
    price: string;
    stock: number;
};

type ClientResult = {
    id: number;
    name: string;
    company: string | null;
    email: string | null;
};

type OrderResult = {
    id: number;
    status: string;
    total: string;
    client: { id: number; name: string } | null;
};

type SearchResults = {
    products: ProductResult[];
    clients: ClientResult[];
    orders: OrderResult[];
};

const open = ref(false);
const mounted = ref(false);
const query = ref('');
const results = ref<SearchResults | null>(null);
const loading = ref(false);
const inputRef = ref<HTMLInputElement | null>(null);

const page = usePage();
const permissions = computed(() => page.props.auth.permissions as string[]);
const can = (permission: string) => permissions.value.includes(permission);

let debounceTimer: ReturnType<typeof setTimeout> | null = null;

watch(query, (value) => {
    if (debounceTimer) {
        clearTimeout(debounceTimer);
    }
    if (value.trim().length < 2) {
        results.value = null;
        loading.value = false;
        return;
    }
    loading.value = true;
    debounceTimer = setTimeout(async () => {
        try {
            const response = await fetch(
                `/search?q=${encodeURIComponent(value.trim())}`,
                { headers: { Accept: 'application/json' } },
            );
            results.value = response.ok ? await response.json() : null;
        } finally {
            loading.value = false;
        }
    }, 300);
});

function show() {
    open.value = true;
    query.value = '';
    results.value = null;
    setTimeout(() => inputRef.value?.focus(), 50);
}

function hide() {
    open.value = false;
}

function onKeydown(event: KeyboardEvent) {
    if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault();
        if (open.value) {
            hide();
        } else {
            show();
        }
    }
    if (event.key === 'Escape' && open.value) {
        hide();
    }
}

onMounted(() => {
    mounted.value = true;
    window.addEventListener('keydown', onKeydown);
});
onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown));

const hasResults = computed(
    () =>
        results.value !== null &&
        (results.value.products.length > 0 ||
            results.value.clients.length > 0 ||
            results.value.orders.length > 0),
);

function go(url: string) {
    hide();
    router.visit(url);
}

function productUrl(product: ProductResult): string {
    return can('products.edit')
        ? editProduct(product.id).url
        : productsIndex().url;
}

function clientUrl(client: ClientResult): string {
    return can('clients.edit') ? editClient(client.id).url : clientsIndex().url;
}
</script>

<template>
    <button
        type="button"
        class="flex h-9 w-48 items-center gap-2 rounded-lg border border-border/60 bg-muted/40 px-3 text-sm text-muted-foreground transition-colors hover:bg-muted/70"
        @click="show"
    >
        <Search class="h-4 w-4" />
        <span class="flex-1 text-left">Поиск…</span>
        <kbd
            class="rounded border border-border/60 bg-background px-1.5 py-0.5 text-[10px] font-medium"
        >
            Ctrl K
        </kbd>
    </button>

    <Teleport v-if="mounted" to="body">
        <div
            v-if="open"
            class="fixed inset-0 z-50 flex items-start justify-center bg-black/50 p-4 pt-[15vh] backdrop-blur-sm"
            @click.self="hide"
        >
            <div
                class="w-full max-w-lg overflow-hidden rounded-2xl border border-border/50 bg-card/95 shadow-2xl backdrop-blur-xl"
            >
                <div
                    class="flex items-center gap-2 border-b border-border/40 px-4"
                >
                    <Search class="h-4 w-4 text-muted-foreground" />
                    <input
                        ref="inputRef"
                        v-model="query"
                        type="text"
                        placeholder="Товары, клиенты, заказы…"
                        class="h-12 flex-1 bg-transparent text-sm outline-none placeholder:text-muted-foreground"
                    />
                    <button
                        type="button"
                        class="rounded-md p-1 text-muted-foreground hover:bg-muted"
                        @click="hide"
                    >
                        <X class="h-4 w-4" />
                    </button>
                </div>

                <div class="max-h-[50vh] overflow-y-auto p-2">
                    <p
                        v-if="loading"
                        class="px-3 py-6 text-center text-sm text-muted-foreground"
                    >
                        Поиск…
                    </p>
                    <p
                        v-else-if="
                            query.trim().length >= 2 && results && !hasResults
                        "
                        class="px-3 py-6 text-center text-sm text-muted-foreground"
                    >
                        Ничего не найдено.
                    </p>
                    <p
                        v-else-if="query.trim().length < 2"
                        class="px-3 py-6 text-center text-sm text-muted-foreground"
                    >
                        Введите минимум 2 символа.
                    </p>

                    <template v-else-if="results">
                        <div v-if="results.orders.length > 0" class="mb-1">
                            <p
                                class="px-3 pt-2 pb-1 text-xs font-medium tracking-wide text-muted-foreground uppercase"
                            >
                                Заказы
                            </p>
                            <button
                                v-for="order in results.orders"
                                :key="`order-${order.id}`"
                                type="button"
                                class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left transition-colors hover:bg-muted/60"
                                @click="go(showOrder(order.id).url)"
                            >
                                <ShoppingCart
                                    class="h-4 w-4 shrink-0 text-muted-foreground"
                                />
                                <span class="flex-1 truncate text-sm">
                                    #{{ order.id }} —
                                    {{ order.client?.name ?? '—' }}
                                </span>
                                <span class="text-xs text-muted-foreground">
                                    {{ orderStatusLabel(order.status) }}
                                </span>
                                <span class="text-sm font-medium">
                                    {{ formatPrice(order.total) }}
                                </span>
                            </button>
                        </div>

                        <div v-if="results.products.length > 0" class="mb-1">
                            <p
                                class="px-3 pt-2 pb-1 text-xs font-medium tracking-wide text-muted-foreground uppercase"
                            >
                                Товары
                            </p>
                            <button
                                v-for="product in results.products"
                                :key="`product-${product.id}`"
                                type="button"
                                class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left transition-colors hover:bg-muted/60"
                                @click="go(productUrl(product))"
                            >
                                <Package
                                    class="h-4 w-4 shrink-0 text-muted-foreground"
                                />
                                <span class="flex-1 truncate text-sm">
                                    {{ product.name }}
                                    <span
                                        class="font-mono text-xs text-muted-foreground"
                                    >
                                        {{ product.sku }}
                                    </span>
                                </span>
                                <span class="text-xs text-muted-foreground">
                                    {{ product.stock }} шт.
                                </span>
                                <span class="text-sm font-medium">
                                    {{ formatPrice(product.price) }}
                                </span>
                            </button>
                        </div>

                        <div v-if="results.clients.length > 0">
                            <p
                                class="px-3 pt-2 pb-1 text-xs font-medium tracking-wide text-muted-foreground uppercase"
                            >
                                Клиенты
                            </p>
                            <button
                                v-for="client in results.clients"
                                :key="`client-${client.id}`"
                                type="button"
                                class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left transition-colors hover:bg-muted/60"
                                @click="go(clientUrl(client))"
                            >
                                <Users
                                    class="h-4 w-4 shrink-0 text-muted-foreground"
                                />
                                <span class="flex-1 truncate text-sm">
                                    {{ client.name }}
                                    <span class="text-xs text-muted-foreground">
                                        {{
                                            client.company ?? client.email ?? ''
                                        }}
                                    </span>
                                </span>
                            </button>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </Teleport>
</template>
