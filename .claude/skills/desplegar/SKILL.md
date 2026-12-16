---
name: desplegar
description: >-
  Usar al desplegar el plugin local_chatbot o trabajar en los dos VPS (el propio y el del cliente):
  subir una versión, correr upgrade.php, respaldar o revertir, comparar versiones entre servidores,
  aplicar parches de seguridad del sistema (dnf, CVE) o revisar que el sitio siga arriba.
---

# Despliegue y los dos VPS

Texto movido desde el `CLAUDE.md` raíz, sin cambios. Los datos de conexión no están aquí ni deben estar: solo en `tools/operacion/deploy_vps.py` (en `.gitignore`).

## Los dos VPS

Hay un VPS propio y un VPS del cliente, y **deben mantenerse en la misma
versión de plugin y de Moodle** (5.2.2 al momento de este documento), con
el mismo instrumento de diagnóstico cargado y los mismos duplicados
ocultados en el curso. Los datos de conexión (IP, puerto, usuario,
contraseña) están **solo** en `tools/operacion/deploy_vps.py`, que está en `.gitignore` a
propósito — nunca lo comitees, nunca lo subas a un Drive compartido, nunca
lo pegues en un documento que salga del equipo. Si hace falta compartir el
proceso de despliegue con alguien externo, describe el patrón (respaldo →
subir → `php -l` → `admin/cli/upgrade.php --non-interactive` → purgar
cachés → correr verificadores → comprobar HTTP) sin los valores reales.

Los demás scripts de operación (`tools/operacion/`: `apply_hardening.py`,
`audit_security.py`, `check_courses_status.py`, etc.) también están en
`.gitignore` por la misma razón: llevan o pueden llevar credenciales del
servidor en texto plano.

Patrón de despliegue seguro ya probado: activar modo mantenimiento, leer la
versión esperada del propio `version.php` local con regex (no hardcodearla
— una versión vieja hardcodeada ya hizo revertir una instalación correcta
dándola por fallida), instalar, y si la versión en base no calza con la
esperada, revertir automáticamente. Nunca borrar una carpeta montada de
Docker para revertir — reemplazar su contenido con rsync/copia; borrar el
punto de montaje ya rompió el bind mount una vez y tumbó el sitio.
En el VPS del cliente (sin Docker; PHP como `nginx`) los comandos de PHP se corren
**desde un directorio que `nginx` pueda leer** (`cd /tmp && runuser -u nginx -- php …`):
desde `/root`, `setup.php` imprime `chdir(): Permission denied` y ese aviso se pegó
a la versión leída de la base, así que el despliegue de la v1.44.0 (30-11) la dio
por fallida y dejó el sitio en mantenimiento hasta terminarlo a mano. Buscar la
versión con una marca (`echo "VERSION=".…`), no tomar la última línea de la salida.

**SELinux en el VPS del cliente (Enforcing).** Copiar el plugin desde `/tmp` con `cp -a` conserva la etiqueta
`user_tmp_t`, y php-fpm no puede leer los archivos: el sitio da 500 («Failed opening required
'[dirroot]/local/chatbot/db/access.php'») mientras la CLI y los verificadores funcionan, así que nada avisa antes de
quitar el mantenimiento. Pasó con la v1.51.0 (16-12-2026, unos minutos caído). Después de copiar, siempre
`restorecon -R /var/www/moodle/public/local/chatbot` (no cambia contenido ni permisos; `ls -Z` debe mostrar
`httpd_sys_content_t`), y dar el despliegue por bueno solo si el login responde 200 por HTTP. El script local
`tools/operacion/m0/despliegue/desplegar_cliente.py` ya lo hace.

**Avisos de seguridad del sistema.** CVE = número de una falla conocida; «EXPLOTADA»/KEV = ya se usa en ataques
reales. Prioridad: explotadas, luego severidad alta, luego el resto. Se aplican con `dnf upgrade -y <paquete>` en cada
VPS (primero `--assumeno` para ver qué toca) y se comprueba que Nginx/PHP-FPM/MariaDB o los contenedores sigan arriba.

**Respaldos fuera del directorio web.** Una copia `chatbot.bak-*` dentro de
`public/local/` queda servida por el sitio y Moodle la tiene delante al escanear
plugins. Van en `/opt/moodle_project/respaldos_plugin/` (VPS propio) y
`/root/respaldos_plugin/` (VPS del cliente). Tampoco se revierte el código
después de correr `upgrade.php`: dejaría la base por delante y Moodle se negaría
a arrancar. Por eso los verificadores (puros, no tocan la BD) se corren **antes**
de migrar. Antes de correrlos hay que purgar **solo la caché de idiomas**
(`admin/cli/purge_caches.php --lang`, no toca la base). Si no se purga, una cadena
nueva sale como `[[clave]]` y `verificar_puente.php` falla. Eso revirtió el primer
despliegue de la v1.16.4 al cliente el 09-10, que venía de la v1.14.0 y no tenía
las cadenas `stage6_*`.

**Estado real de `tools/desplegar/desplegar_plugin.py`.** No se ha corrido nunca
con datos reales: su `servidores.json` es la plantilla sin completar. Además, en
modo `docker` sube por SFTP a la ruta *del contenedor* (que en el host no existe)
y corre `php -l` en el host, donde no hay PHP. Revisarlo y probarlo antes de
confiar en él. El 29-09 se desplegó con scripts propios que no quedaron
versionados.

Los dos servidores tienen el plugin idéntico al repo en contenido (verificado
archivo por archivo el 29-09). El VPS propio conserva CRLF en unos 44 archivos,
que no cambia nada; el del cliente, LF.
