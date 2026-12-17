import { ref } from 'vue';
import BulkOrderImport from './BulkOrderImport.js';
import './bulk-order-import.css';

/** Large popup on the orders page that hosts the bulk upload, preview and correction grid. */
export default {
    components: { BulkOrderImport },
    props: ['config'],
    emits: ['imported'],
    setup(props, { emit, expose }) {
        const dialog = ref(null);
        const open = () => dialog.value.showModal();
        const busy = ref(false);
        const close = () => dialog.value.close();
        // Esc must not close the popup while orders are being created or reviewed rows would be lost.
        const guard = event => { if (busy.value) event.preventDefault(); };
        function done(message) {
            close();
            emit('imported', message);
        }
        expose({ open });

        return { dialog, close, done, guard, busy };
    },
    template: `
      <dialog ref="dialog" class="ow-dialog boi-dialog" :aria-label="config.labels.title" @cancel="guard">
        <BulkOrderImport :config="config" @close="close" @done="done" @busy="value => busy = value"/>
      </dialog>
    `,
};
