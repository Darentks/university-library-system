import 'bootstrap/dist/css/bootstrap.min.css';
import 'datatables.net-dt/css/dataTables.dataTables.min.css';
import 'datatables.net-buttons-dt/css/buttons.dataTables.min.css';
import 'select2/dist/css/select2.min.css';
import 'vanilla-calendar-pro/styles/index.min.css';
import '@fortawesome/fontawesome-free/css/fontawesome.min.css';
import './stimulus_bootstrap.js';
import './styles/app.css';
import 'vanilla-calendar-pro';
import 'bootstrap';

import $ from 'jquery';
// Omines DataTables uses this helper when reading saved state from the URL.
$.isArray ??= Array.isArray;
window.jQuery = window.$ = $;

import { path, url } from './router.js';
window.path = path;
window.url = url;
