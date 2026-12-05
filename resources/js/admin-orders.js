import { createApp } from 'vue/dist/vue.esm-bundler.js';
import OrdersWorkspace from './components/orders/OrdersWorkspace.js';
import './components/orders/order-workspace.css';

const target = document.getElementById('admin-orders-workspace');
const config = document.getElementById('admin-orders-config');

if (target && config) {
    createApp(OrdersWorkspace, { config: JSON.parse(config.textContent) }).mount(target);
}
