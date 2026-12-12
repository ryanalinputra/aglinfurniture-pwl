import Alpine from 'alpinejs';
import posCart from './alpine/posCart';

import atributDinamis from './alpine/atributDinamis';
import katalogFilter from './alpine/katalogFilter';

window.Alpine = Alpine;

Alpine.data('atributDinamis', atributDinamis);
Alpine.data('katalogFilter', katalogFilter);
Alpine.data('posCart', posCart);
Alpine.start();
