# Registro de Usuarios (PHP + MySQL + Docker)

Aplicación web de registro de usuarios con operaciones CRUD (crear, listar, editar y eliminar) y envío de un correo de confirmación mediante PHPMailer. El frontend es una página HTML con Materialize CSS que se comunica con scripts PHP por `fetch` (JSON), y todo corre en contenedores Docker.

## Tecnologías

| Capa | Tecnología |
|---|---|
| Frontend | HTML, JavaScript, Materialize CSS |
| Backend | PHP 8.2 + Apache |
| Base de datos | MySQL 8.0 (local con Docker) o TiDB Cloud (producción) |
| Correo | PHPMailer 7 (SMTP de Gmail) |
| Infraestructura | Docker y Docker Compose (build multi-etapa con Composer) |

## Estructura del proyecto

```
.
├── index.html           # Interfaz (formulario + tabla de registros)
├── guardar.php          # INSERT de un usuario
├── obtener.php          # SELECT de todos los usuarios
├── actualizar.php       # UPDATE de un usuario
├── eliminar.php         # DELETE de un usuario
├── enviar_correo.php    # Envía correo de confirmación (PHPMailer)
├── conexion.php         # Conexión a la BD (lee variables de entorno)
├── config.php           # Carga el .env y la función env()
├── test.php             # Prueba rápida de conexión (borrar en producción)
├── db/init.sql          # Esquema inicial de la tabla `usuarios`
├── Dockerfile           # Imagen PHP 8.2 + Apache (puerto 10000)
├── docker-compose.yml   # Servicios web + db
├── composer.json/.lock  # Dependencias PHP
├── .env.example         # Plantilla de variables (SÍ se sube)
├── .env                 # Variables reales (NO se sube)
└── .gitignore
```

## Requisitos

- [Docker](https://docs.docker.com/get-docker/) y Docker Compose v2
- [Git](https://git-scm.com/)
- Una contraseña de aplicación de Google si quieres probar el envío de correos

## Instalación y ejecución local

1. **Clonar el repositorio**
   ```bash
   git clone https://github.com/<TU_USUARIO>/<TU_REPO>.git
   cd <TU_REPO>
   ```

2. **Crear el archivo de variables de entorno**
   ```bash
   cp .env.example .env
   ```
   Abre `.env` y rellena tus valores (ver tabla de abajo).

3. **Levantar los contenedores**
   ```bash
   docker compose up -d --build
   ```
   La primera vez, MySQL crea la base de datos y la tabla `usuarios` automáticamente a partir de `db/init.sql`.

4. **Abrir la aplicación**: <http://localhost:8080>

5. **Probar la conexión a la BD** (opcional): <http://localhost:8080/test.php>

Para detener todo: `docker compose down` (añade `-v` si también quieres borrar los datos de MySQL).

## Variables de entorno

Todas las credenciales viven en `.env`, que **no se sube a GitHub**. La plantilla es `.env.example`.

| Variable | Descripción | Ejemplo |
|---|---|---|
| `DB_HOST` | Host de la base de datos (`db` en Docker Compose) | `db` |
| `DB_PORT` | Puerto (3306 MySQL, 4000 TiDB) | `3306` |
| `DB_NAME` | Nombre de la base de datos | `registro_db` |
| `DB_USER` | Usuario de la BD | `root` |
| `DB_PASS` | Contraseña de la BD (también es la del root de MySQL en Docker) | — |
| `DB_SSL` | `true` para conexión cifrada (obligatorio en TiDB Cloud) | `false` |
| `DB_SSL_CA` | Ruta al certificado CA (opcional) | `/etc/ssl/certs/ca-certificates.crt` |
| `MAIL_DRIVER` | `smtp` (PHPMailer) o `brevo` (API HTTPS, para Render gratis) | `smtp` |
| `BREVO_API_KEY` | Clave de API de Brevo (solo con `MAIL_DRIVER=brevo`) | — |
| `SMTP_HOST` | Servidor SMTP | `smtp.gmail.com` |
| `SMTP_PORT` | Puerto SMTP (STARTTLS) | `587` |
| `SMTP_USER` | Cuenta que envía los correos | `tu_correo@gmail.com` |
| `SMTP_PASS` | Contraseña de aplicación de Google | — |
| `SMTP_FROM` / `SMTP_FROM_NAME` | Remitente visible | `Plataforma Escolar` |
| `WEB_PORT` | Puerto local de la web | `8080` |

## Endpoints

| Archivo | Método | Cuerpo (JSON) | Descripción |
|---|---|---|---|
| `obtener.php` | GET | — | Lista todos los usuarios |
| `guardar.php` | POST | `nombre`, `email`, `telefono` | Crea un usuario |
| `actualizar.php` | POST | `id`, `nombre`, `email`, `telefono` | Actualiza un usuario |
| `eliminar.php` | POST | `id` | Elimina un usuario |
| `enviar_correo.php` | POST | `nombre`, `email`, `telefono` | Envía el correo de confirmación |

## Despliegue en producción (Render + TiDB Cloud)

El `Dockerfile` ya expone Apache en el puerto `10000`, que es el que espera Render. En el panel de Render (Environment) define las mismas variables del `.env`, apuntando a TiDB Cloud:

```
DB_HOST=<host de TiDB Cloud>
DB_PORT=4000
DB_USER=<usuario>
DB_PASS=<contraseña>
DB_NAME=registro_db
DB_SSL=true
DB_SSL_CA=/etc/ssl/certs/ca-certificates.crt
SMTP_*=...
```

Crea la tabla `usuarios` en TiDB ejecutando el contenido de `db/init.sql`.

### Correo en Render (plan gratis)

Render bloquea los puertos SMTP 25, 465 y 587 en los servicios gratuitos, por lo que Gmail por SMTP falla con `Network is unreachable`. Para enviar correos sin pagar, usa la API HTTPS de Brevo:

```
MAIL_DRIVER=brevo
BREVO_API_KEY=<tu clave de API de Brevo>
SMTP_FROM=<remitente verificado en Brevo>
SMTP_FROM_NAME=Plataforma Escolar
```

En local (Docker) puedes seguir con `MAIL_DRIVER=smtp`.

## Control de versiones y seguridad

- `.gitignore` excluye `.env`, `vendor/`, volúmenes de MySQL (`mysql_data/`), logs, temporales y llaves/certificados.
- `.dockerignore` evita que `.env` y `.git` terminen dentro de la imagen.
- Las contraseñas **nunca** se escriben en el código: se leen con `getenv()` desde `.env` (local) o desde el panel del hosting (producción).
- Si alguna credencial se llegó a subir por error, **cámbiala de inmediato**: borrar el archivo del repo no la elimina del historial de Git.

### Flujo de trabajo con Git

```bash
git status                       # revisa que .env NO aparezca
git add .
git commit -m "Descripción del cambio"
git push origin main
```

## Autor

Santiago Rodríguez Rodríguez
