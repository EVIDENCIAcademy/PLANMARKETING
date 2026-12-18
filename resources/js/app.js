import Alpine from 'alpinejs';
import sectionForm from './section';
import { exporterPptx } from './export/navigateur';

window.Alpine = Alpine;
window.exporterPptx = exporterPptx;
Alpine.data('sectionForm', sectionForm);
Alpine.start();
