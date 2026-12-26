import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/homepage-banners.js', 'resources/js/pricing.js', 'resources/js/help.js', 'resources/js/admin-dashboard.js', 'resources/js/admin-buyers.js', 'resources/js/admin-buyer-prices.js', 'resources/js/admin-catalog.js', 'resources/js/sku-barcodes.js', 'resources/js/promotional-offers.js', 'resources/js/admin-warehouse.js', 'resources/js/product-catalogue.js', 'resources/js/buyer-360.js', 'resources/js/admin-orders.js', 'resources/js/admin-order-details.js', 'resources/js/buyer-verification.js', 'resources/js/buyer-orders.js', 'resources/js/buyer-order-details.js', 'resources/js/buyer-order-create.js', 'resources/js/buyer-marketplace.js', 'resources/js/marketplace-hero.js', 'resources/js/admin-marketplace-banners.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
