import { createInertiaApp } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';
import './bootstrap';

const pages = import.meta.glob('./Pages/**/*.jsx');

createInertiaApp({
    resolve: async (name) => {
        const loadPage = pages[`./Pages/${name}.jsx`];

        if (!loadPage) {
            throw new Error(`Halaman Inertia tidak ditemukan: ${name}`);
        }

        const page = await loadPage();
        return page.default;
    },
    setup({ el, App, props }) {
        createRoot(el).render(<App {...props} />);
    },
});
