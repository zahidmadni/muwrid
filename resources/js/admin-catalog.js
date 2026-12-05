import { createApp } from 'vue/dist/vue.esm-bundler.js';
import CatalogWorkspace from './components/catalog/CatalogWorkspace.js';

const root = document.getElementById('admin-catalog');
const data = document.getElementById('admin-catalog-data');

if (root && data) {
    createApp(CatalogWorkspace, { config: JSON.parse(data.textContent) }).mount(root);
}
