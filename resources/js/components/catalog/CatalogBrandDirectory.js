export default {
    props: ['records', 'labels', 'permissions', 'selection', 'working', 'number', 'first', 'pendingStatus', 'hierarchy', 'expanded', 'namePrefix'],
    emits: ['update:selection', 'edit', 'remove', 'set-status', 'toggle', 'child'],
    computed: {
        items() {
            return this.hierarchy ? this.records : this.records.map(record => ({ record }));
        },
    },
    methods: {
        select(id, checked) {
            this.$emit('update:selection', checked
                ? [...this.selection, id]
                : this.selection.filter((selected) => selected !== id));
        },
    },
    template: `
        <div class="table-wrap catalog-brand-table">
            <table>
                <thead><tr>
                    <th v-if="permissions.edit || permissions.delete" scope="col">
                        <input type="checkbox" :aria-label="labels.select_page" :disabled="working"
                            :checked="items.every(({record}) => selection.includes(record.id))"
                            @change="$emit('update:selection', $event.target.checked ? items.map(({record}) => record.id) : [])">
                    </th>
                    <th scope="col">{{ hierarchy ? labels.category_level : "#" }}</th>
                    <th scope="col">{{ labels[namePrefix + '_name_en'] }}</th>
                    <th scope="col">{{ labels[namePrefix + '_name_ar'] }}</th>
                    <th scope="col">{{ labels.status }}</th>
                    <th v-if="permissions.edit || permissions.delete || (hierarchy && permissions.create)" scope="col">{{ labels.actions }}</th>
                </tr></thead>
                <tbody><tr v-for="({ record, parent, depth }, index) in items" :key="record.id" :class="{ 'is-selected': selection.includes(record.id) }">
                    <td v-if="permissions.edit || permissions.delete">
                        <input type="checkbox" :aria-label="labels.selection + ' ' + record.name" :checked="selection.includes(record.id)"
                            :disabled="working" @change="select(record.id, $event.target.checked)">
                    </td>
                    <td>{{ number(hierarchy ? depth : first + index) }}</td>
                    <td><div class="catalog-cell-name" :style="hierarchy ? { paddingInlineStart: (depth - 1) * 10 + 'px' } : null">
                        <button v-if="hierarchy && record.children?.length" type="button" class="catalog-tree-toggle"
                            :aria-expanded="expanded.has(record.id)" :aria-label="(expanded.has(record.id) ? labels.collapse : labels.expand) + ' ' + record.name"
                            @click="$emit('toggle', record.id)">{{ expanded.has(record.id) ? '−' : '+' }}</button>
                        <img v-if="record.image_url" :src="record.image_url" alt="" class="catalog-thumbnail" loading="lazy">
                        <bdi lang="en" dir="ltr">{{ record.translations?.en?.name || labels.unchosen }}</bdi>
                    </div></td>
                    <td><bdi lang="ar" dir="rtl">{{ record.translations?.ar?.name || labels.unchosen }}</bdi></td>
                    <td>
                        <label v-if="permissions.edit" class="catalog-brand-status-switch" :aria-busy="pendingStatus.has(record.id)">
                            <input type="checkbox" role="switch" :checked="pendingStatus.get(record.id) ?? record.active"
                                :disabled="pendingStatus.has(record.id)" :aria-label="labels.status + ' ' + record.name"
                                @change="$emit('set-status', record, $event.target.checked)">
                            <span aria-hidden="true" class="catalog-brand-status-track"></span>
                            <span>{{ (pendingStatus.get(record.id) ?? record.active) ? labels.active : labels.inactive }}</span>
                        </label>
                        <span v-else class="catalog-badge" :data-inactive="!record.active">{{ record.active ? labels.active : labels.inactive }}</span>
                    </td>
                    <td v-if="permissions.edit || permissions.delete || (hierarchy && permissions.create)"><div class="catalog-row-actions">
                        <button v-if="hierarchy && permissions.create && depth < 3" type="button" class="catalog-brand-action"
                            :aria-label="labels.add_child" :title="labels.add_child" @click="$emit('child', record)">+</button>
                        <button v-if="permissions.edit" type="button" class="catalog-brand-action" :id="'catalog-brand-edit-' + record.id"
                            :aria-label="labels.edit" :title="labels.edit" @click="$emit('edit', record, parent)">
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.75"
                                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M12 5H6a2 2 0 0 0-2 2v11a2 2 0 0 0 2 2h11a2 2 0 0 0 2-2v-6"></path>
                                <path d="m14 7 3 3m-8 5 3.5-.6 7-7a2.1 2.1 0 0 0-3-3l-7 7L9 15Z"></path>
                            </svg>
                        </button>
                        <button v-if="permissions.delete" type="button" class="catalog-brand-action catalog-brand-action-delete"
                            :aria-label="labels.delete" :title="labels.delete" @click="$emit('remove', record)">
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.75"
                                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M4 7h16M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2M6 7l.7 11a2 2 0 0 0 2 2h6.6a2 2 0 0 0 2-2L18 7"></path>
                                <path d="M10 11v5m4-5v5"></path>
                            </svg>
                        </button>
                    </div></td>
                </tr></tbody>
            </table>
        </div>
    `,
};
