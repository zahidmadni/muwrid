import { createApp } from 'vue/dist/vue.esm-bundler.js';
import ProductCatalogue from './components/product-catalogue/ProductCatalogue.js';
import CatalogueImports from './components/product-catalogue/CatalogueImports.js';
import './components/product-catalogue/catalogue-workflow.css';

const root = document.getElementById('product-catalogue');
const config = document.getElementById('product-catalogue-config');

function mountCatalogue(target, component, workflow) {
    const showError = error => {
        console.error('Product catalogue failed to render.', error);
        const message = document.createElement('p');
        message.className = 'panel-body text-danger';
        message.setAttribute('role', 'alert');
        message.textContent = workflow.labels?.failed || 'The catalogue could not be loaded.';
        target.replaceChildren(message);
    };

    try {
        const app = createApp(component, { config: workflow });
        app.config.errorHandler = showError;
        app.mount(target);
    } catch (error) {
        showError(error);
    }
}

if (root && config) {
    try {
        mountCatalogue(root, ProductCatalogue, JSON.parse(config.textContent));
    } catch (error) {
        console.error('Product catalogue configuration is invalid.', error);
        root.replaceChildren(Object.assign(document.createElement('p'), {
            className: 'panel-body text-danger', textContent: 'The catalogue could not be loaded.',
        }));
    }
}

const importRoot = document.getElementById('product-catalogue-import');
if (importRoot && config) {
    mountCatalogue(importRoot, CatalogueImports, JSON.parse(config.textContent));
}
