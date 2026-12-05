import { createApp } from 'vue/dist/vue.esm-bundler.js';
import WarehouseDirectory from './components/warehousing/WarehouseDirectory.js';

const root = document.getElementById('admin-warehouse');
const data = document.getElementById('admin-warehouse-data');

if (root && data) {
    createApp(WarehouseDirectory, { config: JSON.parse(data.textContent) }).mount(root);
}
