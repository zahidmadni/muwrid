import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import EditorField from './EditorField.js';
import EditorLookup from './EditorLookup.js';
import EditorMedia from './EditorMedia.js';
import EditorPreview from './EditorPreview.js';
import EditorTags from './EditorTags.js';
import EditorVariants from './EditorVariants.js';
import './product-editor.css';

const DIMENSIONS = ['weight_kg', 'length_cm', 'width_cm', 'height_cm'];
const NOTES = ['vendor_remarks', 'admin_notes'];
const DESCRIPTIONS = ['description_en', 'description_ar'];
const LOOKUPS = {
    vendor_id: 'vendors', primary_category_id: 'categories', subcategory_id: 'categories', brand_id: 'brands', unit_id: 'units',
};
const DEFAULTS = { available: true, minimum_order: 1 };
const NUMBERS = ['minimum_order', 'units_per_carton', 'stock_quantity'];
const VARIANT_FIELDS = ['vendor_sku', 'barcode', 'vendor_cost', 'price', ...DIMENSIONS];

function moneyCents(value) {
    if (value === '' || value === null || value === undefined || !/^\d{1,6}(?:\.\d{1,2})?$/.test(value)) return null;
    const [whole, fraction = ''] = String(value).split('.');
    return Number(whole) * 100 + Number(fraction.padEnd(2, '0'));
}

function formattedDescription(value) {
    const escaped = value.replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;');
    return escaped.replace(/\*\*([^*\n]+)\*\*/g, '<strong>$1</strong>')
        .replace(/\*([^*\n]+)\*/g, '<em>$1</em>').replace(/^- /gm, '• ').replaceAll('\n', '<br>');
}

export default {
    components: { EditorField, EditorLookup, EditorMedia, EditorPreview, EditorTags, EditorVariants },
    props: ['record', 'options', 'labels', 'permissions', 'vendor', 'errors', 'busy', 'saved', 'api', 'urls', 'locale', 'uploadProgress'],
    emits: ['save', 'load-options'],
    setup(props, { emit }) {
        const copy = props.labels.editor;
        const fields = ['name_en', 'name_ar', ...DESCRIPTIONS, 'sku', 'vendor_sku', 'barcode', ...Object.keys(LOOKUPS),
            'vendor_cost', 'price', 'stock_quantity', 'available', 'minimum_order', 'units_per_carton', ...DIMENSIONS, ...NOTES];
        const initial = field => props.record[field] ?? DEFAULTS[field] ?? '';
        const values = reactive(Object.fromEntries(fields.map(field => [field, initial(field)])));
        const media = ref((props.record.gallery_ids ?? []).map(id => ({
            key: id, url: props.record.gallery_urls?.[id] ?? `${props.urls.index}/${props.record.id}/images/${id}`,
        })));
        const variants = reactive(JSON.parse(JSON.stringify(props.record.variants ?? props.record.duplicate_variants ?? [])));
        const stock = reactive({ ...props.record.variant_stock });
        const initialVariants = JSON.stringify(variants);
        const initialStock = JSON.stringify(stock);
        const variantType = ref(variants.length > 0);
        const originalType = variantType.value;
        const tags = ref([...(props.record.tags ?? [])]);
        const initialTags = JSON.stringify(props.record.duplicate ? [] : tags.value);
        const imageError = ref('');
        let nextLocalImage = 0;
        const localErrors = ref({});
        const language = ref(props.locale === 'ar' ? 'ar' : 'en');
        const descriptionField = computed(() => 'description_' + language.value);
        const showFormatted = ref(Boolean(values[descriptionField.value]));
        const previewDialog = ref(null);
        const decisionDialog = ref(null);
        const entryDialog = ref(null);
        const entryField = ref('');
        const entryNames = reactive({ en: '', ar: '' });
        const extraChoices = reactive({ categories: [], brands: [] });
        const entryError = ref('');
        const decision = ref('');
        const reason = ref('');
        const actionBusy = ref(false);
        const actionError = ref('');
        const audit = ref(null);
        const auditNext = ref(1);
        const auditBusy = ref(false);
        const auditError = ref('');
        const leaving = ref(false);
        const canEditVariants = props.vendor || (props.permissions.cost && props.permissions.price);
        const status = computed(() => props.record.approval_status ?? 'draft');
        const awaitingNew = computed(() => props.vendor && status.value === 'pending');
        const pendingChange = computed(() => props.vendor && props.record.requests?.some(request => request.status === 'pending'));
        const restricted = computed(() => awaitingNew.value || pendingChange.value);
        const isDraft = computed(() => status.value === 'draft');
        const organization = computed(() => [
            ...(!props.vendor ? ['vendor_id'] : []), 'primary_category_id', 'subcategory_id', 'brand_id',
        ]);
        const variantLock = computed(() => restricted.value || !canEditVariants);
        const mediaLock = computed(() => restricted.value || (variants.length > 0 && !canEditVariants));
        const ready = computed(() => Boolean(props.options) && !props.busy && !actionBusy.value);
        const validation = computed(() => ({ ...props.errors, ...localErrors.value }));
        const galleryChanged = computed(() => JSON.stringify(media.value.map(item => item.key)) !== JSON.stringify(props.record.gallery_ids ?? []));
        const variantsChanged = computed(() => JSON.stringify(variants) !== initialVariants);
        const stockChanged = computed(() => JSON.stringify(stock) !== initialStock);
        const tagsChanged = computed(() => JSON.stringify([...tags.value].sort()) !== JSON.stringify(JSON.parse(initialTags).sort()));
        const dirty = computed(() => galleryChanged.value || tagsChanged.value || variantsChanged.value || stockChanged.value || variantType.value !== originalType
            || fields.some(field => values[field] !== initial(field)));
        const priceCents = computed(() => {
            if (!variantType.value) return moneyCents(values.price);
            const prices = variants.filter(row => row.enabled).map(row => moneyCents(row.price)).filter(price => price > 0);
            return prices.length ? Math.min(...prices) : null;
        });
        const previewPrice = computed(() => priceCents.value > 0 ? formatMoney(priceCents.value) : '');
        const grossProfit = computed(() => {
            const cost = moneyCents(values.vendor_cost);
            return props.permissions.cost && !props.vendor && cost !== null && priceCents.value !== null ? priceCents.value - cost : null;
        });
        const groups = computed(() => [
            { id: 'information', label: copy.information, required: true, done: ['name_en', 'name_ar', ...DESCRIPTIONS].every(field => Boolean(values[field].trim())) },
            { id: 'media', label: copy.media, done: Boolean(media.value.length || props.record.legacy_image) },
            { id: 'organization', label: copy.association, required: true, done: Boolean((props.vendor || values.vendor_id || props.record.id && !isDraft.value) && values.primary_category_id) },
            { id: 'identification', label: copy.identification, required: Boolean(!variantType.value && (props.vendor || values.vendor_id)),
                done: variantType.value
                    ? variants.some(row => row.enabled) && variants.filter(row => row.enabled).every(row => Boolean(row.vendor_sku?.trim() || row.sku))
                    : Boolean(values.vendor_sku.trim() || (!(props.vendor || values.vendor_id) && (values.sku.trim() || values.barcode.trim()))) },
            { id: variantType.value ? 'variants' : 'pricing', label: variantType.value ? copy.variants : copy.pricing,
                required: Boolean(variantType.value || props.vendor || values.vendor_id),
                done: variantType.value ? variants.some(row => row.enabled) && variants.filter(row => row.enabled).every(row =>
                    (!props.vendor && !values.vendor_id) || (row.vendor_sku && moneyCents(row.vendor_cost) !== null || !props.permissions.cost))
                    : props.permissions.cost && (props.vendor || values.vendor_id) ? moneyCents(values.vendor_cost) !== null : Boolean(priceCents.value) },
            { id: variantType.value ? 'variants' : 'inventory', label: copy.inventory,
                done: variantType.value ? variants.some(row => row.enabled && present(stock[row.id])) : present(values.stock_quantity) },
            { id: 'packaging', label: copy.shipping_details, required: true, done: Boolean(values.unit_id && Number(values.minimum_order) >= 1) },
            { id: 'packaging', label: DIMENSIONS.map(field => props.labels.fields[field]).join(' / '), done: DIMENSIONS.every(field => present(values[field])) },
        ]);
        const completeness = computed(() => Math.round(100 * groups.value.filter(group => group.done).length / groups.value.length));
        const preview = computed(() => {
            const firstName = language.value === 'ar' ? values.name_ar : values.name_en;
            return {
                image: media.value[0]?.url ?? props.record.legacy_image, name: firstName || values.name_en || values.name_ar,
                description: formattedDescription(values[descriptionField.value]), price: previewPrice.value,
                category: optionName('subcategory_id') || optionName('primary_category_id'), brand: optionName('brand_id'),
                variantCount: variants.filter(row => row.enabled).length,
                variants: variants.filter(row => row.enabled).map(row => row.options.map(option => option.value).join(' / ')),
                available: variantType.value ? variants.some(row => row.enabled && (stock[row.id] == null || Number(stock[row.id]) > 0))
                    : values.available && (values.stock_quantity === '' || Number(values.stock_quantity) > 0),
                packaging: [
                    values.minimum_order !== '' && `${props.labels.fields.minimum_order} · ${values.minimum_order} ${optionName('unit_id')}`,
                    values.units_per_carton !== '' && `${props.labels.fields.units_per_carton} · ${values.units_per_carton}`,
                ].filter(Boolean),
            };
        });
        const format = new Intl.NumberFormat(props.locale, { style: 'currency', currency: 'SAR', currencyDisplay: 'code' });
        const dateFormat = new Intl.DateTimeFormat(props.locale, { dateStyle: 'medium', timeStyle: 'short' });

        function present(value) {
            return value !== '' && value !== null && value !== undefined;
        }
        function formatMoney(cents) {
            return cents === null ? '—' : format.format(cents / 100);
        }
        function date(value) {
            return value ? dateFormat.format(new Date(value)) : '—';
        }
        function choices(field) {
            const kind = LOOKUPS[field];
            const options = [...(props.options?.[kind] ?? []), ...(extraChoices[kind] ?? [])];
            if (field === 'primary_category_id') return options.filter(option => !option.parent_id);
            if (field === 'subcategory_id') return options.filter(option => String(option.parent_id) === String(values.primary_category_id));
            return options;
        }
        function fallback(field) {
            if (!values[field] || values[field] !== initial(field)) return null;
            const names = { vendor_id: 'vendor_name', primary_category_id: 'category_name', subcategory_id: 'subcategory_name', brand_id: 'brand_name', unit_id: 'unit_name' };
            return props.record[names[field]] ? { name: props.record[names[field]], code: field === 'vendor_id' ? props.record.vendor_code : undefined } : null;
        }
        function optionName(field) {
            return choices(field).find(option => String(option.id) === String(values[field]))?.name ?? fallback(field)?.name ?? '';
        }
        function updateLookup(field, value) {
            if (field === 'primary_category_id' && values[field] !== value) values.subcategory_id = '';
            values[field] = value;
            delete localErrors.value[field];
        }
        function locked(field) {
            return restricted.value && !['stock_quantity', 'available', 'vendor_remarks'].includes(field);
        }
        function formatText(action) {
            const control = document.getElementById('product-field-' + descriptionField.value);
            const { selectionStart: start, selectionEnd: end } = control;
            const text = control.value.slice(start, end);
            const token = { bold: '**', italic: '*' }[action];
            const content = token ? token + text + token : text.split('\n').map((line, index) => (action === 'bullet_list' ? '- ' : (index + 1) + '. ') + line).join('\n');
            if (control.value.length - (end - start) + content.length > 2000) return;
            values[descriptionField.value] = control.value.slice(0, start) + content + control.value.slice(end);
            nextTick(() => {
                control.focus();
                control.setSelectionRange(start + (token?.length ?? content.length), token ? start + token.length + text.length : start + content.length);
            });
        }
        function localImage(file) {
            if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 2097152) {
                imageError.value = copy.media_invalid;
                return null;
            }
            return { key: 'local-' + ++nextLocalImage, url: URL.createObjectURL(file), file };
        }
        function add(files) {
            imageError.value = '';
            if (mediaLock.value) return;
            for (const file of files) {
                if (media.value.length === 8) {
                    imageError.value = copy.media_limit;
                    break;
                }
                const item = localImage(file);
                if (item) media.value.push(item);
            }
        }
        function replace(index, file) {
            imageError.value = '';
            const item = localImage(file);
            if (item) {
                const old = media.value[index];
                for (const row of variants.filter(row => row.image_id === old.key)) row.image_id = item.key;
                if (old.file) URL.revokeObjectURL(old.url);
                media.value[index] = item;
            }
        }
        function remove(index) {
            const [item] = media.value.splice(index, 1);
            for (const row of variants.filter(row => row.image_id === item.key)) row.image_id = null;
            if (item.file) URL.revokeObjectURL(item.url);
        }
        function move(from, to) {
            if (from === to) return;
            const [item] = media.value.splice(from, 1);
            media.value.splice(to, 0, item);
        }
        function setType(value) {
            if (!value && variants.length) {
                variants.splice(0);
                Object.keys(stock).forEach(key => delete stock[key]);
            }
            variantType.value = value;
        }
        function includeField(field, submit) {
            if (props.vendor && ['sku', 'vendor_id', 'admin_notes', 'price'].includes(field)) return false;
            if (locked(field)) return false;
            if (field === 'vendor_cost' && !props.permissions.cost || field === 'price' && !props.permissions.price) return false;
            if (['stock_quantity', 'available'].includes(field) && !props.permissions.stock) return false;
            if (variantType.value && ['vendor_sku', 'barcode', 'vendor_cost', 'price', 'stock_quantity', 'available'].includes(field)) return false;
            return values[field] !== initial(field) || !props.record.id || (submit && status.value !== 'approved' && !restricted.value && props.vendor);
        }
        function save(intent) {
            if (!ready.value) return;
            const draft = intent === 'draft';
            const submit = !draft && !restricted.value;
            const nextErrors = {};
            if ((draft || submit) && variantType.value && !variants.some(row => row.enabled)) nextErrors.variants = [copy.enabled_variant_required];
            if ((draft || submit) && !props.vendor && !props.record.vendor_id && !values.vendor_id && isDraft.value) {
                nextErrors.vendor_id = [props.labels.fields.vendor_id + ' · ' + copy.required];
            }
            if (draft) {
                const requiredFields = ['name_en', 'name_ar', ...DESCRIPTIONS, 'primary_category_id', 'unit_id', 'minimum_order'];
                if (!variantType.value && (props.vendor || values.vendor_id)) {
                    requiredFields.push('vendor_sku');
                    if (props.permissions.cost) requiredFields.push('vendor_cost');
                }
                for (const field of requiredFields) {
                    if (!String(values[field] ?? '').trim()) {
                        nextErrors[field] = [props.labels.fields[field] + ' · ' + copy.required];
                    }
                }
            }
            localErrors.value = nextErrors;
            if (Object.keys(nextErrors).length) return;
            const payload = {};
            for (const field of fields.filter(field => includeField(field, submit))) {
                const value = values[field];
                payload[field] = value === '' ? null : NUMBERS.includes(field) && /^\d+$/.test(value) ? Number(value) : value;
            }
            const files = [];
            const images = new Map(media.value.map(item => {
                if (item.file) files.push(item.file);
                return [item.key, item.file ? -files.length : item.key];
            }));
            if (galleryChanged.value && !mediaLock.value) payload.gallery_ids = [...images.values()];
            if (!variantLock.value && (variantsChanged.value || (!props.record.id && variants.length))) {
                payload.variants = variants.map(row => {
                    const result = { id: row.id, options: row.options, enabled: row.enabled, image_id: images.get(row.image_id) ?? null };
                    for (const field of VARIANT_FIELDS) {
                        if (field !== 'price' || !props.vendor) result[field] = row[field] === '' ? null : row[field];
                    }
                    return result;
                });
            }
            if (props.permissions.stock && stockChanged.value) {
                const live = new Set((props.record.variants ?? []).map(row => row.id));
                const keys = restricted.value ? Object.keys(stock).filter(id => live.has(id)) : Object.keys(stock);
                payload.variant_stock = Object.fromEntries(keys.map(id => [id, stock[id] === '' ? null : stock[id]]));
            }
            if (!props.vendor && tagsChanged.value) payload.tags = tags.value;
            if (props.vendor) payload.submit = submit;
            else if (isDraft.value) payload.draft = draft;
            emit('save', { payload, files: !mediaLock.value ? files : [], draft });
        }
        function dismiss(event) {
            if (props.busy || actionBusy.value || (dirty.value && !window.confirm(props.labels.discard))) {
                event.preventDefault();
                return;
            }
            leaving.value = true;
        }
        function beforeLeave(event) {
            if (!dirty.value || props.saved || leaving.value) return;
            event.preventDefault();
            event.returnValue = '';
        }
        function goTo(section) {
            const target = document.getElementById('product-section-' + section);
            target?.scrollIntoView({ block: 'start' });
            target?.focus({ preventScroll: true });
        }
        function entryUrl(field) {
            if (field === 'vendor_id') return null;
            if (field === 'subcategory_id' && !values.primary_category_id) return null;
            return field === 'brand_id' ? props.urls.createBrand : props.urls.createCategory;
        }
        function openEntry(field) {
            entryField.value = field;
            Object.assign(entryNames, { en: '', ar: '' });
            entryError.value = '';
            entryDialog.value.showModal();
        }
        async function createEntry() {
            if (!ready.value || !entryNames.en.trim()) return;
            actionBusy.value = true;
            entryError.value = '';
            const field = entryField.value;
            const kind = LOOKUPS[field];
            try {
                const { data } = await props.api(entryUrl(field), {
                    method: 'POST',
                    body: {
                        translations: { en: { name: entryNames.en }, ar: { name: entryNames.ar } },
                        active: true, sort_order: 0,
                        ...(field === 'subcategory_id' ? { parent_id: values.primary_category_id } : {}),
                    },
                });
                extraChoices[kind].push(data);
                updateLookup(field, data.id);
                entryDialog.value.close();
            } catch (error) {
                entryError.value = Object.values(error.errors ?? {}).flat()[0] ?? props.labels.failed;
            } finally {
                actionBusy.value = false;
            }
        }
        function showPreview() {
            previewDialog.value.showModal();
        }
        async function changeStatus(patch) {
            if (!ready.value || dirty.value) return;
            actionBusy.value = true;
            actionError.value = '';
            try {
                await props.api(`${props.urls.index}/${props.record.id}/control`, { method: 'PATCH', body: patch });
                window.location.reload();
            } catch (error) {
                actionError.value = Object.values(error.errors ?? {}).flat()[0] ?? props.labels.failed;
            } finally {
                actionBusy.value = false;
            }
        }
        function openDecision(value) {
            decision.value = value;
            reason.value = '';
            actionError.value = '';
            decisionDialog.value.showModal();
        }
        async function review() {
            if (!ready.value || dirty.value) return;
            const request = props.record.requests.find(item => item.status === 'pending');
            if (!request) return;
            actionBusy.value = true;
            actionError.value = '';
            try {
                await props.api(props.urls.review, { method: 'POST', body: { ids: [request.id], decision: decision.value, reason: reason.value } });
                window.location.reload();
            } catch (error) {
                actionError.value = Object.values(error.errors ?? {}).flat()[0] ?? props.labels.failed;
            } finally {
                actionBusy.value = false;
            }
        }
        async function loadActivity() {
            if (auditBusy.value || !auditNext.value) return;
            auditBusy.value = true;
            auditError.value = '';
            try {
                const result = await props.api(`${props.urls.index}/${props.record.id}/activity?page=${auditNext.value}`);
                audit.value = [...(audit.value ?? []), ...result.data];
                auditNext.value = result.current_page < result.last_page ? result.current_page + 1 : 0;
            } catch {
                auditError.value = copy.activity_failed;
            } finally {
                auditBusy.value = false;
            }
        }
        function displayValue(field, value) {
            if (value === null || value === undefined || value === '') return '—';
            if (field === 'price' || field === 'vendor_cost') return formatMoney(value);
            if (field === 'tags') return value.map(tag => '#' + tag).join('  ');
            if (Array.isArray(value) || typeof value === 'object') return JSON.stringify(value, null, 2);
            return props.labels.statuses[value] ?? String(value);
        }

        watch(validation, async errors => {
            const field = Object.keys(errors)[0];
            if (!field) return;
            if (DESCRIPTIONS.includes(field)) {
                language.value = field.endsWith('_ar') ? 'ar' : 'en';
                showFormatted.value = false;
            }
            await nextTick();
            const target = document.getElementById('product-field-' + field);
            if (target) {
                target.closest('details')?.setAttribute('open', '');
                target.focus({ preventScroll: true });
                target.scrollIntoView({ block: 'center' });
            } else if (/^variant/.test(field)) {
                goTo('variants');
            } else if (/^(gallery|uploads)/.test(field)) {
                goTo('media');
            } else {
                document.getElementById('product-editor-error')?.scrollIntoView({ block: 'center' });
            }
        });
        onMounted(() => window.addEventListener('beforeunload', beforeLeave));
        onBeforeUnmount(() => {
            window.removeEventListener('beforeunload', beforeLeave);
            for (const item of media.value.filter(item => item.file)) URL.revokeObjectURL(item.url);
        });

        return { copy, values, tags, validation, organization, choices, fallback, updateLookup, locked, language, descriptionField,
            showFormatted, formattedDescription, formatText, media, mediaLock, imageError, add, replace, remove, move,
            variants, stock, variantType, variantLock, canEditVariants, setType, status, isDraft, restricted, ready, dirty, save, dismiss,
            groups, completeness, preview, previewDialog, showPreview, formatMoney, priceCents, grossProfit,
            dimensions: DIMENSIONS, notes: NOTES, goTo, decisionDialog, decision, reason, openDecision, review, changeStatus,
            entryDialog, entryField, entryNames, entryError, entryUrl, openEntry, createEntry, actionBusy, actionError, audit, auditNext, auditBusy, auditError, loadActivity, date, displayValue,
            decisionLabels: { approved: copy.approve, rejected: copy.reject, changes_requested: copy.request_changes },
        };
    },
    template: `
        <form class="pe-workspace" novalidate @submit.prevent="save('submit')">
            <header class="pe-header">
                <div class="pe-heading">
                    <nav class="pe-breadcrumb" :aria-label="labels.catalogue_label">
                        <span>{{ labels.catalogue_label }}</span><span aria-hidden="true">/</span>
                        <a :href="urls.index" @click="dismiss">{{ copy.products }}</a><span aria-hidden="true">/</span>
                        <span aria-current="page">{{ record.id ? labels.edit : labels.create }}</span>
                    </nav>
                    <div><h2>{{ record.id ? labels.edit : labels.create }}</h2><span :class="['pe-badge', 'pe-status-'+status]">{{ labels.statuses[status] }}</span></div>
                </div>
                <div class="pe-header-actions">
                    <a class="pe-cancel" :href="urls.index" @click="dismiss">{{ copy.cancel }}</a>
                    <button v-if="isDraft && !restricted" type="button" class="btn btn-light" :disabled="!ready" @click="save('draft')">{{ labels.save_draft }}</button>
                    <button type="button" class="btn btn-light" @click="showPreview">{{ copy.preview }}</button>
                    <button type="submit" class="btn btn-primary pe-save" :disabled="!ready">
                        {{ busy ? copy.saving : restricted ? copy.pending_save : vendor ? (['rejected','changes_requested'].includes(status) ? copy.resubmit : labels.submit) : record.id && !isDraft ? copy.save_changes : copy.save_product }}
                    </button>
                </div>
                <div v-if="uploadProgress!==null" class="pe-upload-progress" role="status">
                    <span>{{ copy.uploading }} · {{ uploadProgress }}%</span><progress :aria-label="copy.uploading" :value="uploadProgress" max="100"></progress>
                </div>
            </header>
            <div v-if="Object.keys(validation).length" id="product-editor-error" class="pe-form-alert" role="alert">{{ Object.values(validation).flat()[0] }}</div>
            <div v-if="!options && !validation.options" class="pe-options-loading" role="status">{{ labels.loading }}</div>
            <div v-else-if="!options" class="pe-options-loading"><button type="button" class="btn btn-light" @click="$emit('load-options')">{{ copy.retry }}</button></div>
            <p v-if="record.duplicate" class="pe-context">{{ copy.duplicate_hint }}</p>
            <div class="pe-layout">
                <div class="pe-main">
                    <section id="product-section-information" class="pe-card pe-information" tabindex="-1">
                        <h3>{{ copy.information }}</h3>
                        <div class="pe-grid">
                            <editor-field v-for="field in ['name_en','name_ar']" :key="field" :field="field" :label="labels.fields[field]"
                                v-model="values[field]" :disabled="locked(field)" :error="validation[field]?.[0]" :dir="field==='name_ar'?'rtl':'ltr'" maxlength="200" required />
                        </div>
                        <div class="pe-description-title">
                            <label :for="'product-field-'+descriptionField">{{ copy.description }} *</label>
                            <div class="pe-segment" role="group" :aria-label="copy.description_language">
                                <button v-for="lang in ['en','ar']" :key="lang" type="button" :aria-pressed="language===lang" @click="language=lang">{{ lang.toUpperCase() }}<span v-if="validation['description_'+lang]" class="pe-error"> *</span></button>
                            </div>
                        </div>
                        <div class="pe-description-editor" :class="{'pe-invalid':validation[descriptionField]}">
                            <div class="pe-format-toolbar" v-if="!restricted">
                                <button v-for="action in ['bold','italic','bullet_list','numbered_list']" :key="action" type="button"
                                    :disabled="showFormatted" :aria-label="copy[action]" :title="copy[action]" @mousedown.prevent @click="formatText(action)">
                                    <strong v-if="action==='bold'">B</strong><em v-else-if="action==='italic'">I</em>
                                    <span v-else-if="action==='bullet_list'">☷</span><span v-else>≡</span>
                                </button>
                                <button class="pe-format-preview" type="button" :aria-pressed="showFormatted" @click="showFormatted=!showFormatted">{{ showFormatted ? copy.edit_description : copy.formatting_preview }}</button>
                            </div>
                            <div v-if="showFormatted" class="pe-description-display" :dir="language==='ar'?'rtl':'ltr'" v-html="formattedDescription(values[descriptionField])"></div>
                            <textarea v-else :id="'product-field-'+descriptionField" v-model="values[descriptionField]" :dir="language==='ar'?'rtl':'ltr'"
                                :lang="language" :aria-label="labels.fields[descriptionField]" :placeholder="copy.enter_description" rows="3"
                                maxlength="2000" :disabled="restricted" aria-required="true" :aria-invalid="Boolean(validation[descriptionField])||undefined"></textarea>
                        </div>
                        <small v-if="validation[descriptionField]" class="pe-error">{{ validation[descriptionField][0] }}</small>
                    </section>

                    <section id="product-section-media" class="pe-card pe-media-section" tabindex="-1">
                        <h3>{{ copy.media }}</h3>
                        <editor-media :items="media" :labels="labels" :copy="copy" :disabled="mediaLock || busy" :product-name="preview.name"
                            :legacy-image="record.legacy_image" :error="imageError || Object.entries(validation).find(([key])=>/^(gallery_ids|uploads)/.test(key))?.[1][0]"
                            @add="add" @move="move" @remove="remove" @replace="replace" />
                    </section>

                    <section v-if="!vendor" id="product-section-tags" class="pe-card" tabindex="-1">
                        <h3><label for="product-field-tags">{{ copy.tags }}</label></h3>
                        <editor-tags v-model="tags" :suggestions="options?.tags ?? []" :copy="copy" :disabled="busy"
                            :error="Object.entries(validation).find(([key])=>/^tags/.test(key))?.[1][0]" />
                    </section>

                    <section id="product-section-variants" class="pe-card pe-variant-section" tabindex="-1">
                        <div class="pe-section-title"><h3>{{ copy.variants }}</h3>
                            <div class="pe-segment" role="group" :aria-label="copy.variants">
                                <button type="button" :aria-pressed="!variantType" :disabled="variantLock || Boolean(record.variants?.length)" @click="setType(false)">{{ copy.simple }}</button>
                                <button type="button" :aria-pressed="variantType" :disabled="variantLock || record.active" @click="setType(true)">{{ copy.with_variants }}</button>
                            </div>
                        </div>
                        <p v-if="record.active && !variantType" class="pe-help">{{ copy.no_variants_for_live }}</p>
                        <p v-if="!canEditVariants && !variantType" class="pe-help">{{ copy.variants_readonly }}</p>
                        <template v-if="variantType">
                            <p class="pe-help">{{ copy.variant_stock_hint }}</p>
                            <p v-if="validation.variants || validation.variant_stock" class="pe-error">{{ validation.variants?.[0] || validation.variant_stock?.[0] }}</p>
                            <editor-variants :rows="variants" :stock="stock" :media="media" :copy="copy" :labels="labels" :errors="validation"
                                :permissions="permissions" :vendor="vendor" :disabled="variantLock || busy" :stock-disabled="!permissions.stock || busy" />
                        </template>
                    </section>

                    <section id="product-section-identification" class="pe-card pe-identification" tabindex="-1">
                        <h3>{{ copy.identification }}</h3>
                        <div class="pe-grid">
                            <editor-field field="id" :label="copy.product_id" :model-value="record.id || copy.generated" readonly />
                            <editor-field v-if="vendor" field="sku" :label="labels.fields.sku" :model-value="record.sku || copy.generated" readonly />
                            <editor-field v-else field="sku" :label="labels.fields.sku" v-model="values.sku" :error="validation.sku?.[0]" :placeholder="copy.generated" dir="ltr" maxlength="100" />
                            <template v-if="!variantType">
                                <editor-field field="vendor_sku" :label="labels.fields.vendor_sku" v-model="values.vendor_sku" :error="validation.vendor_sku?.[0]"
                                    :required="Boolean(vendor || values.vendor_id)" :disabled="locked('vendor_sku')" dir="ltr" maxlength="100" />
                                <editor-field field="barcode" :label="labels.fields.barcode" v-model="values.barcode" :error="validation.barcode?.[0]"
                                    :disabled="locked('barcode')" dir="ltr" maxlength="64" />
                            </template>
                        </div>
                    </section>

                    <section v-if="!variantType" id="product-section-pricing" class="pe-card pe-pricing" tabindex="-1">
                        <h3>{{ copy.pricing }}</h3>
                        <div class="pe-grid">
                            <editor-field v-if="permissions.cost" field="vendor_cost" :label="labels.fields.vendor_cost" v-model="values.vendor_cost" inputmode="decimal" dir="ltr"
                                    :error="validation.vendor_cost?.[0]" :disabled="locked('vendor_cost')" :required="Boolean(vendor || values.vendor_id)" />
                            <editor-field field="price" :label="copy.net_price" v-model="values.price" :error="validation.price?.[0]"
                                    inputmode="decimal" dir="ltr" :readonly="!permissions.price" />
                        </div>
                        <p v-if="!permissions.price" class="pe-help">{{ copy.pricing_readonly }}</p>
                        <dl v-if="grossProfit!==null" class="pe-price-summary">
                            <div><dt>{{ copy.gross_profit }}</dt><dd>{{ formatMoney(grossProfit) }}</dd></div>
                            <div><dt>{{ copy.margin }}</dt><dd>{{ priceCents ? (100*grossProfit/priceCents).toFixed(1)+'%' : '—' }}</dd></div>
                        </dl>
                        <p v-if="grossProfit<0" class="pe-error" role="status">{{ copy.negative_margin }}</p>
                    </section>

                    <section v-if="!variantType && permissions.stock" id="product-section-inventory" class="pe-card pe-inventory" tabindex="-1">
                        <h3>{{ copy.inventory }}</h3>
                        <div class="pe-grid pe-inventory-fields">
                            <editor-field field="stock_quantity" :label="labels.fields.stock_quantity" v-model="values.stock_quantity" inputmode="numeric" dir="ltr" :error="validation.stock_quantity?.[0]" />
                            <editor-field field="available" :label="copy.available" v-model="values.available" type="checkbox" :error="validation.available?.[0]" />
                        </div>
                        <p v-if="values.stock_quantity!=='' && Number(values.stock_quantity)<Number(values.minimum_order)" class="pe-help">{{ copy.min_stock }}</p>
                    </section>

                    <section id="product-section-packaging" class="pe-card pe-packaging" tabindex="-1">
                        <h3>{{ copy.packaging }}</h3>
                        <div class="pe-grid pe-pack-grid">
                            <div class="pe-field">
                                <label for="product-field-unit_id">{{ labels.fields.unit_id }} *</label>
                                <editor-lookup :model-value="values.unit_id" :label="labels.fields.unit_id" field="unit_id" :labels="{...copy, clear:labels.none}" :choices="choices('unit_id')"
                                    :fallback="fallback('unit_id')" :disabled="!options || locked('unit_id')" :invalid="Boolean(validation.unit_id)" @update:model-value="updateLookup('unit_id',$event)" />
                                <small v-if="validation.unit_id" class="pe-error">{{ validation.unit_id[0] }}</small>
                            </div>
                            <editor-field v-for="field in ['minimum_order','units_per_carton']" :key="field" :field="field" :label="labels.fields[field]" v-model="values[field]"
                                :required="field==='minimum_order'" :disabled="locked(field)" :error="validation[field]?.[0]" dir="ltr" inputmode="numeric" />
                        </div>
                        <div class="pe-grid pe-dimensions">
                            <editor-field v-for="field in dimensions" :key="field" :field="field" :label="labels.fields[field]" v-model="values[field]"
                                :disabled="locked(field)" :error="validation[field]?.[0]" dir="ltr" inputmode="decimal" />
                        </div>
                    </section>

                    <details class="pe-card pe-advanced">
                        <summary>{{ copy.notes }}</summary>
                        <div class="pe-grid">
                            <editor-field v-for="field in notes.filter(field=>!vendor || field==='vendor_remarks')" :key="field"
                                :field="field" :label="labels.fields[field]" v-model="values[field]" :disabled="locked(field)" :error="validation[field]?.[0]" type="textarea"
                                :maxlength="field==='admin_notes'?4000:2000" />
                        </div>
                    </details>

                    <section v-if="record.id" class="pe-card pe-history">
                        <div class="pe-section-title"><h3>{{ copy.history }}</h3>
                           <a v-if="permissions.create" class="btn btn-light btn-small" :href="urls.create+'?duplicate='+record.id" @click="dismiss">{{ copy.duplicate }}</a>
                        </div>
                        <dl class="pe-meta">
                            <div><dt>{{ copy.created_at }}</dt><dd>{{ date(record.created_at) }}</dd></div>
                            <div><dt>{{ copy.updated_at }}</dt><dd>{{ date(record.updated_at) }}</dd></div>
                            <div v-if="record.created_by"><dt>{{ copy.created_by }}</dt><dd>{{ record.created_by }}</dd></div>
                            <div v-if="record.updated_by"><dt>{{ copy.updated_by }}</dt><dd>{{ record.updated_by }}</dd></div>
                        </dl>
                        <details v-if="record.requests?.length" class="pe-history-list" open>
                            <summary>{{ copy.approval_history }}</summary>
                            <details v-for="entry in record.requests" :key="entry.id" class="pe-history-entry" :open="entry.status==='pending' || undefined">
                                <summary><span :class="['pe-badge','pe-status-'+entry.status]">{{ labels.statuses[entry.status] }}</span> {{ date(entry.reviewed_at || entry.created_at) }}</summary>
                                <p v-if="entry.reason">{{ entry.reason }}</p>
                                <div v-for="(value,field) in entry.proposed" :key="field" v-show="(value!==null || entry.existing[field]!=null) && !(typeof value==='object' && field==='variant_stock')" class="pe-diff-row">
                                    <strong>{{ labels.fields[field] ?? copy[field] ?? field }}</strong>
                                    <del v-if="Object.hasOwn(entry.existing,field)">{{ displayValue(field,entry.existing[field]) }}</del><span>{{ displayValue(field,value) }}</span>
                                </div>
                            </details>
                        </details>
                        <details v-if="permissions.audit" class="pe-history-list" @toggle="$event.target.open && audit===null && loadActivity()">
                            <summary>{{ copy.history }}</summary>
                            <p v-if="auditError" class="pe-error">{{ auditError }}</p>
                            <p v-if="audit && !audit.length">{{ copy.no_activity }}</p>
                            <div v-for="entry in audit ?? []" :key="entry.id" class="pe-audit-entry">
                                <small>{{ date(entry.created_at) }} · {{ labels.actions_list[entry.action] ?? entry.action }}</small>
                                <div class="pe-diff-row"><strong>{{ labels.fields[entry.field] ?? copy[entry.field] ?? entry.field }}</strong>
                                    <del>{{ displayValue(entry.field,entry.old_value) }}</del><span>{{ displayValue(entry.field,entry.new_value) }}</span>
                                </div>
                            </div>
                            <button v-if="auditNext" type="button" class="btn btn-light btn-small" :disabled="auditBusy" @click="loadActivity">{{ auditBusy ? labels.loading : audit ? copy.load_more : copy.load_activity }}</button>
                        </details>
                    </section>
                </div>

                <aside class="pe-sidebar">
                    <section id="product-section-status" class="pe-card pe-status" tabindex="-1">
                        <h3>{{ copy.status }}</h3>
                        <div class="pe-status-control"><span :class="['pe-status-mark','pe-status-'+status]"></span>{{ labels.statuses[status] }}</div>
                        <p class="pe-help">{{ record.active ? copy.published : copy.unpublished }}<template v-if="record.operational_status && record.operational_status!=='active'"> · {{ labels.statuses[record.operational_status] }}</template></p>
                        <p class="pe-help" v-if="variantType">{{ copy.variant_publication }}</p>
                        <p v-if="record.requests?.[0]?.reason" class="pe-context">{{ record.requests[0].reason }}</p>
                        <p class="pe-help">{{ restricted ? labels.pending_hint : vendor ? (record.id && status==='approved' ? labels.vendor_hint : copy.submit_hint) : isDraft ? copy.draft_hint : copy.admin_hint }}</p>
                        <details v-if="record.id && !vendor && (permissions.publish || permissions.suspend || record.requests?.some(item=>item.status==='pending'))" class="pe-status-actions" :open="record.requests?.some(item=>item.status==='pending') || undefined">
                            <summary>{{ copy.manage_status }}</summary>
                            <p v-if="actionError && !decisionDialog?.open" class="pe-error" role="alert">{{ actionError }}</p>
                            <div class="pe-inline-actions" v-if="record.requests?.some(item=>item.status==='pending')">
                                <button v-for="state in ['approved','changes_requested','rejected'].filter(state=>permissions[state])" :key="state" class="btn btn-light btn-small"
                                    type="button" :disabled="dirty || !ready" @click="openDecision(state)">{{ decisionLabels[state] }}</button>
                            </div>
                            <div class="pe-inline-actions">
                                <button v-if="permissions.publish && (record.active || status==='approved' && !variantType && record.operational_status==='active')"
                                    type="button" class="btn btn-light btn-small" :disabled="dirty || !ready" @click="changeStatus({active:!record.active})">
                                    {{ record.active ? copy.unpublish : copy.publish }}
                                </button>
                                <template v-if="permissions.suspend">
                                    <button v-if="record.operational_status!=='suspended'" type="button" class="btn btn-light btn-small" :disabled="dirty || !ready"
                                        @click="changeStatus({operational_status:'suspended'})">{{ copy.suspend }}</button>
                                    <button v-if="record.operational_status==='active'" type="button" class="btn btn-light btn-small" :disabled="dirty || !ready"
                                        @click="changeStatus({operational_status:'inactive'})">{{ copy.deactivate }}</button>
                                    <button v-else type="button" class="btn btn-light btn-small" :disabled="dirty || !ready"
                                        @click="changeStatus({operational_status:'active'})">{{ copy.reactivate }}</button>
                                </template>
                            </div>
                            <p v-if="dirty" class="pe-help">{{ copy.after_save_status }}</p>
                        </details>
                    </section>

                    <section id="product-section-organization" class="pe-card pe-organization" tabindex="-1">
                        <h3>{{ copy.organization }}</h3>
                        <div v-if="vendor" class="pe-vendor-summary">
                            <small>{{ copy.vendor_account }}</small><strong dir="auto">{{ record.vendor_name }}</strong>
                            <small v-if="record.vendor_code">{{ copy.vendor_reference }} {{ record.vendor_code }}</small>
                        </div>
                        <div v-for="field in organization" :key="field" class="pe-field">
                            <div class="pe-organization-field-label">
                                <label :for="'product-field-'+field">{{ labels.fields[field] }}<span v-if="field==='primary_category_id' || field==='vendor_id' && isDraft"> *</span></label>
                                <button v-if="entryUrl(field) && ready" type="button" class="pe-create-entry" :aria-label="copy.create_entry+' · '+labels.fields[field]" @click="openEntry(field)">+ {{ copy.add }}</button>
                            </div>
                            <editor-lookup :model-value="values[field]" :label="labels.fields[field]" :field="field" :labels="{...copy, clear:labels.none}" :choices="choices(field)"
                                :fallback="fallback(field)" :disabled="!options || locked(field) || field==='vendor_id' && Boolean(record.vendor_id)
                                   || field==='subcategory_id' && !values.primary_category_id" :invalid="Boolean(validation[field])"
                                @update:model-value="updateLookup(field,$event)" />
                            <small v-if="validation[field]" class="pe-error">{{ validation[field][0] }}</small>
                            <small v-else-if="field==='vendor_id' && values.vendor_id">{{ copy.vendor_reference }} {{ values.vendor_id }}</small>
                        </div>
                    </section>

                    <section class="pe-card pe-completeness">
                        <h3>{{ copy.completeness }}</h3>
                        <div class="pe-completeness-score"><strong>{{ completeness }}%</strong></div>
                        <progress :aria-label="copy.completeness" :value="completeness" max="100"></progress>
                        <ul>
                            <li v-for="group in groups" :key="group.label">
                                <button type="button" @click="goTo(group.id)">
                                    <span :class="['pe-check-dot',{'pe-done':group.done}]" aria-hidden="true">{{ group.done ? '✓' : '' }}</span>
                                    <span>{{ group.label }}</span><small v-if="!group.done">{{ group.required ? copy.required : copy.optional }}</small><small v-else class="sr-only">{{ copy.complete }}</small>
                                </button>
                            </li>
                        </ul>
                    </section>

                    <section class="pe-card pe-quick-preview">
                        <h3>{{ copy.quick_preview }}</h3>
                        <editor-preview :copy="copy" :product="preview" />
                    </section>
                </aside>
            </div>

            <dialog ref="previewDialog" class="pe-dialog" aria-labelledby="product-preview-title">
                <div class="pe-dialog-heading"><h3 id="product-preview-title">{{ copy.preview }}</h3><button type="button" class="btn btn-light btn-small" @click="previewDialog.close()">{{ copy.close }}</button></div>
                <editor-preview :copy="copy" :product="preview" expanded />
            </dialog>

            <dialog ref="entryDialog" class="pe-dialog" aria-labelledby="product-entry-title" @cancel="actionBusy && $event.preventDefault()">
                <div class="pe-dialog-heading"><h3 id="product-entry-title">{{ copy.create_entry }} · {{ labels.fields[entryField] }}</h3>
                    <button type="button" class="btn btn-light btn-small" :disabled="actionBusy" @click="entryDialog.close()">{{ copy.close }}</button>
                </div>
                <div class="pe-grid">
                    <editor-field field="entry_en" :label="copy.name_en" v-model="entryNames.en" dir="ltr" maxlength="200" required />
                    <editor-field field="entry_ar" :label="copy.name_ar" v-model="entryNames.ar" dir="rtl" maxlength="200" />
                </div>
                <p v-if="entryError" class="pe-error" role="alert">{{ entryError }}</p>
                <button type="button" class="btn btn-primary" :disabled="!ready || !entryNames.en.trim()" @click="createEntry">{{ labels.save }}</button>
            </dialog>

            <dialog ref="decisionDialog" class="pe-dialog" aria-labelledby="product-decision-title">
                <div class="pe-dialog-heading"><h3 id="product-decision-title">{{ decisionLabels[decision] }}</h3>
                    <button type="button" class="btn btn-light btn-small" :disabled="actionBusy" @click="decisionDialog.close()">{{ copy.close }}</button>
                </div>
                <label>{{ copy.approval_reason }}<textarea v-model="reason" maxlength="2000" :required="decision!=='approved'" rows="4"></textarea></label>
                <p v-if="actionError" class="pe-error" role="alert">{{ actionError }}</p>
                <button type="button" class="btn btn-primary" :disabled="actionBusy || decision!=='approved' && !reason.trim()" @click="review">{{ decisionLabels[decision] }}</button>
            </dialog>
        </form>
    `,
};
