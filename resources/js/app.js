import "./bootstrap";
import * as bootstrap from "bootstrap";
import Chart from "chart.js/auto";

window.bootstrap = bootstrap;
window.Chart = Chart;

import { Livewire, Alpine } from "../../vendor/livewire/livewire/dist/livewire.esm";

import "bootstrap/dist/css/bootstrap.min.css";
import "bootstrap-icons/font/bootstrap-icons.css";
import "@fortawesome/fontawesome-free/css/all.min.css";

import "./usuarios";
import "./roles";
import "./permisos";
import "./tasa.js";
import "./socios/index";
import "./scas/papeleta-search.js";
import "./prestamos/form";
import "./scas/notifier";
import "./scas/confirmacion";
import "./scas/procesos";
import "./scas/formato-formularios";
import "./contabilidad/formularios";

import { initDashboard } from "./dashboard";
import { iniciarPagos } from './pagos/index';
import { iniciarAmortizacionCapital } from './prestamos/amortizacion-capital';
import { iniciarRefinanciamiento } from './prestamos/refinanciamiento';
import { iniciarReprogramacionPrestamo } from './prestamos/reprogramacion';
import { iniciarSidebar } from './sidebar';
import { iniciarDetallePrestamo } from './prestamos/detalleModal';
import { iniciarProyeccionPrestamo } from './prestamos/proyeccion';

import PrestamoGarantes from './prestamos/PrestamoGarantes';


document.addEventListener('livewire:navigated', () => {
    if (document.getElementById('cardNuevosGarantes')) new PrestamoGarantes();
    iniciarPagos();
    iniciarAmortizacionCapital();
    iniciarRefinanciamiento();
    iniciarReprogramacionPrestamo();
    iniciarSidebar();
    iniciarDetallePrestamo();
    iniciarProyeccionPrestamo();
});

window.initDashboard = initDashboard;
window.Alpine = Alpine;

document.addEventListener('livewire:navigating', () => {
    Object.values(Chart.instances).forEach(chart => chart.destroy());
    document.querySelectorAll('.modal, .offcanvas, [data-bs-toggle]').forEach(element => {
        [bootstrap.Modal, bootstrap.Offcanvas, bootstrap.Tooltip, bootstrap.Popover, bootstrap.Dropdown]
            .forEach(component => component.getInstance(element)?.dispose());
    });
});

Livewire.start();
