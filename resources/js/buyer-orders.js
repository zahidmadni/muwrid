import { createApp } from 'vue/dist/vue.esm-bundler.js';
import BuyerOrders from './components/buyer-orders/BuyerOrders.js';
import './components/buyer-orders/buyer-orders.css';

const root = document.getElementById('buyer-orders');
const source = document.getElementById('buyer-orders-config');

if (root && source) {
    const config = JSON.parse(source.textContent);
    const app = createApp(BuyerOrders, { config });
    app.config.errorHandler = error => {
        console.error(error);
        const message = document.createElement('p');
        message.className = 'alert alert-error';
        message.setAttribute('role', 'alert');
        message.textContent = config.labels.failed;
        root.replaceChildren(message);
    };
    app.mount(root);
}
