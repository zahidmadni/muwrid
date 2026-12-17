import { computed, createApp, nextTick, onBeforeUnmount, reactive, ref, watch } from 'vue/dist/vue.esm-bundler.js';
import { catalogUrl, requestCatalog } from './components/catalog/api.js';
import OrderIcon from './components/orders/OrderIcon.js';
import './admin-buyers.css';

const config = JSON.parse(document.getElementById('admin-buyer-directory-config').textContent);
const labels = config.labels;
const endpoint = path => config.url.replace(/\/$/, '') + path;
const initial = () => ({ q: '', company_id: '', status: '', from: '', to: '', sort: 'registered', direction: 'desc', per_page: 15 });
const metrics = [['total',config.vendor ? 'building' : 'users'], ['active','check'], ['pending','clock'], ['inactive','pause'],
    config.vendor ? ['suspended','reject'] : ['companies','building']];
const statuses = config.vendor ? ['active','pending','inactive','suspended'] : ['active','pending','inactive'];
const statusOptions = config.vendor ? [['active','active'],['inactive','inactive'],['suspended','suspended']] : [['1','active'],['0','inactive']];
const changeFor = row => config.vendor ? (row.businessStatus === 'active' ? 'inactive' : 'active') : (row.status === 'inactive' ? '1' : '0');
const columns = ['buyer','company','status','registered','orders','spend'];
const numbers = new Intl.NumberFormat(config.locale);
const money = new Intl.NumberFormat(config.locale, { style: 'currency', currency: 'SAR', currencyDisplay: 'code' });
const dates = new Intl.DateTimeFormat(config.locale, { dateStyle: 'medium', timeZone: config.timezone });
const iconPaths = {
    users: 'M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2m18 0v-2a4 4 0 0 0-3-3.9M14 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0Zm3-4a4 4 0 0 1 0 8',
    pause: 'M9 8v8m6-8v8m7-4a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z',
    list: 'M9 6h12M9 12h12M9 18h12M3 6h.1M3 12h.1M3 18h.1',
    grid: 'M3 3h7v7H3zm11 0h7v7h-7zM3 14h7v7H3zm11 0h7v7h-7z',
    edit: 'm4 16 12-12 4 4L8 20H4zm10-10 4 4',
    plus: 'M12 5v14M5 12h14',
    more: 'M12 4h.01M12 12h.01M12 20h.01',
    calendar: 'M3 6h18v15H3zm0 5h18M8 3v6m8-6v6',
    trash: 'M4 7h16m-14 0 1 14h10l1-14M9 7V4h6v3m-5 4v6m4-6v6',
};
const Icon = {
    props: ['name'],
    components: { OrderIcon },
    setup: () => ({ iconPaths }),
    template: '<svg v-if="iconPaths[name]" viewBox="0 0 24 24" aria-hidden="true"><path :d="iconPaths[name]"/></svg><order-icon v-else :name="name"/>',
};

const Person = {
    props: ['row'],
    template: `<a :href="row.summary" class="ba-person"><span class="ba-avatar"><img v-if="row.avatar" :src="row.avatar" alt=""><template v-else>{{ row.initials }}</template></span>
        <span><strong><bdi>{{ row.name }}</bdi></strong><small><bdi>{{ row.email }}</bdi></small></span></a>`,
};

const Workspace = {
    components: { Icon, Person },
    setup() {
        const filters = reactive({ ...initial(), ...config.filters });
        const applied = ref({ ...filters });
        const counts = ref({});
        const rows = ref([]);
        const total = ref(0);
        const current = ref(1);
        const last = ref(1);
        const mode = ref('list');
        const busy = ref(false);
        const loading = ref(true);
        const error = ref('');
        const notice = ref('');
        const dialogError = ref('');
        const selected = reactive(new Map());
        const companySelect = ref(null);
        const datesPicker = ref(null);
        const menu = ref(null);
        const menuPanel = ref(null);
        const dialog = ref(null);
        const operation = ref(null);
        const edit = reactive({ name: '', email: '', mobile: '', address: '' });
        const active = ref(statusOptions[0][0]);
        const menuTrigger = ref(null);
        let request, timer;
        let listVersion = 0;
        const count = value => numbers.format(value);
        const date = value => value ? dates.format(new Date(value)) : '—';
        const amount = cents => money.format(cents / 100);
        const allChecked = computed(() => rows.value.length > 0 && rows.value.every(row => selected.has(row.id)));
        const someChecked = computed(() => !allChecked.value && rows.value.some(row => selected.has(row.id)));
        const canDelete = computed(() => selected.size > 0 && [...selected.values()].every(row => row.canDelete));
        const canManage = computed(() => selected.size > 0 && [...selected.values()].every(row => row.canManage));
        const interpolate = (key, value) => labels[key].replace('{count}', count(value));
        const message = exception => Object.values(exception.errors ?? {}).flat()[0] || exception.message || labels.request_error;
        const api = (path, method, body) => requestCatalog(endpoint(path), { method, body, csrfToken: config.csrf });

        async function load(page = 1, apply = false) {
            clearTimeout(timer);
            request?.abort();
            const token = ++listVersion;
            request = new AbortController();
            const criteria = apply ? { ...filters } : applied.value;
            loading.value = true;
            error.value = '';
            try {
                const response = await requestCatalog(catalogUrl(config.url, { ...criteria, page }), { signal: request.signal });
                if (token !== listVersion) return;
                if (page > response.buyers.last_page) return load(response.buyers.last_page, apply);
                rows.value = response.buyers.data;
                current.value = response.buyers.current_page;
                last.value = response.buyers.last_page;
                total.value = response.buyers.total;
                counts.value = response.counts;
                applied.value = criteria;
                for (const row of rows.value) if (selected.has(row.id)) selected.set(row.id, row);
            } catch (exception) {
                if (token === listVersion && exception.name !== 'AbortError') error.value = message(exception);
            } finally {
                if (token === listVersion) loading.value = false;
            }
        }

        function apply() {
            if (datesPicker.value) datesPicker.value.open = false;
            load(1, true);
        }

        function reset() {
            Object.assign(filters, initial());
            apply();
        }

        function card(key) {
            if (key === 'companies') {
                companySelect.value.focus();
                try { companySelect.value.showPicker?.(); } catch {}
            } else if (key === 'total') {
                reset();
            } else {
                filters.status = key;
                apply();
            }
        }

        function sort(key) {
            filters.direction = filters.sort === key && filters.direction === 'asc' ? 'desc' : 'asc';
            filters.sort = key;
            apply();
        }

        function toggle(row) {
            if (selected.has(row.id)) selected.delete(row.id);
            else if (selected.size < 500) selected.set(row.id, row);
        }

        function togglePage() {
            const remove = allChecked.value;
            for (const row of rows.value) if (selected.has(row.id) === remove) toggle(row);
        }

        async function openMenu(row, event) {
            menuTrigger.value = event.currentTarget;
            const rect = event.currentTarget.getBoundingClientRect();
            const right = document.documentElement.dir === 'rtl' ? window.innerWidth - rect.left - 208 : window.innerWidth - rect.right;
            menu.value = { row, right: Math.max(8, right), top: Math.min(rect.bottom + 6, window.innerHeight - 175) };
            await nextTick();
            menuPanel.value?.querySelector('button:not(:disabled)')?.focus();
        }

        function closeMenu(restoreFocus = false) {
            menu.value = null;
            if (restoreFocus) menuTrigger.value?.focus();
        }

        async function openDialog(kind, items, activeChoice = statusOptions[0][0]) {
            closeMenu();
            active.value = activeChoice;
            dialogError.value = '';
            operation.value = { kind, items };
            if (kind === 'edit') Object.assign(edit, {
                name: items[0].name, email: items[0].email, mobile: items[0].mobile || '', address: items[0].address || '',
            });
            await nextTick();
            dialog.value.showModal();
        }

        async function applyDialog() {
            if (busy.value || !operation.value) return;
            const { kind, items } = operation.value;
            const ids = items.map(row => row.id);
            dialogError.value = '';
            notice.value = '';
            busy.value = true;
            try {
                if (kind === 'edit') await api('/' + ids[0] + '/details', 'PUT', { ...edit });
                if (kind === 'status') await api('/status', 'PATCH', config.vendor ? { ids, status: active.value } : { ids, active: active.value === '1' });
                if (kind === 'delete') {
                    await api('/selection', 'DELETE', { ids });
                    for (const id of ids) selected.delete(id);
                }
                dialog.value.close();
                await load(current.value);
                notice.value = labels[kind === 'edit' ? 'saved' : kind === 'status' ? 'status_saved' : 'deleted'];
            } catch (exception) { dialogError.value = message(exception); }
            finally { busy.value = false; }
        }

        async function resend(row) {
            closeMenu();
            busy.value = true;
            error.value = '';
            notice.value = '';
            try {
                await api('/' + row.id + '/resend-verification', 'POST', {});
                notice.value = labels.resent;
            } catch (exception) {
                const explanation = { 422: 'not_pending', 429: 'resend_limited', 503: 'delivery_failed' }[exception.status];
                error.value = explanation ? labels[explanation] : message(exception);
            }
            finally { busy.value = false; }
        }

        async function exportRows(onlySelected = false) {
            if (busy.value) return;
            busy.value = true;
            notice.value = '';
            error.value = '';
            try {
                const response = await fetch(endpoint('/export'), {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': config.csrf },
                    body: JSON.stringify(onlySelected ? { ids: [...selected.keys()] } : applied.value),
                });
                if (!response.ok) {
                    const failure = await response.json().catch(() => ({}));
                    throw failure;
                }
                const url = URL.createObjectURL(await response.blob());
                const link = document.createElement('a');
                link.href = url;
                link.download = config.vendor ? 'mawrid-vendors.csv' : 'mawrid-buyers.csv';
                link.click();
                setTimeout(() => URL.revokeObjectURL(url), 1000);
                notice.value = labels.exported;
            } catch (exception) { error.value = message(exception); }
            finally { busy.value = false; }
        }

        watch(() => filters.q, () => { clearTimeout(timer); timer = setTimeout(apply, 300); });
        onBeforeUnmount(() => { clearTimeout(timer); request?.abort(); });
        load(config.filters.page ?? 1);
        return {
            config, labels, filters, metrics, statuses, statusOptions, changeFor, columns, counts, rows, total, current, last, mode, busy, loading, error, notice,
            selected, companySelect, datesPicker, menu, menuPanel, dialog, dialogError, operation, edit, active,
            count, date, amount, allChecked, someChecked, canDelete, canManage, interpolate,
            load, apply, reset, card, sort, toggle, togglePage, openMenu, closeMenu, openDialog, applyDialog, resend, exportRows,
        };
    },
    template: `
        <div class="ba-workspace" :class="{ 'ba-vendors':config.vendor }" @keydown.esc="closeMenu(true)">
            <header class="ba-header">
                <div class="ba-title"><span class="ba-emblem ba-total"><icon :name="config.vendor ? 'building' : 'users'"/></span>
                    <div><h1>{{ labels.title }}</h1><p>{{ labels.intro }}</p></div>
                </div>
                <div class="ba-actions">
                    <button class="btn ba-outline" :disabled="busy || loading" @click="exportRows()"><icon name="download"/> {{ labels.export }}</button>
                    <a v-if="config.createUrl" class="btn btn-primary" :href="config.createUrl"><icon name="plus"/> {{ labels.add }}</a>
                </div>
            </header>
            <div class="ba-metrics">
                <button v-for="[key,icon] in metrics" :key="key" type="button" :class="{ 'ba-current': filters.status===key || (key==='companies' && filters.company_id) }"
                    :aria-pressed="filters.status===key || (key==='companies' && !!filters.company_id)" @click="card(key)">
                    <span class="ba-emblem" :class="'ba-'+key"><icon :name="icon"/></span>
                    <span><strong>{{ counts[key] == null ? '—' : count(counts[key]) }}</strong><span>{{ labels[key] }}</span></span>
                </button>
            </div>
            <form class="ba-filters" @submit.prevent="apply">
                <label class="ba-search"><icon name="search"/><input type="search" maxlength="120" v-model="filters.q" :placeholder="labels.search" :aria-label="labels.search"></label>
                <select v-model="filters.status" :aria-label="labels.status" @change="apply">
                    <option value="">{{ labels.status }}</option><option v-for="status in statuses" :key="status" :value="status">{{ labels[status] }}</option>
                </select>
                <select v-if="!config.vendor" v-model="filters.company_id" ref="companySelect" :aria-label="labels.company" @change="apply">
                    <option value="">{{ labels.company }}</option><option v-for="company in config.companies" :key="company.id" :value="company.id">{{ company.name }}</option>
                </select>
                <details ref="datesPicker" class="ba-dates"><summary :class="{ 'ba-current': filters.from || filters.to }">{{ labels.joined_dates }} <span aria-hidden="true">⌄</span></summary>
                    <div><label>{{ labels.from }}<input type="date" v-model="filters.from" :max="filters.to || undefined"></label>
                        <label>{{ labels.to }}<input type="date" v-model="filters.to" :min="filters.from || undefined"></label>
                        <button class="btn btn-primary" type="submit">{{ labels.filter }}</button></div>
                </details>
                <button class="btn ba-reset" type="button" @click="reset"><icon name="refresh"/> {{ labels.reset }}</button>
                <button class="btn btn-primary" type="submit"><icon name="filter"/> {{ labels.filter }}</button>
            </form>

            <p v-if="error" class="ba-alert" role="alert">{{ error }}</p>
            <p v-if="notice" class="ba-notice" role="status">{{ notice }}</p>
            <section class="ba-board" :aria-busy="loading">
                <header><h2>{{ labels.title }} <span>({{ count(total) }})</span></h2>
                    <div class="ba-actions">
                        <label>{{ labels.per_page }} <select v-model.number="filters.per_page" @change="apply"><option v-for="size in [10,15,25,50,100]" :key="size" :value="size">{{ count(size) }}</option></select></label>
                        <div class="ba-switch">
                            <button v-for="layout in ['list','grid']" :key="layout" type="button" :class="{ 'ba-current': mode===layout }" :aria-pressed="mode===layout"
                                :aria-label="labels[layout]" :title="labels[layout]" @click="mode=layout"><icon :name="layout"/></button>
                        </div>
                    </div>
                </header>
                <div v-if="loading" class="ba-skeleton" role="status" :aria-label="labels.loading"><i v-for="n in 6" :key="n"></i></div>
                <div v-else-if="!rows.length" class="ba-empty"><span class="ba-emblem ba-total"><icon :name="config.vendor ? 'building' : 'users'"/></span>
                    <h3>{{ counts.total ? labels.empty : labels.no_buyers }}</h3>
                    <p v-if="counts.total">{{ labels.empty_hint }}</p><button v-if="counts.total" class="btn ba-outline" @click="reset">{{ labels.reset }}</button>
                </div>
                <div v-else-if="mode==='list'" class="ba-table">
                    <table><thead><tr>
                        <th><input type="checkbox" :checked="allChecked" :indeterminate.prop="someChecked" :aria-label="labels.select_page" @change="togglePage"></th>
                        <th v-for="column in columns" :key="column" :aria-sort="filters.sort===column ? (filters.direction==='asc' ? 'ascending' : 'descending') : undefined">
                            <button type="button" @click="sort(column)" :title="column==='spend' ? labels.spend_help : undefined">{{ labels[column] }}
                                <span v-if="filters.sort===column" aria-hidden="true">{{ filters.direction==='asc'?'↑':'↓' }}</span></button>
                        </th><th>{{ labels.actions }}</th>
                    </tr></thead><tbody>
                        <tr v-for="row in rows" :key="row.id" :class="{ 'ba-selected':selected.has(row.id) }">
                            <td><input type="checkbox" :checked="selected.has(row.id)" :aria-label="labels.select+' '+row.name" @change="toggle(row)"></td>
                            <td><person :row="row"/></td><td><bdi>{{ row.company }}</bdi></td>
                            <td><span class="ba-badge" :class="'ba-'+row.status">{{ labels[row.status] }}</span></td>
                            <td><span class="ba-date"><icon name="calendar"/> {{ date(row.registered) }}</span></td>
                            <td>{{ count(row.orders) }}</td><td><span v-if="config.vendor" class="ba-badge" :class="'ba-'+(row.access==='enabled'?'active':row.access==='setup_pending'?'pending':'inactive')">{{ labels[row.access] }}</span><bdi v-else>{{ amount(row.spend) }}</bdi></td>
                            <td><div class="ba-actions ba-row-actions">
                                <a class="ba-icon-button" :href="row.summary" :aria-label="labels.view+' '+row.name" :title="labels.view"><icon name="eye"/></a>
                                <a v-if="row.edit" class="ba-icon-button" :href="row.edit" :aria-label="labels.edit+' '+row.name" :title="labels.edit"><icon name="edit"/></a>
                                <button v-else-if="row.canManage" class="ba-icon-button" :aria-label="labels.edit+' '+row.name" :title="labels.edit" @click="openDialog('edit',[row])"><icon name="edit"/></button>
                                <button v-if="row.canManage" class="ba-icon-button" :aria-label="labels.more+' '+row.name" :title="labels.more" :aria-expanded="menu?.row.id===row.id" @click="openMenu(row,$event)"><icon name="more"/></button>
                            </div></td>
                        </tr>
                    </tbody></table>
                </div>
                <template v-else>
                    <label class="ba-grid-select"><input type="checkbox" :checked="allChecked" :indeterminate.prop="someChecked" @change="togglePage">{{ labels.select_page }}</label>
                    <div class="ba-grid">
                        <article v-for="row in rows" :key="row.id" :class="{ 'ba-selected':selected.has(row.id) }">
                            <div class="ba-card-head"><person :row="row"/><input type="checkbox" :checked="selected.has(row.id)" :aria-label="labels.select+' '+row.name" @change="toggle(row)"></div>
                            <dl><div><dt>{{ labels.company }}</dt><dd>{{ row.company }}</dd></div><div><dt>{{ labels.status }}</dt><dd><span class="ba-badge" :class="'ba-'+row.status">{{ labels[row.status] }}</span></dd></div>
                                <div><dt>{{ labels.registered }}</dt><dd>{{ date(row.registered) }}</dd></div><div><dt>{{ labels.orders }}</dt><dd>{{ count(row.orders) }}</dd></div><div><dt>{{ labels.spend }}</dt><dd><span v-if="config.vendor" class="ba-badge" :class="'ba-'+(row.access==='enabled'?'active':row.access==='setup_pending'?'pending':'inactive')">{{ labels[row.access] }}</span><bdi v-else>{{ amount(row.spend) }}</bdi></dd></div></dl>
                            <div class="ba-actions ba-row-actions">
                                <a class="ba-icon-button" :href="row.summary" :aria-label="labels.view+' '+row.name" :title="labels.view"><icon name="eye"/></a>
                                <a v-if="row.edit" class="ba-icon-button" :href="row.edit" :aria-label="labels.edit+' '+row.name" :title="labels.edit"><icon name="edit"/></a>
                                <button v-else-if="row.canManage" class="ba-icon-button" :aria-label="labels.edit+' '+row.name" :title="labels.edit" @click="openDialog('edit',[row])"><icon name="edit"/></button>
                                <button v-if="row.canManage" class="ba-icon-button" :aria-label="labels.more+' '+row.name" :title="labels.more" :aria-expanded="menu?.row.id===row.id" @click="openMenu(row,$event)"><icon name="more"/></button>
                            </div>
                        </article>
                    </div>
                </template>
                <footer v-if="total" class="ba-actions ba-pagination">
                    <button class="btn btn-light" :disabled="loading || current<=1" @click="load(current-1)">{{ labels.previous }}</button>
                    <span>{{ labels.page }} {{ count(current) }} / {{ count(last) }}</span>
                    <button class="btn btn-light" :disabled="loading || current>=last" @click="load(current+1)">{{ labels.next }}</button>
                </footer>
            </section>

            <aside v-if="selected.size" class="ba-bulk" aria-live="polite">
                <strong><icon name="check"/> {{ interpolate('selected',selected.size) }}</strong>
                <div class="ba-actions">
                    <button class="btn ba-outline" :disabled="!canManage || busy" @click="openDialog('status',[...selected.values()])"><icon name="refresh"/> {{ labels.change_status }}</button>
                    <button class="btn ba-outline" :disabled="busy" @click="exportRows(true)"><icon name="download"/> {{ labels.export_selected }}</button>
                    <button v-if="!config.vendor" class="btn ba-danger" :disabled="!canDelete || busy" @click="openDialog('delete',[...selected.values()])"><icon name="trash"/> {{ labels.delete_selected }}</button>
                    <button class="btn ba-reset" @click="selected.clear()">{{ labels.clear }}</button>
                </div>
            </aside>
            <template v-if="menu">
                <div class="ba-menu-dismiss" @click="closeMenu(true)"></div>
                <div ref="menuPanel" class="ba-menu" :style="{ top: menu.top+'px', right: menu.right+'px' }">
                    <button @click="openDialog('status',[menu.row],changeFor(menu.row))">{{ labels[(config.vendor ? changeFor(menu.row)==='active' : changeFor(menu.row)==='1')?'activate':'deactivate'] }}</button>
                    <button v-if="menu.row.canResend" :disabled="busy" @click="resend(menu.row)">{{ labels.resend }}</button>
                    <button v-if="menu.row.canDelete" class="ba-red" @click="openDialog('delete',[menu.row])">{{ labels.delete }}</button>
                </div>
            </template>
            <dialog ref="dialog" class="ba-dialog" aria-labelledby="ba-dialog-title" @cancel.prevent="!busy && dialog.close()">
                <form v-if="operation" @submit.prevent="applyDialog">
                    <header><h2 id="ba-dialog-title">{{ labels[operation.kind==='status'?'change_status':operation.kind] }}</h2>
                        <button type="button" class="ba-icon-button" :disabled="busy" :aria-label="labels.close" @click="dialog.close()"><icon name="close"/></button></header>
                    <p v-if="dialogError" class="ba-alert" role="alert">{{ dialogError }}</p>
                    <div v-if="operation.kind==='edit'" class="ba-edit-fields">
                        <label>{{ labels.name }}<input v-model="edit.name" required maxlength="100" autocomplete="name"></label>
                        <label>{{ labels.email }}<input v-model="edit.email" required type="email" maxlength="255" autocomplete="email"></label>
                        <label>{{ labels.mobile }}<input v-model="edit.mobile" type="tel" maxlength="32" autocomplete="tel"></label>
                        <label>{{ labels.address }}<textarea v-model="edit.address" rows="2" maxlength="2000" autocomplete="street-address"></textarea></label>
                    </div>
                    <template v-else-if="operation.kind==='status'"><p>{{ interpolate('status_confirm',operation.items.length) }}</p>
                        <label>{{ labels.status }}<select v-model="active"><option v-for="[value,key] in statusOptions" :key="value" :value="value">{{ labels[key] }}</option></select></label>
                    </template>
                    <p v-else>{{ interpolate('delete_confirm',operation.items.length) }}</p>
                    <footer class="ba-actions"><button type="button" class="btn btn-light" :disabled="busy" @click="dialog.close()">{{ labels.cancel }}</button>
                        <button type="submit" class="btn" :class="operation.kind==='delete'?'ba-danger':'btn-primary'" :disabled="busy">{{ operation.kind==='edit'?labels.save:labels.confirm }}</button></footer>
                </form>
            </dialog>
        </div>`,
};

document.getElementById('admin-buyer-directory').removeAttribute('aria-busy');
createApp(Workspace).mount('#admin-buyer-directory');
