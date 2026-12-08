# Práctica 4.3 · Configuraciones y aprovisionamiento de entornos

Simulación de una arquitectura de cinco nodos con Docker Compose. Cada nodo es
un contenedor con una sola responsabilidad y la única entrada es el proxy NGINX.

| Nodo | Imagen | Responsabilidad | Puerto | Redes |
| ---- | ------ | --------------- | ------ | ----- |
| `cliente` | nginx:1.27-alpine | Hace de usuario: prueba los accesos | — | red_publica |
| `proxy` | nginx:1.27-alpine | Proxy inverso, punto de entrada | 8080, publicado en el anfitrión | red_publica, red_interna |
| `backend` | Laravel 12 sobre PHP 8.3 | API, `GET /api/health` | 8000, solo interno | red_interna, red_datos |
| `db` | postgres:16-alpine | Base de datos | 5432, solo interno | red_datos |
| `archivos` | nginx:1.27-alpine | Servidor de archivos estáticos | 80, solo interno | red_interna |

`red_interna` y `red_datos` son redes `internal`: no tienen salida al exterior,
y el puerto 5432 de PostgreSQL no se publica en el anfitrión.

## Ruta de una solicitud

```
cliente --8080--> proxy --/api/------> backend:8000 --5432--> db
                        --/archivos/--> archivos:80
```

## Archivos

| Archivo | Para qué |
| ------- | -------- |
| `compose.yaml` | Los cinco nodos, sus redes y dependencias |
| `nginx/proxy.conf` | Configuración del proxy inverso |
| `Dockerfile` | Imagen del backend con el driver `pdo_pgsql` |
| `routes/api.php` | `GET /api/health`, que también comprueba la base de datos |
| `archivos/publico/` | Contenido del servidor de archivos |
| `.env.compose.example` | Plantilla de variables, sin credenciales |

## Variables

Las credenciales no están en el repositorio. Se copian de la plantilla y se
completan en local:

```bash
cp .env.compose.example .env.compose
php artisan key:generate --show   # valor para APP_KEY
```

| Variable | Usada por |
| -------- | --------- |
| `APP_KEY` | backend |
| `POSTGRES_DB`, `POSTGRES_USER`, `POSTGRES_PASSWORD` | db |
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | backend |

## Levantar y comprobar

```bash
docker compose up -d --build
docker compose exec proxy nginx -t
docker compose exec proxy curl -s http://backend:8000/api/health
docker compose exec cliente curl -i http://proxy:8080/api/health
docker compose exec cliente curl -s http://proxy:8080/archivos/manual-despliegue.txt
docker compose exec cliente nc -zv -w 3 db 5432        # debe fallar
docker compose exec cliente nc -zv -w 3 backend 8000   # debe fallar
```

Desde el anfitrión: `curl -i http://localhost:8080/api/health`.

## Pruebas

```bash
php artisan test
```
