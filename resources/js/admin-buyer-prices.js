import { createApp } from 'vue/dist/vue.esm-bundler.js';
import BuyerPriceList from './components/buyer-prices/BuyerPriceList.js';

const root = document.getElementById('admin-buyer-prices');
const data = document.getElementById('admin-buyer-prices-data');

if (root && data) createApp(BuyerPriceList, { config: JSON.parse(data.textContent) }).mount(root);
