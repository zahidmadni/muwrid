import { createApp } from 'vue/dist/vue.esm-bundler.js';
import BuyerOrderCreate from './components/buyer-order-create/BuyerOrderCreate.js';
import './components/orders/order-workspace.css';
import './components/orders/bulk-order-import.css';
import './components/orders/order-create.css';
import './components/buyer-order-create/buyer-order-create.css';

const root = document.getElementById('buyer-order-create');
const source = document.getElementById('buyer-order-create-config');

if (root && source) {
    const config = JSON.parse(source.textContent);
    const app = createApp(BuyerOrderCreate, { config });
    app.config.errorHandler = failure => {
        console.error(failure);
        const alert = Object.assign(document.createElement('p'), {
            className: 'alert alert-error', textContent: config.labels.request_error,
        });
        alert.setAttribute('role', 'alert');
        root.replaceChildren(alert);
    };
    app.mount(root);
}
