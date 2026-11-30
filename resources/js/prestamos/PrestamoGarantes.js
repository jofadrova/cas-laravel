import { confirmarOperacion } from '../scas/confirmacion';
import { enviarFormulario } from '../scas/procesos';

export default class PrestamoGarantes {
    constructor() {

        this.chkGarante1 = document.getElementById('chkGarante1');
        this.chkGarante2 = document.getElementById('chkGarante2');

        this.card = document.getElementById('cardNuevosGarantes');

        this.bloque1 = document.getElementById('bloqueGarante1');
        this.bloque2 = document.getElementById('bloqueGarante2');

        this.form = document.getElementById('frmGarantes');
        this.btnGuardar = document.getElementById('btnGuardarGarantes');
        this.idSocio = document.getElementById('idSocio').value;
        this.garante1Original = document.getElementById('garante1Original').value;

        this.garante2Original = document.getElementById('garante2Original').value;
        this.eventos();

        this.actualizarVista();

        this.form.addEventListener('submit', async (e) => {
            e.preventDefault();

            const cambios = [];

            if (this.chkGarante1.checked) {
                cambios.push({
                    etiqueta: 'Nuevo garante 1',
                    valor: this.nombreGarante('id_garante1'),
                });
            }

            if (this.chkGarante2.checked) {
                cambios.push({
                    etiqueta: 'Nuevo garante 2',
                    valor: this.nombreGarante('id_garante2'),
                });
            }

            const confirmado = await confirmarOperacion({
                titulo: 'Confirmar Cambio de Garantes',
                mensaje:
                    'Se actualizarán los garantes seleccionados y se registrará el cambio en el historial del préstamo.',
                detalles: cambios,
                textoConfirmar: 'Actualizar garantes',
            });

            if (confirmado) {
                enviarFormulario(this.form);
            }
        });
    }

    eventos() {
        this.chkGarante1.addEventListener('change', () => {
           
            this.actualizarVista();
        });
        this.chkGarante2.addEventListener('change', () => {
          
            this.actualizarVista();
        });
    }

    actualizarVista() {
        const mostrar = this.chkGarante1.checked || this.chkGarante2.checked;
        this.card.classList.toggle(
            'd-none',
            !mostrar
        );

        // Posicionar los bloques
       this.bloque1.classList.toggle(
        'd-none',
        !this.chkGarante1.checked
        );

        this.bloque2.classList.toggle(
            'd-none',
            !this.chkGarante2.checked
        );
        if (!this.chkGarante1.checked && this.chkGarante2.checked) {
            this.bloque2.classList.add('offset-md-6');
        } else {
            this.bloque2.classList.remove('offset-md-6');
        }
       
    }

    nombreGarante(nombreCampo) {
        return document.querySelector(`input[name="${nombreCampo}"]`)
            ?.closest('.scas-papeleta')
            ?.querySelector('.scas-nombre')
            ?.textContent.trim() || 'Sin seleccionar';
    }
}
