export const optionGroups = [
    { key: 'category_id', options: 'categories', label: 'category' },
    { key: 'brand', options: 'brands', label: 'brand' },
];

export const selectedIds = value => String(value ?? '').split(',').filter(Boolean);
