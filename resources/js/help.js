import { createApp } from 'vue';
import HelpPage from './components/HelpPage.js';

const root = document.getElementById('help-app');
const data = document.getElementById('help-page-data');

if (root && data) {
    createApp(HelpPage, { page: JSON.parse(data.textContent) }).mount(root);
}
