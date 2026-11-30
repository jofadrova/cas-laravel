# Producto

<!-- impeccable:product-schema 1 -->

## Platform

web

## Usuarios

El sistema está destinado al personal interno de la Cooperativa Apóstol Santiago R.L. (CAS R.L.). Los perfiles de uso prioritarios y la tarea principal de cada perfil quedan pendientes de definición.

## Propósito del producto

Sistema integrado de gestión de la cooperativa, con funcionalidades existentes para socios, préstamos, pagos, aportes y contabilidad. Su alcance es apoyar el trabajo del personal interno.

## Contexto operativo

La aplicación existente es web y está implementada en Laravel con vistas Blade. Sus rutas incluyen autenticación, roles y permisos, gestión de socios, operaciones de préstamos, reportes y procesos contables.

Los procesos, documentos y términos presentes en la aplicación son la referencia para futuros cambios. Deben preservarse salvo una instrucción explícita que autorice modificarlos.

## Capacidades y restricciones

- Conservar los procesos operativos existentes.
- Conservar los documentos existentes y su contenido funcional.
- Mantener la terminología usada por la cooperativa en la aplicación.
- No convertir suposiciones sobre necesidades o reglas del negocio en requisitos confirmados.

## Evidencia disponible

- `resources/views/auth/login.blade.php`: nombre de la cooperativa y denominación «Sistema Integrado de Gestión».
- `routes/web.php`: funcionalidades, rutas y controles de acceso existentes.
- `resources/views/`: pantallas, terminología y plantillas existentes.
- `public/images/cas_logo.png` y `public/images/cas_sidebar.png`: activos de identidad existentes.
- `composer.json` y `package.json`: tecnologías y dependencias del proyecto.

## Principios del producto

1. Orientar los cambios al trabajo del personal interno de la cooperativa.
2. Preservar la continuidad de los procesos y documentos existentes.
3. Mantener un lenguaje coherente con la terminología actual.
4. Confirmar nuevas reglas de negocio antes de incorporarlas como requisitos.

## Decisiones pendientes

Quedan pendientes los perfiles prioritarios, las tareas prioritarias, los criterios de éxito, el posicionamiento diferencial y cualquier requisito adicional de operación, accesibilidad o marca no confirmado. No se establecen nuevas decisiones visuales en este documento.
