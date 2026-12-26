import { createApp } from 'vue/dist/vue.esm-bundler.js';
import MarketplaceHero from './components/marketplace-banners/MarketplaceHero.js';
import './components/marketplace-banners/marketplace-hero.css';

const root = document.getElementById('marketplace-hero');
const source = document.getElementById('marketplace-hero-config');

if (root && source) createApp(MarketplaceHero, JSON.parse(source.textContent)).mount(root);
