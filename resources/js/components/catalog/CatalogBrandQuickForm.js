import { ref } from 'vue';
import CatalogPicker from './CatalogPicker.js';
import CatalogBrandLogo from './CatalogBrandLogo.js';
import { requestCatalog, requestError } from './api.js';

export default {
    components: { CatalogBrandLogo, CatalogPicker },
    props: ['labels', 'url', 'record', 'kind', 'parentUrl', 'parentSeed'],
    emits: ['saved', 'cancel'],
    setup({ labels, url, record, kind, parentSeed }, { emit }) {
        const category = kind === 'categories';
        const namePrefix = category ? 'category' : (kind === 'units' ? 'unit' : 'brand');
        const initialParent = record?.parentChoice || parentSeed;
        const parent = ref(initialParent ? [initialParent] : []);
        const parentError = ref('');
        const english = ref(record?.translations?.en?.name ?? '');
        const arabic = ref(record?.translations?.ar?.name ?? '');
        const removeLogo = ref(false);
        const error = ref('');
        const englishInput = ref(null);
        const saving = ref(false);
        const logo = ref(null);
        const logoError = ref('');
        const logoRevision = ref(0);

        async function submit() {
            saving.value = true;
            error.value = '';
            logoError.value = '';
            parentError.value = '';
            const body = new FormData();
            const translations = {
                ...record?.translations,
                en: { ...record?.translations?.en, name: english.value },
                ar: { ...record?.translations?.ar, name: arabic.value },
            };
            for (const [locale, fields] of Object.entries(translations)) {
                for (const [field, value] of Object.entries(fields)) {
                    body.set('translations[' + locale + '][' + field + ']', value ?? '');
                }
            }
            if (record) body.set('_method', 'PUT');
            if (category) body.set('parent_id', parent.value[0]?.id ?? '');
            if (!record) body.set('active', '1');
            body.set('sort_order', record?.sort_order ?? 0);
            if (removeLogo.value) body.set('remove_image', '1');
            if (logo.value) body.set('image', logo.value);
            try {
                await requestCatalog(record ? url + '/' + record.id : url, { method: 'POST', body });
                logo.value = null;
                logoRevision.value++;
                english.value = '';
                arabic.value = '';
                emit('saved');
                if (!record) englishInput.value?.focus();
            } catch (exception) {
                logoError.value = exception.errors?.image?.[0] || '';
                parentError.value = exception.errors?.parent_id?.[0] || '';
                if (!(logoError.value || parentError.value) || Object.keys(exception.errors || {}).some(key => !['image', 'parent_id'].includes(key))) {
                    error.value = requestError(exception, labels);
                }
            } finally {
                saving.value = false;
            }
        }

        return { english, arabic, englishInput, error, saving, submit, logo, logoError, logoRevision, removeLogo, category, namePrefix, parent, parentError };
    },
    template: `
        <section class="panel catalog-brand-quick">
            <h2>{{ (record ? labels.update : labels.new)[kind] }}</h2>
            <form class="form-stack" @submit.prevent="submit">
                <catalog-brand-logo :key="logoRevision" :labels="labels" v-model="logo"
                    :generic-image="kind !== 'brands'" :existing="removeLogo ? null : record?.image_url" :error="logoError" :disabled="saving">
                    <label v-if="record?.image_url && !logo" class="checkbox-label">
                        <input type="checkbox" v-model="removeLogo" :disabled="saving"> {{ labels.remove_image }}
                    </label>
                </catalog-brand-logo>
                <label for="quick-brand-en">{{ labels[namePrefix + '_name_en'] }}
                    <input id="quick-brand-en" ref="englishInput" v-model="english" lang="en" dir="ltr" maxlength="200" required :readonly="saving">
                </label>
                <label for="quick-brand-ar">{{ labels[namePrefix + '_name_ar'] }}
                    <input id="quick-brand-ar" v-model="arabic" lang="ar" dir="rtl" maxlength="200" :readonly="saving">
                </label>
                <div v-if="category" class="catalog-quick-category-parent">
                    <catalog-picker id="quick-category-parent" :label="labels.parent_id" :placeholder="labels.no_parent"
                        :labels="labels" :url="parentUrl" :params="{ parent: 1, exclude: record?.id }"
                        v-model="parent" :error="parentError" :disabled="saving"></catalog-picker>
                    <a v-if="record && !saving" class="text-link catalog-category-settings-link"
                        :href="url + '/' + record.id + '/edit'">{{ labels.category_more_settings }}</a>
                </div>
                <p v-if="error" class="catalog-error" role="alert">{{ error }}</p>
                <div class="catalog-brand-quick-actions">
                    <button v-if="record" type="button" class="btn btn-light" :disabled="saving" @click="$emit('cancel')">{{ labels.cancel }}</button>
                    <button type="submit" class="btn btn-primary" :disabled="saving">{{ saving ? labels.saving : (record ? labels.save : labels.new[kind]) }}</button>
                </div>
            </form>
        </section>
    `,
};
