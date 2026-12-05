import Alpine from 'alpinejs';
import { registerGunshotAlertComponents } from './gunshot-alerts.js';
import { registerIncidentMapComponents } from './incident-map.js';

window.Alpine = Alpine;

registerGunshotAlertComponents(Alpine);
registerIncidentMapComponents(Alpine);

Alpine.start();
