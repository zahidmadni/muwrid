import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue';
import CatalogBrandLogo from './CatalogBrandLogo.js';
import CatalogPicker from './CatalogPicker.js';
import { requestCatalog, requestError } from './api.js';

const contentFields = ['name', 'slug', 'description', 'seo_title', 'seo_description'];
const limits = { name: 200, slug: 160, seo_title: 160, seo_description: 320 };

export default {
    components: { CatalogBrandLogo, CatalogPicker },
    props: {
        config: { type: Object, required: true },
        record: { type: Object, required: true },
    },
    emits: ['saved', 'cancel'],
    setup({ config, record }, { emit }) {
        const labels = config.labels;
        const product = config.kind === 'products';
        const category = config.kind === 'categories';
        const brandFields = config.kind === 'brands';
        const brandCreate = brandFields && !record.id;
        const visibleContentFields = brandFields ? ['name'] : contentFields;
        const languages = ref(config.locales.includes(config.locale) ? config.locale : config.defaultLocale);
        const translations = reactive(Object.fromEntries(config.locales.map((locale) => [
            locale,
            Object.fromEntries(contentFields.map((field) => [field, record.translations?.[locale]?.[field] ?? ''])),
        ])));
        const values = reactive({
            active: record.active ?? true,
            sort_order: record.sort_order ?? 0,
            sku: record.sku ?? '',
            category: record.category ?? '',
            price: record.price ?? '',
            unit: record.unit ?? '',
            stock_quantity: record.stock_quantity ?? '',
            illustration: record.illustration ?? 'paper',
            color: record.color ?? '#EDF2EA',
            remove_image: false,
        });
        const parent = ref(record.parentChoice ? [record.parentChoice] : []);
        const unit = ref(record.catalog_unit ? [record.catalog_unit] : []);
        const brand = ref(record.brand ? [record.brand] : []);
        const categories = ref(record.categories || []);
        const file = ref(null);
        const objectUrl = ref('');
        const errors = ref({});
        const problem = ref('');
        const saving = ref(false);
        const image = computed(() => objectUrl.value || (!values.remove_image ? record.image_url : null));
        const fieldLabel = (field, locale) => config.brandFieldLabels?.[locale]?.[field] || labels[field];
        const errorFor = (field) => errors.value[field]?.[0] || '';
        const categoryError = computed(() => Object.entries(errors.value).find(([key]) => key === 'category_ids' || key.startsWith('category_ids.'))?.[1][0]);
        const localizedErrors = computed(() => config.locales.map((locale) => ({
            locale,
            error: contentFields.some((field) => errorFor('translations.' + locale + '.' + field)),
        })));

        watch(file, (selected) => {
            if (objectUrl.value) URL.revokeObjectURL(objectUrl.value);
            objectUrl.value = selected && !brandFields ? URL.createObjectURL(selected) : '';
        });
        onBeforeUnmount(() => {
            if (objectUrl.value) URL.revokeObjectURL(objectUrl.value);
        });

        function fieldError(field, locale = languages.value) {
            return errorFor('translations.' + locale + '.' + field) || (locale === config.defaultLocale ? errorFor(field) : '');
        }

        function clearLocalizedError(field, locale) {
            delete errors.value['translations.' + locale + '.' + field];
            if (locale === config.defaultLocale) delete errors.value[field];
            if (!Object.keys(errors.value).length && problem.value === labels.field_errors) problem.value = '';
        }

        function formData() {
            const body = new FormData();
            if (record.id) body.set('_method', 'PUT');
            if (config.standalone) body.set('return_to_directory', '1');
            if (!brandFields || !record.id) body.set('active', values.active ? '1' : '0');
            body.set('remove_image', values.remove_image ? '1' : '0');
            for (const [locale, fields] of Object.entries(translations)) {
                for (const [key, value] of Object.entries(fields)) body.set('translations[' + locale + '][' + key + ']', value);
            }
            if (file.value) body.set('image', file.value);
            if (category) body.set('parent_id', parent.value[0]?.id ?? '');
            if (product) {
                for (const key of ['sku', 'category', 'price', 'unit', 'stock_quantity', 'illustration', 'color']) body.set(key, values[key]);
                for (const key of ['name', 'description']) body.set(key, translations[config.defaultLocale][key]);
                body.set('unit_id', unit.value[0]?.id ?? '');
                body.set('brand_id', brand.value[0]?.id ?? '');
                body.set('replace_categories', '1');
                categories.value.forEach(({ id }) => body.append('category_ids[]', id));
            } else {
                body.set('sort_order', values.sort_order);
            }
            return body;
        }

        async function save() {
            saving.value = true;
            errors.value = {};
            problem.value = '';
            try {
                const response = await requestCatalog(config.urls.index + (record.id ? '/' + record.id : ''), { method: 'POST', body: formData() });
                emit('saved', response.data);
            } catch (error) {
                if (error.status === 422) {
                    errors.value = error.errors;
                    const invalidLocale = config.locales.find((locale) => contentFields.some((field) => fieldError(field, locale)));
                    if (invalidLocale) languages.value = invalidLocale;
                    problem.value = labels.field_errors;
                } else {
                    problem.value = requestError(error, labels);
                }
            } finally {
                saving.value = false;
            }
        }

        return { labels, product, category, values, parent, brand, unit, categories, languages, translations, visibleContentFields, brandFields, brandCreate, fieldLabel,
            limits, image, file, errors, errorFor, categoryError, fieldError, clearLocalizedError, localizedErrors, problem, saving, save };
    },
    template: `
        <form class="catalog-form" :class="{ 'catalog-brand-create': brandCreate }" @submit.prevent="save" novalidate>
            <div v-if="!brandFields" class="catalog-editor-heading">
                <div v-if="!config.standalone">
                    <button v-if="config.permissions.view" type="button" class="text-link catalog-link-button" :disabled="saving" @click="$emit('cancel')">{{ labels.back }}</button>
                    <h2>{{ (record.id ? labels.update : labels.new)[config.kind] }}</h2>
                </div>
                <a v-else-if="config.permissions.view" class="btn btn-light" :href="config.urls.index">{{ labels.cancel }}</a>
                <button type="submit" class="btn btn-primary" :disabled="saving">{{ saving ? labels.saving : labels.save }}</button>
            </div>
            <p v-if="problem" role="alert" class="catalog-error">{{ problem }}</p>
            <fieldset :disabled="saving" class="catalog-form-layout">
                <div class="form-stack">
                    <section class="panel panel-body catalog-form-section">
                        <h3 v-if="!brandFields">{{ labels.translations }}</h3>
                        <catalog-brand-logo v-if="brandFields" :labels="labels" v-model="file" :existing="image"
                            :error="errorFor('image')" :disabled="saving">
                            <label v-if="record.image_url && !file" class="checkbox-label">
                                <input type="checkbox" v-model="values.remove_image"> {{ labels.remove_image }}
                            </label>
                        </catalog-brand-logo>
                        <div v-if="!brandFields" class="catalog-language" role="group" :aria-label="labels.translations">
                            <button v-for="item in localizedErrors" :key="item.locale" type="button" class="btn btn-light"
                                :aria-pressed="languages === item.locale" @click="languages = item.locale">
                                {{ labels.locales[item.locale] || item.locale }}
                                <span v-if="item.error" class="text-danger" :aria-label="labels.field_errors">●</span>
                            </button>
                        </div>
                        <p v-if="!brandFields" class="form-hint">{{ languages === config.defaultLocale ? labels.required_locale : labels.optional_locale }}</p>
                        <div :class="{ 'catalog-brand-languages': brandFields }">
                            <div v-for="locale in (brandFields ? config.locales : [languages])" :key="locale"
                                :class="{ 'catalog-brand-language-fields': brandFields }"
                                :lang="brandFields ? locale : undefined" :dir="brandFields ? (locale === 'ar' ? 'rtl' : 'ltr') : undefined">
                                <header v-if="brandFields" class="catalog-brand-language-heading">
                                    <h4 :lang="locale" dir="auto">{{ labels.native_locales[locale] || labels.locales[locale] || locale }}</h4>
                                    <small>{{ fieldLabel(locale === config.defaultLocale ? 'required_locale' : 'optional_locale', locale) }}</small>
                                </header>
                                <div class="form-stack">
                                    <label v-for="field in visibleContentFields" :key="field">
                                        <span>{{ fieldLabel(field, locale) }}<span v-if="brandFields && field === 'name' && locale === config.defaultLocale"
                                            class="catalog-brand-required" aria-hidden="true"> *</span></span>
                                        <textarea v-if="field === 'description' || field === 'seo_description'" v-model="translations[locale][field]"
                                            :rows="brandFields && field === 'description' ? 4 : 3" :lang="locale"
                                            :maxlength="limits[field] || (product ? 2000 : 5000)" :aria-invalid="!!fieldError(field, locale)"
                                            :aria-describedby="fieldError(field, locale) ? 'catalog-translation-error-' + locale + '-' + field : undefined"
                                            @input="clearLocalizedError(field, locale)" :dir="brandFields ? (locale === 'ar' ? 'rtl' : 'ltr') : 'auto'"></textarea>
                                        <input v-else v-model="translations[locale][field]" :maxlength="limits[field]" :lang="locale"
                                            :aria-invalid="!!fieldError(field, locale)" :aria-describedby="fieldError(field, locale) ? 'catalog-translation-error-' + locale + '-' + field : undefined"
                                            @input="clearLocalizedError(field, locale)" :required="field === 'name' && locale === config.defaultLocale"
                                            :dir="field === 'slug' ? 'ltr' : (brandFields ? (locale === 'ar' ? 'rtl' : 'ltr') : 'auto')">
                                        <small v-if="fieldError(field, locale)" :id="'catalog-translation-error-' + locale + '-' + field" class="text-danger">{{ fieldError(field, locale) }}</small>
                                    </label>
                                </div>
                            </div>
                        </div>
                        <footer v-if="brandFields" class="catalog-brand-form-actions">
                            <a v-if="config.permissions.view" class="btn btn-light" :href="config.urls.index">{{ labels.cancel }}</a>
                            <button type="submit" class="btn btn-primary" :disabled="saving">
                                {{ saving ? labels.saving : (brandCreate ? labels.new.brands : labels.save) }}
                            </button>
                        </footer>
                    </section>
                    <section v-if="product || category" class="panel panel-body catalog-form-section">
                        <h3>{{ labels.placement }}</h3>
                        <div v-if="product" class="form-stack">
                            <catalog-picker id="entry-categories" :label="labels.category_ids" :placeholder="labels.pick_categories" :labels="labels"
                                :url="config.urls.categories" v-model="categories" :disabled="saving" :error="categoryError" multiple></catalog-picker>
                            <catalog-picker id="entry-brand" :label="labels.brand_id" :placeholder="labels.no_brand" :labels="labels"
                                :url="config.urls.brands" v-model="brand" :disabled="saving" :error="errorFor('brand_id')"></catalog-picker>
                            <label>{{ labels.category }}<small>{{ labels.category_hint }}</small>
                                <input v-model="values.category" maxlength="100" :required="!categories.length" :aria-invalid="!!errorFor('category')" dir="auto">
                                <small v-if="errorFor('category')" class="text-danger">{{ errorFor('category') }}</small>
                            </label>
                        </div>
                        <catalog-picker v-else id="entry-parent" :label="labels.parent_id" :placeholder="labels.no_parent" :labels="labels"
                            :url="config.urls.categories" :params="{ parent: 1, exclude: record.id }" v-model="parent"
                            :disabled="saving" :error="errorFor('parent_id')"></catalog-picker>
                    </section>
                </div>
                <div v-if="!brandFields" class="form-stack">
                    <section v-if="product" class="panel panel-body catalog-form-section">
                        <h3>{{ labels.details }}</h3>
                        <div class="form-stack">
                            <catalog-picker id="entry-unit" :label="labels.unit_id" :placeholder="labels.no_unit" :labels="labels"
                                :url="config.urls.units" v-model="unit" :disabled="saving" :error="errorFor('unit_id')"></catalog-picker>
                            <label v-for="field in ['sku', 'price', 'unit']" :key="field">{{ labels[field] }}
                                <small v-if="field === 'unit'">{{ labels.unit_hint }}</small>
                                <input v-model="values[field]" :type="field === 'price' ? 'number' : 'text'" :step="field === 'price' ? '0.01' : undefined"
                                    :min="field === 'price' ? '0.01' : undefined" :maxlength="field === 'sku' ? 100 : 150" :aria-invalid="!!errorFor(field)" :required="field !== 'unit' || !unit.length">
                                <small v-if="errorFor(field)" class="text-danger">{{ errorFor(field) }}</small>
                            </label>
                            <label>{{ labels.stock_quantity }}
                                <input v-model="values.stock_quantity" type="number" min="0" max="4294967295" step="1"
                                    :aria-invalid="!!errorFor('stock_quantity')">
                                <small v-if="errorFor('stock_quantity')" class="text-danger">{{ errorFor('stock_quantity') }}</small>
                            </label>
                        </div>
                    </section>
                    <section class="panel panel-body catalog-form-section">
                        <h3>{{ labels.visibility }}</h3>
                        <div class="form-stack">
                            <img v-if="image" :src="image" alt="" class="catalog-image-preview">
                            <label>{{ labels.image }}
                                <input type="file" accept="image/jpeg,image/png,image/webp" :aria-invalid="!!errorFor('image')" @change="file = $event.target.files[0] || null">
                                <small>{{ labels.upload_hint }}</small><small v-if="errorFor('image')" class="text-danger">{{ errorFor('image') }}</small>
                            </label>
                            <label v-if="record.image_url && !file" class="checkbox-label"><input type="checkbox" v-model="values.remove_image"> {{ labels.remove_image }}</label>
                            <template v-if="product">
                                <label>{{ labels.illustration }}
                                    <select v-model="values.illustration"><option v-for="(label, key) in labels.illustrations" :key="key" :value="key">{{ label }}</option></select>
                                    <small v-if="errorFor('illustration')" class="text-danger">{{ errorFor('illustration') }}</small>
                                </label>
                                <label>{{ labels.color }}<input type="color" v-model="values.color"><small v-if="errorFor('color')" class="text-danger">{{ errorFor('color') }}</small></label>
                            </template>
                            <label v-else>{{ labels.sort_order }}<input type="number" min="0" max="1000000" v-model="values.sort_order" :aria-invalid="!!errorFor('sort_order')">
                                <small v-if="errorFor('sort_order')" class="text-danger">{{ errorFor('sort_order') }}</small>
                            </label>
                            <label class="checkbox-label"><input type="checkbox" v-model="values.active"> {{ labels.active }}</label>
                        </div>
                    </section>
                </div>
            </fieldset>
        </form>
    `,
};
