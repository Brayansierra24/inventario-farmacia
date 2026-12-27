# Inventario de farmacia: sitio web

Sitio web del Proyecto ACA de Arquitectura de Software. Permite iniciar sesión, administrar medicamentos, registrar entradas y salidas, y ver alertas de stock bajo y de vencimiento. También ofrece una API REST para que las apps de escritorio y móvil usen la misma base de datos.

**Tecnologías:** PHP 8.1 o superior sin framework, MySQL 8 o superior, HTML y CSS.

## Instalación

Necesitas PHP con la extensión `pdo_mysql` y un servidor MySQL encendido. Para comprobar PHP:

```powershell
php -m | findstr pdo_mysql
```

1. **Crea la base de datos.** En MySQL Workbench, conéctate a tu servidor, abre `database/farmacia.sql` (File > Open SQL Script) y ejecútalo completo con el botón del rayo. Crea la base `farmacia_inventario` con datos ficticios.

2. **Configura la conexión.** Desde la carpeta del proyecto, copia el archivo de ejemplo:

   ```powershell
   Copy-Item config/config.example.php config/config.php
   ```

   Abre `config/config.php` y escribe el puerto, el usuario y la contraseña de tu MySQL. El puerto es el que muestra tu conexión en Workbench. Este archivo está en `.gitignore` para que tu contraseña no llegue al repositorio.

3. **Enciende el sitio:**

   ```powershell
   php -S 127.0.0.1:8000 -t public public/index.php
   ```

4. Abre <http://127.0.0.1:8000> y entra con el usuario de demostración `admin` y la contraseña `Farmacia2026`. Para apagar el sitio, presiona `Ctrl + C` en la terminal.

Si quieres volver a los datos iniciales, ejecuta `DROP DATABASE farmacia_inventario;` en Workbench (borra todo lo registrado) y repite el paso 1.

El servidor integrado de PHP sirve para desarrollo y para la demostración, no para publicar el sitio en internet.

## Opción rápida en Windows: doble clic

Si no quieres usar tu servidor MySQL, `iniciar.bat` crea y enciende uno propio para este proyecto. Necesita PHP y MySQL Server 8 instalado en `C:\Program Files\MySQL`.

1. Copia `config/config.example.php` como `config/config.php` y escribe puerto `3308`, usuario `root` y una clave a tu elección.
2. Haz doble clic en `iniciar.bat`. La primera vez crea la base con los datos de ejemplo; después solo enciende MySQL y la página, y abre el navegador.
3. Deja la ventana abierta mientras uses la página. Para apagar todo, presiona Enter en ella.

Los datos se guardan en la carpeta `farmacia-mysql` de tu usuario de Windows. Cambiar la clave en `config.php` después de la primera vez no la cambia en MySQL.

## Arquitectura por capas

Cada capa solo habla con la siguiente. La web y la API comparten los servicios, así que las reglas se escriben una sola vez.

```mermaid
flowchart TD
    N[Navegador] --> W[WebControlador + Vistas]
    E[App de escritorio] -->|JSON| A[ApiControlador]
    M[App móvil] -->|JSON| A
    W --> S[Servicios: reglas de negocio]
    A --> S
    S --> R[Repositorios: consultas SQL]
    R --> B[(MySQL)]
```

Los diagramas de componentes, despliegue, secuencia y base de datos están en [`diagramas/`](diagramas/README.md).

| Carpeta | Capa | Qué hace |
|---|---|---|
| `public/` | Entrada | `index.php` recibe todas las peticiones; `css/` tiene los estilos |
| `app/Vistas/` | Presentación | Páginas HTML |
| `app/Controladores/` | Controladores | Reciben la petición y devuelven HTML (`WebControlador`) o JSON (`ApiControlador`) |
| `app/Servicios/` | Negocio | Validaciones, stock, alertas e inicio de sesión |
| `app/Repositorios/` | Datos | Consultas preparadas con PDO |
| `app/Nucleo/` | Apoyo | Conexión a MySQL y errores de negocio |
| `config/` | Configuración | Datos de conexión |
| `database/` | Base de datos | Script de creación y datos de ejemplo |

### Reglas principales

- El stock solo cambia con entradas y salidas. Al crear un medicamento, su stock inicial queda como la primera entrada.
- Una salida mayor al stock se rechaza. Cada movimiento usa una transacción que bloquea la fila, y MySQL también impide un stock menor que 0.
- Eliminar un medicamento lo oculta (`activo = 0`), pero conserva su historial.
- Hay alerta cuando el stock es menor o igual al mínimo, y cuando el producto ya venció o vence en 30 días o menos.
- Las contraseñas se guardan con hash bcrypt, y los tokens de la API con hash SHA-256.

## API REST

Dirección base: `http://127.0.0.1:8000/api`. Envía y recibe JSON. Todos los endpoints, menos `login`, exigen el encabezado `Authorization: Bearer <token>`. El token dura 12 horas.

| Método | Ruta | Descripción |
|---|---|---|
| POST | `/login` | Recibe `usuario` y `clave`; devuelve el `token` |
| POST | `/logout` | Invalida el token |
| GET | `/categorias` | Lista las categorías |
| GET | `/medicamentos` | Lista los medicamentos; `?buscar=texto` filtra por nombre, lote o categoría |
| GET | `/medicamentos/{id}` | Muestra un medicamento |
| POST | `/medicamentos` | Crea un medicamento |
| PUT | `/medicamentos/{id}` | Edita un medicamento (envía todos los campos; `stock` se ignora) |
| DELETE | `/medicamentos/{id}` | Elimina un medicamento |
| GET | `/movimientos` | Muestra los últimos 200 movimientos; `?medicamento_id=1` filtra por medicamento |
| POST | `/movimientos` | Registra una entrada o una salida |
| GET | `/alertas` | Devuelve `stock_bajo` y `por_vencer` |

Crear un medicamento:

```json
{
  "nombre": "Dolex 500 mg", "categoria_id": 1, "lote": "DOL-001",
  "fecha_vencimiento": "2028-05-30", "precio": 5200, "stock": 20, "stock_minimo": 5
}
```

Registrar una salida (`tipo` puede ser `entrada` o `salida`; `motivo` es opcional):

```json
{ "medicamento_id": 1, "tipo": "salida", "cantidad": 3, "motivo": "Venta" }
```

Los errores llegan como `{"error": "mensaje"}` con estos códigos: 400 JSON inválido, 401 sin sesión, 404 no existe, 409 stock insuficiente o lote repetido, 422 datos inválidos, 500 error del servidor.

Ejemplo en PowerShell:

```powershell
$api = "http://127.0.0.1:8000/api"
$login = Invoke-RestMethod "$api/login" -Method Post -ContentType "application/json" -Body '{"usuario":"admin","clave":"Farmacia2026"}'
Invoke-RestMethod "$api/alertas" -Headers @{ Authorization = "Bearer $($login.token)" }
```

### Conectar la app móvil

- **Emulador de Android en el mismo equipo:** usa `http://10.0.2.2:8000/api`.
- **Celular real en la misma red Wi-Fi:** enciende el sitio con `php -S 0.0.0.0:8000 -t public public/index.php` y usa la IP del computador, por ejemplo `http://192.168.1.10:8000/api`. Windows puede pedir permiso en el firewall.
- Android bloquea `http://` por defecto: la app debe permitirlo para las pruebas (`usesCleartextTraffic`).
