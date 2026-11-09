# Novena Studio · Proyecto Final

Tienda en línea de Novena Studio hecha en Laravel. Los clientes ven el catálogo, buscan y filtran productos, los agregan
al carrito, hacen pedidos y consultan su historial. Los administradores gestionan categorías y productos desde un panel.

## Requisitos

- PHP 8.3 o superior (con las extensiones `pdo_mysql`, `mbstring`, `xml`)
- Composer
- MySQL

Bootstrap y Bootstrap Icons se cargan por CDN, no hace falta instalar nada con npm.

## Instalación

1. Clonar (o descomprimir) el proyecto y entrar a la carpeta:
   ```bash
   git clone https://github.com/FernandoMorin/MorinTorres_ProyectoFinal_Interactivas.git
   cd MorinTorres_ProyectoFinal_Interactivas
   ```
2. Instalar dependencias:
   ```bash
   composer install
   ```
3. Crear el archivo de entorno y la clave de la aplicación:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
4. Crear la base de datos en MySQL:
   ```sql
   CREATE DATABASE novena_database;
   ```
5. Configurar las credenciales en `.env`:
   ```
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=novena_database
   DB_USERNAME=root
   DB_PASSWORD=tu_contraseña
   ```
6. Ejecutar migraciones y seeders (crea las tablas, 2 usuarios, 4 categorías, 13 productos y 3 pedidos de prueba):
   ```bash
   php artisan migrate --seed
   ```
7. Iniciar el servidor:
   ```bash
   php artisan serve
   ```
8. Abrir http://localhost:8000

Para reiniciar la base con los datos de prueba: `php artisan migrate:fresh --seed` (borra todo lo que haya).

## Usuarios de prueba

| Rol | Correo | Contraseña |
|---|---|---|
| Administrador | `admin@novena.com` | `admin123` |
| Cliente (con pedidos) | `user@novena.com` | `user123` |

## Funcionalidades

- **Tienda:** búsqueda por nombre, filtro por categoría, paginación, destacados y página propia de cada producto.
- **Carrito:** agregar, cambiar cantidad y quitar productos (funciona sin iniciar sesión).
- **Pedidos:** el carrito se convierte en pedido; "Mis pedidos" muestra el historial y el estado de cada uno.
- **Cuenta:** registro, inicio de sesión, editar perfil y cambiar contraseña.
- **Panel admin:** crear categorías y crear, editar o eliminar productos con imagen.

## Estructura principal

- `routes/web.php`: rutas de la tienda, carrito, pedidos, perfil y panel admin
- `app/Http/Controllers`: `StoreController`, `CartController`, `OrderController`, `ProfileController`, `AuthController`, `AdminController`
- `app/Http/Requests`: validación con Form Requests
- `app/Models`: `User` (hasMany pedidos), `Category` (hasMany productos), `Product` (belongsTo categoría), `Order` y `OrderItem`
- `app/Policies/OrderPolicy.php`: cada cliente solo ve sus propios pedidos
- `app/Services/Cart.php`: el carrito (guardado en la sesión)
- `database/migrations`, `database/factories`, `database/seeders`
- `resources/views/components`: componentes Blade (`<x-layout>`, `<x-navbar>`, `<x-product-card>`, `<x-page>`, `<x-price>`…)
- `public/css/styles.css`, `public/js/scripts.js`: estilos y animaciones
- `lang/es/validation.php`: mensajes de validación en español

## Tests

```bash
php artisan test
```

Usan SQLite en memoria, no tocan la base de MySQL.
