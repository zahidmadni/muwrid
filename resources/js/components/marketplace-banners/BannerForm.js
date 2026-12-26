import { onBeforeUnmount, onMounted, reactive, ref } from 'vue';

const TEXT_FIELDS = [
    { key: 'title_en', max: 120, dir: 'ltr' }, { key: 'title_ar', max: 120, dir: 'rtl' },
    { key: 'text_en', max: 240, dir: 'ltr' }, { key: 'text_ar', max: 240, dir: 'rtl' },
    { key: 'button_en', max: 40, dir: 'ltr' }, { key: 'button_ar', max: 40, dir: 'rtl' },
];

export default {
    props: {
        banner: { type: Object, required: true },
        labels: { type: Object, required: true },
        icons: { type: Object, required: true },
        errors: { type: Object, required: true },
        saving: Boolean,
    },
    emits: ['save', 'close'],
    setup(props, { emit }) {
        const dialog = ref();
        const fields = reactive({
            ...Object.fromEntries(TEXT_FIELDS.map(({ key }) => [key, props.banner[key] ?? ''])),
            link: props.banner.link ?? '',
            active: props.banner.active ?? true,
        });
        const images = reactive([
            { key: 'image', size: '1600 × 400 px', required: true, file: null, preview: props.banner.image_url ?? '' },
            { key: 'mobile_image', size: '800 × 400 px', required: false, file: null, preview: props.banner.mobile_image_url ?? '' },
        ]);
        const release = image => { if (image.file) URL.revokeObjectURL(image.preview); };

        function choose(image, event) {
            const [file] = event.target.files;
            event.target.value = '';
            if (!file) return;
            release(image);
            image.file = file;
            image.preview = URL.createObjectURL(file);
        }

        function clear(image) {
            release(image);
            image.file = null;
            image.preview = '';
        }

        function submit() {
            const body = new FormData();
            Object.entries(fields).forEach(([key, value]) => body.append(key, key === 'active' ? Number(value) : value));
            images.forEach(image => { if (image.file) body.append(image.key, image.file); });
            if (props.banner.mobile_image_url && !images[1].preview) body.append('remove_mobile_image', '1');
            emit('save', body);
        }

        function dismiss() {
            if (!props.saving) emit('close');
        }

        onMounted(() => dialog.value.showModal());
        onBeforeUnmount(() => {
            images.forEach(release);
            dialog.value.close();
        });

        return { dialog, fields, images, textFields: TEXT_FIELDS, choose, clear, submit, dismiss };
    },
    template: `
        <dialog ref="dialog" class="warehouse-form-dialog" data-dialog-manual-dismiss aria-labelledby="banner-form-title" @cancel.prevent="dismiss">
            <header class="dialog-heading">
                <h2 id="banner-form-title">{{ banner.id ? labels.edit_banner : labels.add }}</h2>
                <button type="button" class="icon-button" :aria-label="labels.close" :disabled="saving" @click="dismiss" v-html="icons.close"></button>
            </header>
            <form class="form-stack" :aria-busy="saving" @submit.prevent="submit">
                <p v-if="errors.form" class="text-danger" role="alert">{{ errors.form[0] }}</p>
                <div class="banner-images">
                    <div v-for="image in images" :key="image.key" class="banner-image" :class="'is-' + image.key">
                        <span class="banner-image-label">{{ labels[image.key] }} <span v-if="image.required" aria-hidden="true">*</span> <bdi dir="ltr">{{ image.size }}</bdi></span>
                        <label class="banner-image-picker" :class="{ 'has-image': image.preview }">
                            <input class="sr-only" type="file" accept="image/jpeg,image/png,image/webp" :aria-label="labels[image.key]" :disabled="saving" @change="choose(image, $event)">
                            <img v-if="image.preview" :src="image.preview" alt="">
                            <span class="banner-image-action"><span v-if="!image.preview" v-html="icons.image"></span>{{ image.preview ? labels.change_image : labels.choose_image }}</span>
                        </label>
                        <button v-if="!image.required && image.preview" type="button" class="text-link banner-image-remove" :disabled="saving" @click="clear(image)">{{ labels.remove_image }}</button>
                        <small v-if="errors[image.key]" class="text-danger" role="alert">{{ errors[image.key][0] }}</small>
                    </div>
                </div>
                <label>
                    <span>{{ labels.link }}</span>
                    <input v-model="fields.link" name="link" dir="ltr" maxlength="500" :placeholder="labels.link_placeholder">
                    <small v-if="errors.link" class="text-danger" role="alert">{{ errors.link[0] }}</small>
                </label>
                <div class="form-grid">
                    <label v-for="field in textFields" :key="field.key">
                        <span>{{ labels[field.key] }}</span>
                        <input v-model="fields[field.key]" :name="field.key" :maxlength="field.max" :dir="field.dir">
                        <small v-if="errors[field.key]" class="text-danger" role="alert">{{ errors[field.key][0] }}</small>
                    </label>
                </div>
                <label class="checkbox-label"><input v-model="fields.active" type="checkbox" name="active"> {{ labels.active }}</label>
                <div><button class="btn btn-primary" type="submit" :disabled="saving"><span v-html="icons.check"></span> {{ saving ? labels.saving : labels.save }}</button></div>
            </form>
        </dialog>
    `,
};
