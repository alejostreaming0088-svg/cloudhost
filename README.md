# FORJA HOSTING

Plataforma propia de hosting desarrollada con PHP 8.3 puro, MariaDB, Nginx y Docker Compose.

## Arquitectura

- `nginx`: entrada pública en los puertos 80/443.
- `php`: aplicación PHP-FPM; no tiene acceso al socket Docker.
- `mariadb`: base principal y motor privado, sin puerto publicado.
- `control-plane`: API interna autorizada que administra contenedores Docker y certificados.
- Volúmenes persistentes: MariaDB, certificados Nginx y respaldos.

El aislamiento de archivos se implementa con una ruta exclusiva por usuario. Las operaciones Docker y MariaDB pasan por servicios internos validados; los formularios no aceptan comandos arbitrarios.

## Requisitos

- Ubuntu 22.04/24.04
- Docker Engine y Docker Compose v2
- DNS apuntando al servidor para certificados reales

## Instalación

```bash
cd forja-hosting
cp .env.example .env
```

Edita `.env` y sustituye todas las contraseñas y `APP_KEY`. Luego inicia:

```bash
docker compose up -d --build
```

La aplicación quedará disponible en `http://localhost`. En producción configura DNS y HTTPS.

## Acceso inicial

Registra un usuario desde `/register.php`. Para convertir una cuenta en administrador, ejecuta:

```bash
docker compose exec mariadb mariadb -uroot -p"$DB_ROOT_PASSWORD" forja_hosting \
  -e "UPDATE users u JOIN roles r ON r.id=u.role_id SET u.role_id=1 WHERE u.email='tu-correo';"
```

La variable `$DB_ROOT_PASSWORD` debe coincidir con `.env`.

## Nginx y SSL

Los dominios agregados generan archivos validados dentro de `docker/nginx/generated`. El plano de control recarga Nginx después de validar la configuración. Let's Encrypt se solicita mediante el plano de control con certificados almacenados en el volumen `nginx_certs`.

## Seguridad operativa

- CSRF en formularios.
- Contraseñas con `password_hash`.
- Sesiones HTTPOnly/SameSite.
- Consultas PDO preparadas.
- Archivos aislados por usuario.
- Nombre y ruta validados.
- SQL administrativo limitado a métodos internos.
- MariaDB sin puerto publicado.
- Socket Docker solo montado en `control-plane`.
