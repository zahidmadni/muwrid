import { ref } from 'vue';

export default {
    props: ['items', 'labels', 'copy', 'disabled', 'error', 'productName', 'legacyImage'],
    emits: ['add', 'move', 'remove', 'replace'],
    setup(props, { emit }) {
        const picker = ref(null);
        const replacing = ref(null);
        const dragging = ref(null);
        const over = ref(null);

        function choose(index = null) {
            replacing.value = index;
            picker.value.click();
        }
        function picked(event) {
            const files = [...event.target.files];
            if (replacing.value === null) emit('add', files);
            else if (files[0]) emit('replace', replacing.value, files[0]);
            event.target.value = '';
        }
        function drop(event, index) {
            if (props.disabled) return;
            const files = [...event.dataTransfer.files];
            if (files.length && index === null) emit('add', files);
            else if (files.length && index !== null) emit('replace', index, files[0]);
            else if (dragging.value !== null && index !== null) emit('move', dragging.value, index);
            dragging.value = null;
            over.value = null;
        }

        return { picker, dragging, over, choose, picked, drop };
    },
    template: `
        <input ref="picker" type="file" multiple accept="image/jpeg,image/png,image/webp" hidden :disabled="disabled" @change="picked">
        <p v-if="error" class="pe-error" role="alert">{{ error }}</p>
        <div class="pe-media-grid" :class="{'pe-media-empty':!items.length && !legacyImage}">
            <figure v-if="!items.length && legacyImage" class="pe-media-tile">
                <img :src="legacyImage" :alt="productName || copy.alt_name"><span class="pe-primary">{{ copy.primary }}</span>
            </figure>
            <figure v-for="(image,index) in items" :key="image.key" class="pe-media-tile" :class="{'pe-media-over':over===index}"
                :draggable="!disabled" @dragstart="dragging=index; $event.dataTransfer.setData('text/plain', String(index))"
                @dragend="dragging=null; over=null" @dragover.prevent="over=index" @dragleave="over=null" @drop.prevent="drop($event,index)">
                <img :src="image.url" :alt="productName || copy.alt_name">
                <span v-if="index===0" class="pe-primary">{{ copy.primary }}</span>
                <details v-if="!disabled" class="pe-media-menu">
                    <summary :aria-label="copy.more_fields">⋯</summary>
                    <div>
                        <button v-if="index>0" type="button" @click="$emit('move',index,0)">{{ labels.set_primary }}</button>
                        <button v-if="index>1" type="button" @click="$emit('move',index,index-1)">{{ labels.move_up }}</button>
                        <button v-if="index<items.length-1" type="button" @click="$emit('move',index,index+1)">{{ labels.move_down }}</button>
                        <button type="button" @click="choose(index)">{{ copy.replace }}</button>
                        <button type="button" @click="$emit('remove',index)">{{ labels.remove }}</button>
                    </div>
                </details>
            </figure>
            <button v-if="items.length<8 && !disabled" type="button" class="pe-media-add" :class="{'pe-media-over':over==='add'}"
                @click="choose()" @dragover.prevent="over='add'" @dragleave="over=null" @drop.prevent="drop($event,null)">
                <span aria-hidden="true">+</span>
                <strong>{{ items.length || legacyImage ? copy.add_media : copy.drop_media }}</strong>
                <small v-if="!items.length && !legacyImage">{{ copy.media_hint }}</small>
            </button>
        </div>
        <small v-if="items.length" class="pe-help">{{ copy.media_hint }}</small>
        <p v-if="!items.length && !legacyImage && disabled">{{ labels.no_images }}</p>
    `,
};
