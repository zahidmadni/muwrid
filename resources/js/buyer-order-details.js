import { createApp } from 'vue/dist/vue.esm-bundler.js';
import BuyerOrderDetails from './components/buyer-order-details/BuyerOrderDetails.js';
import './components/buyer-order-details/buyer-order-details.css';

const root = document.getElementById('buyer-order-details');
const source = document.getElementById('buyer-order-details-config');

if (root && source) {
    const config = JSON.parse(source.textContent);
    const showError = error => {
        console.error(error);
        const message = document.createElement('p');
        message.className = 'alert alert-error';
        message.setAttribute('role', 'alert');
        message.textContent = config.labels.failed;
        const retry = document.createElement('a');
        retry.href = window.location.href;
        retry.className = 'btn btn-light';
        retry.textContent = config.labels.retry;
        root.replaceChildren(message, retry);
    };

    try {
        const app = createApp(BuyerOrderDetails, { config });
        app.config.errorHandler = showError;
        app.mount(root);
    } catch (error) {
        showError(error);
    }
}
