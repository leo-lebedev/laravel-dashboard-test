export const orderStatusLabels: Record<string, string> = {
    pending: 'Ожидает',
    processing: 'В обработке',
    shipped: 'Отправлен',
    completed: 'Завершён',
    cancelled: 'Отменён',
};

export const orderStatusVariant: Record<
    string,
    'default' | 'secondary' | 'destructive' | 'outline'
> = {
    pending: 'secondary',
    processing: 'default',
    shipped: 'default',
    completed: 'outline',
    cancelled: 'destructive',
};

export function orderStatusLabel(status: string): string {
    return orderStatusLabels[status] ?? status;
}
