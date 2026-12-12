import Alpine from 'alpinejs';
import { posCart } from './alpine/posCart';

window.Alpine = Alpine;

Alpine.data('posCart', posCart);

Alpine.start();
