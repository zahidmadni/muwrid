import { createApp } from 'vue/dist/vue.esm-bundler.js';
import BannerDirectory from './components/marketplace-banners/BannerDirectory.js';
import './components/marketplace-banners/banner-directory.css';

const root = document.getElementById('admin-marketplace-banners');
const data = document.getElementById('admin-marketplace-banners-data');

if (root && data) createApp(BannerDirectory, { config: JSON.parse(data.textContent) }).mount(root);
