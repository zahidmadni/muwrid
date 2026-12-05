import { createApp } from 'vue/dist/vue.esm-bundler.js';
import BuyerMarketplace from './components/buyer-marketplace/BuyerMarketplace.js';
import './components/buyer-marketplace/buyer-marketplace.css';

const root = document.getElementById('buyer-marketplace');
const source = document.getElementById('buyer-marketplace-config');

if (root && source) {
    const config = JSON.parse(source.textContent);
    const app = createApp(BuyerMarketplace, { config });
    app.config.errorHandler = error => {
        console.error(error);
        const message = Object.assign(document.createElement('p'), {
            className: 'alert alert-error', textContent: config.labels.request_error,
        });
        message.setAttribute('role', 'alert');
        root.replaceChildren(message);
    };
    app.mount(root);
}
