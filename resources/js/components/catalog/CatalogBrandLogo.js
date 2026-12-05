import { computed, onBeforeUnmount, ref, watch } from 'vue';

export default {
    props: ['labels', 'modelValue', 'existing', 'error', 'disabled', 'genericImage'],
    emits: ['update:modelValue'],
    setup(props) {
        const objectUrl = ref('');
        watch(() => props.modelValue, (file) => {
            if (objectUrl.value) URL.revokeObjectURL(objectUrl.value);
            objectUrl.value = file ? URL.createObjectURL(file) : '';
        });
        onBeforeUnmount(() => {
            if (objectUrl.value) URL.revokeObjectURL(objectUrl.value);
        });

        return { image: computed(() => objectUrl.value || props.existing) };
    },
    template: `
        <div class="catalog-brand-logo-field">
            <label class="catalog-brand-upload" :class="{ 'catalog-brand-upload-disabled': disabled }">
                <input class="catalog-brand-upload-input" type="file" accept="image/jpeg,image/png,image/webp"
                    :aria-label="genericImage ? (image ? labels.category_change_image : labels.category_upload_image) : (image ? labels.brand_change_logo : labels.brand_upload_logo)" :aria-invalid="!!error"
                    :aria-describedby="error ? 'catalog-logo-error' : undefined"
                    :disabled="disabled" @change="$emit('update:modelValue', $event.target.files[0] || null)">
                <img v-if="image" :src="image" alt="" class="catalog-brand-upload-image">
                <span v-else class="catalog-brand-upload-placeholder" aria-hidden="true">
                    <span class="catalog-brand-upload-plus">+</span>
                    {{ genericImage ? labels.category_upload_image : labels.brand_upload_logo }}
                </span>
            </label>
            <small v-if="error" id="catalog-logo-error" class="text-danger">{{ error }}</small>
            <slot></slot>
        </div>
    `,
};
