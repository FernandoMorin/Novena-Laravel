# Novena Studio · Proyecto Final

Tienda en línea y panel de administración de Novena Studio, estudio de diseño gráfico e industrial.

**Objetivo:** presentar el estudio y sus servicios, vender sus productos en línea (catálogo, carrito, pedido, pago y entrega) y administrar el inventario, las categorías, los pedidos y los usuarios desde un panel con permisos por rol.

Repositorio: https://github.com/FernandoMorin/MorinTorres_ProyectoFinal_Interactivas

Documentación:
- Manual de usuario: [`docs/manual-usuario.pdf`](docs/manual-usuario.pdf)
- Mockups del panel de administración: [`docs/mockups-panel-admin.pdf`](docs/mockups-panel-admin.pdf)

---

## Tecnologías

| Capa | Herramienta |
|---|---|
| Lenguaje | PHP 8.3+ |
| Framework | Laravel 13 |
| Base de datos | MySQL 8 (SQLite en memoria para las pruebas) |
| Vistas | Blade (layouts, componentes, directivas) |
| Interfaz | Bootstrap 5.3 y Bootstrap Icons (CDN) |
| Gráficas | Chart.js 4.4 (CDN) |
| Mapas | Leaflet 1.9 + OpenStreetMap + Nominatim (CDN, sin API key) |
| Pagos | Mercado Pago Checkout Pro (API REST, sandbox) |
| Exportación PDF | `barryvdh/laravel-dompdf` |
| Exportación Excel | `openspout/openspout` |
| Pruebas | PHPUnit 12 |
| Formato de código | Laravel Pint |

No se usa npm: los recursos de frontend se cargan por CDN y los estilos/scripts propios están en `public/`.

---

## Requisitos

- PHP 8.3 o superior con extensiones `pdo_mysql`, `mbstring`, `dom`, `xml`, `xmlreader` y `zip` (las dos últimas para Excel)
- Composer 2
- MySQL 8 (o MariaDB 10.6+)
- Conexión a internet en el navegador (CDN, mapas, Mercado Pago)

---

## Instalación

1. Clonar el repositorio:
   ```bash
   git clone https://github.com/FernandoMorin/MorinTorres_ProyectoFinal_Interactivas.git
   cd MorinTorres_ProyectoFinal_Interactivas
   ```
2. Instalar dependencias:
   ```bash
   composer install
   ```
3. Crear el archivo de entorno y la llave de la aplicación:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
4. Crear la base de datos:
   ```sql
   CREATE DATABASE novena_database CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
5. Configurar las variables de entorno (sección siguiente).
6. Ejecutar migraciones y seeders:
   ```bash
   php artisan migrate --seed
   ```
7. Iniciar el servidor:
   ```bash
   php artisan serve
   ```
8. Abrir http://localhost:8000

---

## Variables de entorno

| Variable | Descripción | Valor de ejemplo |
|---|---|---|
| `APP_URL` | URL base de la aplicación | `http://localhost:8000` |
| `APP_TIMEZONE` | Zona horaria (fechas de pedidos, "ventas del mes") | `America/Mexico_City` |
| `APP_LOCALE` | Idioma de mensajes y validaciones | `es` |
| `DB_CONNECTION` | Motor de base de datos | `mysql` |
| `DB_HOST` / `DB_PORT` | Servidor de MySQL | `127.0.0.1` / `3306` |
| `DB_DATABASE` | Nombre de la base de datos | `novena_database` |
| `DB_USERNAME` / `DB_PASSWORD` | Credenciales de MySQL | — |
| `SESSION_DRIVER` | Driver de sesión | `file` |
| `SESSION_LIFETIME` | Duración de la sesión en minutos | `120` |
| `MP_ACCESS_TOKEN` | Access Token **de prueba** de Mercado Pago | `APP_USR-...` / `TEST-...` |
| `MP_SANDBOX` | `true`: usa `sandbox_init_point`; `false`: usa `init_point` | `true` |
| `STUDIO_ADDRESS` | Dirección del estudio (mapa del Home) | `Centro Histórico, San Luis Potosí, S.L.P.` |
| `STUDIO_LAT` / `STUDIO_LNG` | Coordenadas del estudio | `22.1517` / `-100.9765` |

Después de modificar `.env`:
```bash
php artisan config:clear
```

### Credenciales de prueba de Mercado Pago

1. Mercado Pago Developers → *Tus integraciones* → *Crear aplicación* → solución **Checkout Pro**, tipo de API **Preferences**.
2. *Pruebas → Cuentas de prueba*: crear una cuenta **Vendedor** y una **Comprador**.
3. *Pruebas → Credenciales de prueba*: copiar el **Access Token** a `MP_ACCESS_TOKEN`.
   - Token `TEST-...` → `MP_SANDBOX=true`
   - Token `APP_USR-...` de cuenta de prueba → `MP_SANDBOX=false`
4. Pagar con la cuenta **Comprador** (ventana de incógnito) y una tarjeta de prueba (*Pruebas → Tarjetas de prueba*), titular `APRO` para pago aprobado y `OTHE` para pago rechazado.

Sin `MP_ACCESS_TOKEN` la aplicación funciona: los pedidos se crean con pago pendiente y se muestra un aviso de conexión fallida.

---

## Base de datos

### Migraciones

| Migración | Contenido |
|---|---|
| `create_users_table` | Usuarios, `role` y `remember_token` |
| `create_categories_table` | Categorías (`slug` único, `display_order`, `is_active`) |
| `create_products_table` | Productos (`price`, `image_path`, `is_featured`, `is_active`, FK a categoría) |
| `create_orders_table` | Pedidos (`total`, `status`) |
| `create_order_items_table` | Renglones del pedido (copia de nombre y precio del producto) |
| `add_stock_to_products_table` | Existencias (`stock`) |
| `add_staff_roles_to_users_table` | Roles `admin`, `ventas`, `almacen`, `user` |
| `add_delivery_to_orders_table` | Entrega: `address`, `latitude`, `longitude`, `phone` |
| `add_payment_to_orders_table` | Pago: `payment_status`, `mp_preference_id`, `mp_payment_id`, `paid_at` |

### Seeders y Factories

| Seeder | Datos |
|---|---|
| `UserSeeder` | Un usuario por rol (ver *Usuarios de prueba*) |
| `CategorySeeder` | Tazas, Vasos, Regalos, Detalles |
| `ProductSeeder` | 13 productos con imagen, precio y stock 20 |
| `OrderSeeder` | 3 pedidos del cliente demo (entregado, enviado, pendiente) con dirección |

Factories: `UserFactory` (estados `admin()`, `ventas()`, `almacen()`), `CategoryFactory`, `ProductFactory`, `OrderFactory` (estado `paid()`). Se usan en los seeders y en las pruebas.

Comandos:
```bash
php artisan migrate                 # aplica migraciones pendientes
php artisan migrate --seed          # migraciones + datos de prueba
php artisan migrate:fresh --seed    # borra todas las tablas y recrea los datos de prueba
php artisan db:seed                 # solo seeders
```

### Modelos y relaciones

```
User 1 ── * Order 1 ── * OrderItem * ── 1 Product * ── 1 Category
```

| Modelo | Relaciones | Notas |
|---|---|---|
| `User` | `hasMany(Order)` | `ROLES`, `isAdmin()`, `isStaff()`, `hasRole(...)` |
| `Category` | `hasMany(Product)` | scope `active()` (activas, ordenadas por `display_order`) |
| `Product` | `belongsTo(Category)` | scope `active()`; casts de precio, stock y booleanos |
| `Order` | `belongsTo(User)`, `hasMany(OrderItem)` | `STATUSES`, `PAYMENT_STATUSES`, `isPaid()`, `markAsPaidWith()`, scope `countedAsSale()` |
| `OrderItem` | `belongsTo(Order)`, `belongsTo(Product)` | conserva `product_name` y `price` del momento de la compra |

Reglas de integridad:
- Borrar una categoría deja sus productos con `category_id = null` (`nullOnDelete`).
- Borrar un usuario borra sus pedidos (`cascadeOnDelete`); el panel solo permite borrar usuarios sin pedidos.
- Los productos no se borran: la baja es lógica (`is_active = false`).

---

## Usuarios de prueba

Creados por `UserSeeder`. Contraseñas exclusivas del entorno local de desarrollo.

| Rol | Correo | Contraseña | Acceso |
|---|---|---|---|
| Administrador | `admin@novena.com` | `admin123` | Todo el panel |
| Ventas | `ventas@novena.com` | `ventas123` | Dashboard y pedidos |
| Almacén | `almacen@novena.com` | `almacen123` | Dashboard y stock de productos |
| Cliente | `user@novena.com` | `user123` | Tienda, carrito, pedidos y perfil |

---

## Estructura del proyecto

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── Admin/            DashboardController, ProductController, CategoryController,
│   │   │                     OrderController, UserController
│   │   ├── AuthController    login, registro, logout
│   │   ├── StoreController   catálogo y página de producto
│   │   ├── CartController    carrito
│   │   ├── OrderController   checkout, creación y consulta de pedidos del cliente
│   │   ├── PaymentController pago con Mercado Pago, retorno y verificación
│   │   └── ProfileController perfil y contraseña
│   └── Requests/             Form Requests (validación)
├── Models/                   User, Category, Product, Order, OrderItem
├── Policies/OrderPolicy.php
├── Providers/AppServiceProvider.php   Gates
└── Services/
    ├── Cart.php              carrito en sesión
    ├── MercadoPago.php       cliente REST de Mercado Pago
    ├── ExcelExport.php       generación de .xlsx
    └── PdfExport.php         generación de PDF
config/services.php           credenciales de Mercado Pago y ubicación del estudio
database/                     migrations, factories, seeders
lang/es/validation.php        mensajes de validación en español
public/css/styles.css         estilos propios
public/js/scripts.js          login, mapas, gráficas, búsqueda en vivo, animaciones
public/Recursos/              imágenes y video del sitio
resources/views/
├── layouts/app.blade.php     esqueleto HTML (@yield)
├── components/               componentes Blade
├── admin/                    vistas del panel y plantilla del PDF
├── orders/                   Mis pedidos
└── *.blade.php               home, tienda, producto, carrito, checkout, perfil
routes/web.php                rutas
tests/Feature/                pruebas de funcionalidad
```

---

## Módulos

### Sitio público y cliente

| Módulo | Ruta | Controlador | Funcionalidad |
|---|---|---|---|
| Inicio | `/` | vista `home` | Portada, Acerca de, Servicios, mapa del estudio |
| Tienda | `/productos` | `StoreController@index` | Búsqueda, filtro por categoría, destacados, paginación (12) |
| Producto | `/productos/{product}` | `StoreController@show` | Detalle, cantidad, agregar al carrito, relacionados, "Agotado" |
| Carrito | `/carrito` | `CartController` | Agregar, cambiar cantidad, quitar; funciona sin sesión |
| Checkout | `/checkout` | `OrderController@create` | Dirección con búsqueda y mapa, teléfono, resumen |
| Pedido | `POST /pedidos` | `OrderController@store` | Crea el pedido, descuenta stock y abre Mercado Pago |
| Mis pedidos | `/mis-pedidos` | `OrderController@index/show` | Historial, estado del pedido y del pago, mapa de entrega |
| Pago | `/mis-pedidos/{order}/pagar`, `/pagos/retorno` | `PaymentController` | Pago, retorno y verificación con la API |
| Perfil | `/perfil` | `ProfileController` | Editar nombre/correo, cambiar contraseña |

### Panel de administración (`/admin`)

| Módulo | Ruta | Permiso | Funcionalidad |
|---|---|---|---|
| Inicio (dashboard) | `/admin` | `staff` | Indicadores, gráficas de ventas y más vendidos, últimos pedidos, por reabastecer |
| Reporte | `/admin/reporte.pdf`, `/admin/reporte.xlsx` | `staff` | Descarga del dashboard en PDF y Excel |
| Productos | `/admin/productos` | `manage-stock` | Listado con filtros, búsqueda en vivo, ajuste de stock, exportación a PDF y Excel |
| Alta/edición/baja | `POST/PUT/DELETE /admin/productos/...` | `admin` | Modal de producto, baja lógica y reactivación |
| Categorías | `/admin/categorias` | `admin` | Alta y eliminación |
| Pedidos | `/admin/pedidos` | `manage-orders` | Filtro por estado, detalle, cambio de estado, exportación a PDF y Excel |
| Usuarios | `/admin/usuarios` | `admin` | Alta de usuarios, cambio de rol, eliminación |

Reglas de negocio:
- El stock se descuenta al crear el pedido con un `UPDATE ... WHERE stock >= cantidad` (atómico) y regresa al cancelarlo.
- Un pedido cancelado no cambia de estado.
- Un pedido sin pago aprobado no puede marcarse como *enviado* ni *entregado*.
- "Ventas" del dashboard cuenta solo pedidos pagados y no cancelados (`Order::countedAsSale()`).

---

## Vistas Blade

- **Herencia:** `layouts/app.blade.php` define el esqueleto con `@yield('title')`, `@yield('content')` y `@stack('styles'|'scripts')`. El componente `<x-layout>` lo extiende con `@extends` / `@section`.
- **Componentes:** `<x-layout>`, `<x-page>`, `<x-navbar>`, `<x-flash>`, `<x-login-overlay>`, `<x-product-card>`, `<x-price>`, `<x-order-status>`, `<x-payment-status>`, `<x-map>`, `<x-delivery>`, `<x-admin.page>`, `<x-admin.stat>`, `<x-form.field>`.
- **Directivas:** `@if`, `@foreach`, `@forelse`, `@can`, `@auth`, `@guest`, `@error`, `@session`, `@csrf`, `@method`, `@push`, `@stack`, `@once`, `@class`, `@selected`, `@checked`.

---

## Formularios y validación

- Form Requests: `LoginRequest`, `RegisterRequest`, `ProfileRequest`, `PasswordRequest`, `CartItemRequest`, `CheckoutRequest`, `ProductRequest`, `CategoryRequest`, `UserRequest`. Validaciones simples del panel con `$request->validate()`.
- Mensajes de error en español (`lang/es/validation.php`) mostrados con `@error` y alertas de Bootstrap.
- Retroalimentación de acciones con *toasts* (`session('status')`, componente `<x-flash>`).
- Todos los formularios `POST/PUT/PATCH/DELETE` incluyen `@csrf`; los métodos distintos de `POST` usan `@method`.

---

## Autenticación

| Elemento | Implementación |
|---|---|
| Guard | `web`, driver `session` (`config/auth.php`) |
| Provider | `users`, driver `eloquent`, modelo `App\Models\User` |
| Sesión | Driver `file` (`SESSION_DRIVER`), cookie de sesión cifrada |
| Login | `Auth::attempt($credenciales, $recordar)` y `session()->regenerate()` |
| "Recordarme" | Cookie `remember_web_*` con el `remember_token` del usuario |
| Registro | `User::create()` + `Auth::login($user)` |
| Logout | `Auth::logout()`, `session()->invalidate()`, `regenerateToken()` |
| Rutas protegidas | Middleware `auth` (perfil, checkout, pedidos, pagos); redirección al login con `redirect()->intended()` |

---

## Autorización

Gates en `AppServiceProvider`:

| Gate | Roles | Uso |
|---|---|---|
| `admin` | admin | Alta/edición/baja de productos, categorías, usuarios |
| `staff` | admin, ventas, almacen | Acceso al panel y dashboard |
| `manage-orders` | admin, ventas | Pedidos y su exportación |
| `manage-stock` | admin, almacen | Listado de productos, stock y su exportación |
| `customer` | visitante, cliente | Carrito, checkout y "Mis pedidos" (el personal no compra) |

- **Policy:** `OrderPolicy@view`: un cliente solo ve sus propios pedidos (`->can('view', 'order')` en las rutas).
- **Middleware:** `can:<gate>` en los grupos de rutas; respuesta 403 si no hay permiso.
- **Vistas:** `@can` oculta pestañas, botones e indicadores según el rol.

---

## APIs consumidas

### Mercado Pago (pagos)
Cliente REST en `app/Services/MercadoPago.php` con el cliente HTTP de Laravel (`Http::withToken`).

| Llamada | Uso |
|---|---|
| `POST /checkout/preferences` | Crea la preferencia con los artículos del pedido (precios de la BD, MXN) y `external_reference = id del pedido` |
| `GET /v1/payments/{id}` | Verifica el pago al regresar desde Mercado Pago |
| `GET /v1/payments/search?external_reference=` | Busca el pago aprobado de un pedido (botón "Ya pagué" y al abrir el pedido) |

Un pedido se marca como pagado solo si el pago está `approved`, pertenece al pedido del usuario autenticado, es posterior al pedido y el monto coincide con el total.

### OpenStreetMap / Nominatim (mapas)
- Leaflet + mosaicos de OpenStreetMap: mapa del estudio (Home), selección de entrega (checkout) y ubicación del pedido (detalle).
- Nominatim `GET /search`: geocodificación de la dirección escrita en el checkout (una consulta por clic).
- Componente `<x-map>`; lógica en `public/js/scripts.js` (`[data-map]`).

---

## Exportación de archivos

| Exportación | Ruta | Contenido |
|---|---|---|
| Dashboard | `/admin/reporte.pdf`, `/admin/reporte.xlsx` | Indicadores, ventas de 30 días, más vendidos, últimos pedidos, por reabastecer (según el rol). En Excel, una hoja por sección |
| Productos | `/admin/productos/exportar/{pdf\|xlsx}` | Productos con los filtros activos de la lista |
| Pedidos | `/admin/pedidos/exportar/{pdf\|xlsx}` | Pedidos con el filtro de estado activo: cliente, total, estado, pago y dirección |

- PDF: dompdf, carta horizontal con número de página (`app/Services/PdfExport.php`). Plantillas: `admin/dashboard-pdf.blade.php` y `admin/table-pdf.blade.php`.
- Excel: OpenSpout, encabezados en negritas, números como celdas numéricas (`app/Services/ExcelExport.php`).
- Cada exportación usa la misma consulta y los mismos permisos que la pantalla correspondiente.

---

## Pruebas

```bash
php artisan test
```

- 38 pruebas de funcionalidad en `tests/Feature` (tienda, carrito, checkout, pagos, roles, panel, exportaciones).
- Usan SQLite en memoria; no modifican la base de MySQL.
- Las llamadas a Mercado Pago se simulan con `Http::fake()`; `Http::preventStrayRequests()` impide llamadas reales.

Formato de código:
```bash
vendor/bin/pint
```

---

## Limitaciones conocidas

- En `localhost`, Mercado Pago no regresa automáticamente al sitio (`auto_return` requiere URL `https` pública). El pago se confirma al abrir el pedido o con el botón "Ya pagué, verificar pago". Con el sitio publicado en `https`, el regreso automático se activa sin cambios de código.
- No hay webhook de Mercado Pago (requiere URL pública).
- El carrito vive en la sesión: se pierde al cerrar sesión.
