const priceFormatter = new Intl.NumberFormat('ru-RU', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
});

const dateFormatter = new Intl.DateTimeFormat('ru-RU');

const dateTimeFormatter = new Intl.DateTimeFormat('ru-RU', {
    dateStyle: 'short',
    timeStyle: 'short',
});

export function formatPrice(value: number | string): string {
    const num = typeof value === 'string' ? Number(value) : value;

    if (Number.isNaN(num)) {
        return String(value);
    }

    return `${priceFormatter.format(num)} Br`;
}

export function formatDate(value: string | Date): string {
    return dateFormatter.format(new Date(value));
}

export function formatDateTime(value: string | Date): string {
    return dateTimeFormatter.format(new Date(value));
}

const htmlEntities: Record<string, string> = {
    '&laquo;': '«',
    '&raquo;': '»',
    '&amp;': '&',
    '&lt;': '<',
    '&gt;': '>',
    '&quot;': '"',
    '&#039;': "'",
    '&nbsp;': ' ',
};

export function paginationLabel(label: string): string {
    return label.replace(
        /&(?:laquo|raquo|amp|lt|gt|quot|#039|nbsp);/g,
        (entity) => htmlEntities[entity] ?? entity,
    );
}
