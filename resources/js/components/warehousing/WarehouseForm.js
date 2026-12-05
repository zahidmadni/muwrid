import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue';

export default {
    props: {
        record: { type: Object, required: true },
        formFields: Array,
        warehouseCreateUrl: String,
        labels: { type: Object, required: true },
        icons: { type: Object, required: true },
        options: Object,
        optionError: String,
        errors: { type: Object, required: true },
        saving: Boolean,
    },
    emits: ['save', 'close', 'retry'],
    setup(props, { emit }) {
        const dialog = ref();
        const fields = reactive(props.formFields ? {
            ...Object.fromEntries(props.formFields.map(field => [field.key, props.record[field.key] ?? ''])),
            active: props.record.active ?? true,
        } : {
            name: props.record.name ?? '',
            code: props.record.code ?? '',
            country_id: props.record.country_id ?? '',
            city_id: props.record.city_id ?? '',
            contact_person: props.record.contact_person ?? '',
            contact_mobile: normalizeMobile(props.record.contact_mobile ?? ''),
            email: props.record.email ?? '',
            address: props.record.address ?? '',
            active: props.record.active ?? true,
        });
        const cities = computed(() => props.options?.cities.filter(city => String(city.country_id) === String(fields.country_id)) ?? []);
        const field = name => props.errors[name]?.[0];
        let pointerStartedOutside = false;

        function normalizeMobile(value) {
            const digits = value.replace(/[٠-٩۰-۹]/g, digit => String(digit.charCodeAt(0) - (digit <= '٩' ? 0x660 : 0x6f0)));
            return (digits.trimStart().startsWith('+') ? '+' : '') + digits.replace(/[^0-9]/g, '');
        }

        function updateMobile(event) {
            const input = event.target;
            const cursor = normalizeMobile(input.value.slice(0, input.selectionStart)).length;
            const normalized = normalizeMobile(input.value);
            if (input.value !== normalized) {
                input.value = normalized;
                input.setSelectionRange(cursor, cursor);
            }
            fields.contact_mobile = normalized;
        }

        function dismiss(event) {
            if (props.saving) {
                event.preventDefault();
                return;
            }
            emit('close');
        }

        function isBackdrop(event) {
            if (event.target !== dialog.value) return false;
            const { left, top, right, bottom } = dialog.value.getBoundingClientRect();
            return event.clientX < left || event.clientX > right || event.clientY < top || event.clientY > bottom;
        }

        function recordPointerStart(event) {
            pointerStartedOutside = isBackdrop(event);
        }

        function dismissBackdrop(event) {
            if (pointerStartedOutside && isBackdrop(event)) dismiss(event);
            pointerStartedOutside = false;
        }

        onMounted(() => dialog.value.showModal());
        onBeforeUnmount(() => dialog.value.close());

        return { dialog, fields, cities, field, updateMobile, dismiss, recordPointerStart, dismissBackdrop };
    },
    template: `
        <dialog ref="dialog" class="warehouse-form-dialog" data-dialog-manual-dismiss aria-labelledby="warehouse-form-title"
            @cancel.prevent="dismiss" @pointerdown="recordPointerStart" @click.self="dismissBackdrop">
            <header class="dialog-heading">
                <h2 id="warehouse-form-title">{{ record.id ? labels.edit_record : labels.create }}</h2>
                <button type="button" class="icon-button" :aria-label="labels.close" :disabled="saving" @click="$emit('close')" v-html="icons.close"></button>
            </header>

            <form class="form-stack" @submit.prevent="$emit('save', {...fields})" :aria-busy="saving">
                <p v-if="optionError" role="alert" class="text-danger">{{ optionError }} <button class="btn btn-light" type="button" @click="$emit('retry')">{{ labels.retry }}</button></p>
                <p v-else-if="!options" role="status">{{ labels.loading }}</p>
                <p v-if="warehouseCreateUrl && options?.warehouses?.length === 0" role="status">
                    {{ labels.create_warehouse_first }} <a class="text-link" :href="warehouseCreateUrl">{{ labels.add_warehouse }}</a>
                </p>
                <p v-if="errors.form" class="text-danger" role="alert">{{ errors.form[0] }}</p>

                <div v-if="formFields" class="form-grid">
                    <label v-for="definition in formFields" :key="definition.key">
                        <span>{{ labels[definition.label] }} <span v-if="definition.required" aria-hidden="true">*</span></span>
                        <select v-if="definition.options" v-model="fields[definition.key]" :name="definition.key" :required="definition.required" :disabled="!options">
                            <option value="">{{ labels[definition.placeholder] }}</option>
                            <option v-for="option in options?.[definition.options]" :key="option.id" :value="option.id">{{ option.label }}</option>
                        </select>
                        <input v-else v-model="fields[definition.key]" :name="definition.key" :maxlength="definition.max" :dir="definition.dir"
                            :required="definition.required" :autofocus="definition === formFields[0]">
                        <small v-if="field(definition.key)" class="text-danger">{{ field(definition.key) }}</small>
                    </label>
                </div>
                <div v-else class="form-grid">
                    <label>
                        <span>{{ labels.name }} <span aria-hidden="true">*</span></span>
                        <input v-model="fields.name" name="name" :placeholder="labels.enter_name" maxlength="160" required autofocus>
                        <small v-if="field('name')" class="text-danger">{{ field('name') }}</small>
                    </label>
                    <label>
                        <span>{{ labels.code }} <span aria-hidden="true">*</span></span>
                        <input v-model="fields.code" name="code" :placeholder="labels.enter_code" maxlength="40" required>
                        <small v-if="field('code')" class="text-danger">{{ field('code') }}</small>
                    </label>
                    <label>
                        <span>{{ labels.country }} <span aria-hidden="true">*</span></span>
                        <select v-model="fields.country_id" name="country_id" :disabled="!options" required @change="fields.city_id = ''">
                            <option value="">{{ labels.choose_country }}</option>
                            <option v-for="country in options?.countries" :key="country.id" :value="country.id">{{ country.label }}</option>
                        </select>
                        <small v-if="field('country_id')" class="text-danger">{{ field('country_id') }}</small>
                    </label>
                    <label>
                        <span>{{ labels.city }} <span aria-hidden="true">*</span></span>
                        <select v-model="fields.city_id" name="city_id" :disabled="!options || !fields.country_id" required>
                            <option value="">{{ labels.choose_city }}</option>
                            <option v-for="city in cities" :key="city.id" :value="city.id">{{ city.label }}</option>
                        </select>
                        <small v-if="field('city_id')" class="text-danger">{{ field('city_id') }}</small>
                    </label>
                    <label>
                        <span>{{ labels.contact_person }} <span aria-hidden="true">*</span></span>
                        <input v-model="fields.contact_person" name="contact_person" :placeholder="labels.enter_person" maxlength="160" required>
                        <small v-if="field('contact_person')" class="text-danger">{{ field('contact_person') }}</small>
                    </label>
                    <label>
                        <span>{{ labels.contact_mobile }} <span aria-hidden="true">*</span></span>
                        <input :value="fields.contact_mobile" type="tel" inputmode="tel" pattern="\\+?[0-9]{7,15}" dir="ltr" name="contact_mobile" :placeholder="labels.enter_mobile" maxlength="32" required @input="updateMobile">
                        <small v-if="field('contact_mobile')" class="text-danger">{{ field('contact_mobile') }}</small>
                    </label>
                    <label>
                        <span>{{ labels.email }} <span aria-hidden="true">*</span></span>
                        <input v-model="fields.email" type="email" dir="ltr" name="email" :placeholder="labels.enter_email" maxlength="254" required>
                        <small v-if="field('email')" class="text-danger">{{ field('email') }}</small>
                    </label>
                    <label>
                        <span>{{ labels.warehouse_address }} <span aria-hidden="true">*</span></span>
                        <input v-model="fields.address" name="address" :placeholder="labels.enter_address" maxlength="255" required>
                        <small v-if="field('address')" class="text-danger">{{ field('address') }}</small>
                    </label>
                </div>
                <label v-if="record.id" class="checkbox-label"><input v-model="fields.active" type="checkbox" name="active"> {{ labels.active }}</label>
                <div><button class="btn btn-primary" type="submit" :disabled="saving || !options || options?.warehouses?.length === 0"><span v-html="icons.check"></span> {{ labels.submit }}</button></div>
            </form>
        </dialog>
    `,
};
