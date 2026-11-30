# Reglas del proyecto

## Validación de formularios

- No deben existir validaciones HTML nativas en los formularios.
- No mezclar validaciones del backend con validaciones HTML.
- Las reglas de validación deben resolverse en el backend; la interfaz debe mostrar los errores que este devuelve.
- No añadir restricciones HTML de validación como `required`, `min`, `max`, `minlength`, `maxlength` o `pattern`, ni usar `checkValidity()`, `reportValidity()` o `setCustomValidity()` para validar formularios.
- Desactivar la validación nativa del navegador con `novalidate` en los formularios.
