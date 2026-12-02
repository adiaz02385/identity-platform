import { createLatticeApp } from '@lattice-php/lattice';
import plugins from 'virtual:lattice/plugins';
import './bootstrap';

createLatticeApp({
    plugins,
    pages: import.meta.glob('./Pages/**/*.tsx'),
});
