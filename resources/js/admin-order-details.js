import { createApp } from 'vue/dist/vue.esm-bundler.js';
import AdminOrderDetails from './components/orders/AdminOrderDetails.js';
import './components/buyer-order-details/buyer-order-details.css';
import './components/orders/admin-order-details.css';

const target = document.getElementById('admin-order-details');
const config = document.getElementById('admin-order-details-config');

if (target && config) {
    createApp(AdminOrderDetails, { config: JSON.parse(config.textContent) }).mount(target);
}
