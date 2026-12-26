import { ref } from 'vue';
import { requestCatalog, requestError } from '../catalog/api.js';
import BannerForm from './BannerForm.js';

export default {
    components: { BannerForm },
    props: { config: { type: Object, required: true } },
    setup({ config }) {
        const { labels, icons } = config;
        const banners = ref(config.banners);
        const editor = ref(null);
        const errors = ref({});
        const actionError = ref('');
        const busy = ref(false);
        const name = banner => banner['title_' + config.locale] || labels.untitled;

        async function send(path, settings, message) {
            if (busy.value) return null;
            busy.value = true;
            actionError.value = '';
            try {
                const response = await requestCatalog(config.url + path, { csrfToken: config.csrf, ...settings });
                banners.value = response.data;
                document.dispatchEvent(new CustomEvent('success-toast', { detail: message }));
                return null;
            } catch (error) {
                return error;
            } finally {
                busy.value = false;
            }
        }

        async function act(...request) {
            const error = await send(...request);
            if (error) actionError.value = requestError(error, labels);
        }

        function open(banner = {}) {
            errors.value = {};
            actionError.value = '';
            editor.value = banner;
        }

        async function save(body) {
            if (busy.value) return;
            const { id } = editor.value;
            errors.value = {};
            // PHP reads uploaded files from POST only, so updates are sent as POST with the method spoofed.
            if (id) body.append('_method', 'PUT');
            const error = await send(id ? '/' + id : '', { method: 'POST', body }, labels.saved);
            if (!error) editor.value = null;
            else errors.value = error.status === 422 && Object.keys(error.errors).length ? error.errors : { form: [requestError(error, labels)] };
        }

        function move(index, step) {
            const order = banners.value.map(banner => banner.id);
            [order[index], order[index + step]] = [order[index + step], order[index]];
            act('/order', { method: 'PATCH', body: { order } }, labels.order_saved);
        }

        function toggle(banner) {
            act('/' + banner.id + '/status', { method: 'PATCH', body: { active: !banner.active } }, labels.saved);
        }

        function remove(banner) {
            if (window.confirm(labels.confirm_delete)) act('/' + banner.id, { method: 'DELETE' }, labels.deleted);
        }

        return { labels, icons, banners, editor, errors, actionError, busy, name, open, save, move, toggle, remove };
    },
    template: `
        <section class="panel" :aria-label="labels.title">
            <div class="warehouse-toolbar">
                <button class="btn btn-primary warehouse-create banner-add" type="button" @click="open()"><span class="warehouse-create-icon" aria-hidden="true" v-html="icons.plus"></span> {{ labels.add }}</button>
            </div>
            <p v-if="actionError" class="warehouse-message text-danger" role="alert">{{ actionError }}</p>
            <div class="table-wrap" :aria-busy="busy">
                <table class="warehouse-table banner-table">
                    <thead>
                        <tr>
                            <th scope="col" class="banner-column-order">{{ labels.order }}</th>
                            <th scope="col">{{ labels.banner }}</th>
                            <th scope="col" class="banner-column-link">{{ labels.link }}</th>
                            <th scope="col" class="banner-column-status">{{ labels.status }}</th>
                            <th scope="col" class="banner-column-actions">{{ labels.actions }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(banner, index) in banners" :key="banner.id">
                            <td>
                                <div class="banner-order">
                                    <button class="icon-button is-up" type="button" :aria-label="labels.move_up" :title="labels.move_up" :disabled="busy || index === 0" @click="move(index, -1)" v-html="icons.chevron"></button>
                                    <button class="icon-button is-down" type="button" :aria-label="labels.move_down" :title="labels.move_down" :disabled="busy || index === banners.length - 1" @click="move(index, 1)" v-html="icons.chevron"></button>
                                </div>
                            </td>
                            <th scope="row">
                                <div class="banner-summary">
                                    <img :src="banner.image_url" alt="" loading="lazy">
                                    <bdi class="warehouse-cell-value" :title="name(banner)">{{ name(banner) }}</bdi>
                                </div>
                            </th>
                            <td>
                                <a v-if="banner.link" class="text-link warehouse-cell-value banner-link" :href="banner.href" target="_blank" rel="noopener noreferrer" dir="ltr" :title="banner.link">{{ banner.link }}</a>
                                <template v-else>—</template>
                            </td>
                            <td>
                                <button class="warehouse-switch" type="button" role="switch" :aria-checked="banner.active"
                                    :aria-label="labels.status_for.replace(':name', () => name(banner))" :disabled="busy" @click="toggle(banner)"></button>
                            </td>
                            <td>
                                <div class="warehouse-actions">
                                    <button class="icon-button warehouse-edit" type="button" :aria-label="labels.edit" :title="labels.edit" :disabled="busy" @click="open(banner)" v-html="icons.pencil"></button>
                                    <button class="icon-button warehouse-delete" type="button" :aria-label="labels.delete" :title="labels.delete" :disabled="busy" @click="remove(banner)" v-html="icons.trash"></button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!banners.length"><td colspan="5">{{ labels.empty }}</td></tr>
                    </tbody>
                </table>
            </div>
        </section>
        <BannerForm v-if="editor" :banner="editor" :labels="labels" :icons="icons" :errors="errors" :saving="busy" @close="editor = null" @save="save" />
    `,
};
