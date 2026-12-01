<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Correspondencia CICE integrada en SCAS

El submódulo se abre desde **Correspondencia** en el menú de SCAS. Conserva documentos y CITE, elaboración y plantillas DOCX, hojas de ruta NUR/NURI con QR verificable, derivaciones oficiales y copias, recepción, atención, respuestas, conclusión, ventanilla, archivo, respaldos digitales, búsqueda, reportes, organización y configuración, con los roles y permisos centrales de SCAS.

La instalación comienza sin históricos. Para instalar en otro entorno SCAS existente:

```sh
php artisan migrate --path=database/migrations/2026_11_30_000000_integrate_correspondencia.php
php artisan migrate --path=database/migrations/2026_11_30_010000_unify_correspondencia_permissions.php
```

Las tablas e índices del módulo usan el prefijo `cice_` en la misma base de datos. Sus rutas usan `/correspondencia` y sus archivos se almacenan bajo `correspondencia/` en los discos existentes. No modifica préstamos, pagos, asientos ni permisos financieros. Los permisos `correspondencia.*` se administran desde **Configuración → Roles** y se asignan a los roles existentes; no hay roles propios del submódulo. No requiere nuevas dependencias ni reconstruir los recursos de Vite.

Un usuario SCAS activo con rol `Administrador` obtiene su perfil administrativo documental al ingresar por primera vez. Después debe configurar institución, oficinas, tipos documentales y plantillas. En **Configuración → Usuarios → Correspondencia**, se configura la correspondencia de la cuenta SCAS existente y se le asignan oficina, cargo y tipos documentales permitidos; hereda los roles de su cuenta SCAS. Los perfiles desactivados o eliminados no se reactivan automáticamente. Las contraseñas y el acceso general se administran exclusivamente desde SCAS; los administradores documentales no pueden restablecer contraseñas financieras.

Pruebas del módulo (SQLite en memoria, sin utilizar la base operativa):

```sh
php artisan test tests/Feature/Correspondencia tests/Unit/Correspondencia
```

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
