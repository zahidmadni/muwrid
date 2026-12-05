export default {
    props: ['rows', 'labels', 'permissions', 'expanded', 'number'],
    emits: ['toggle', 'edit', 'remove', 'child', 'detail'],
    template: `
        <ul class="catalog-tree" :aria-label="labels.category_path">
            <li v-for="{ record, parent, depth } in rows" :key="record.id" class="catalog-tree-row" :style="{ '--catalog-depth': depth - 1 }">
                <div class="catalog-tree-name">
                    <button v-if="record.children && record.children.length" type="button" class="catalog-tree-toggle" :aria-expanded="expanded.has(record.id)"
                        :aria-label="(expanded.has(record.id) ? labels.collapse : labels.expand) + ': ' + record.name"
                        @click="$emit('toggle', record.id)">{{ expanded.has(record.id) ? '−' : '+' }}</button>
                    <img v-if="record.image_url" :src="record.image_url" alt="" class="catalog-thumbnail">
                    <div><button type="button" class="text-link catalog-link-button" @click="$emit('detail', record)">{{ record.name }}</button><small v-if="record.slug" dir="auto">{{ record.slug }}</small></div>
                </div>
                <span class="catalog-badge" :data-inactive="!record.active">{{ record.active ? labels.active : labels.inactive }}</span>
                <span class="catalog-tree-count">{{ labels.product_count }} · {{ number(record.products_count || 0) }}</span>
                <div v-if="permissions.create || permissions.edit || permissions.delete" class="catalog-row-actions">
                    <button v-if="permissions.create && depth < 3" type="button" class="text-link catalog-link-button" @click="$emit('child', record)">{{ labels.add_child }}</button>
                    <button v-if="permissions.edit" type="button" class="text-link catalog-link-button" @click="$emit('edit', record, parent)">{{ labels.edit }}</button>
                    <button v-if="permissions.delete" type="button" class="text-link catalog-link-button" @click="$emit('remove', record)">{{ labels.delete }}</button>
                </div>
            </li>
        </ul>
    `,
};
