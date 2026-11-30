import { iniciarNuevoSocio } from "./nuevo";
import { iniciarFotografia } from "./fotografia";
import { iniciarEstadoSocio } from "./estado";
import { iniciarDependientes } from "./dependientes";
import { iniciarInformacionSocio } from "./informacion-modal";

document.addEventListener("livewire:navigated", () => {

    const nuevo = iniciarNuevoSocio();
    iniciarFotografia();
    iniciarEstadoSocio();
    if (!nuevo) iniciarDependientes();
    iniciarInformacionSocio();

});
