import { createApp } from 'vue/dist/vue.esm-bundler.js';
import BuyerVerification from './components/auth/BuyerVerification.js';
import '../css/buyer-verification.css';

const target = document.getElementById('buyer-verification');
const config = document.getElementById('buyer-verification-config');

if (target && config) {
    createApp(BuyerVerification, { config: JSON.parse(config.textContent) }).mount(target);
}
