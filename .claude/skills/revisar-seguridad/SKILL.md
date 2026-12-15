---
name: revisar-seguridad
description: >-
  Usar al revisar la seguridad del plugin local_chatbot, o al tocar permisos, páginas nuevas, archivos servidos,
  formularios y acciones AJAX, consultas a la base, enlaces externos, datos que se envían al proveedor de IA,
  consentimiento o credenciales. Complementa /security-review con lo propio de este proyecto.
---

# Revisión de seguridad del plugin

Reportar cada hallazgo con `archivo:línea`, el escenario concreto (quién, con qué entrada, qué obtiene) y el arreglo.
Después de corregir, correr los verificadores (`cli/verificar_*.php`).

## Lo propio de este proyecto

- **Consentimiento** (`classes/profile.php`, `RU-CONS-002`): `has_consent()` compara contra `disclosure_version()` y
  **no tiene excepción por rol**, ni siquiera para el admin del sitio. Ya se quitó una vez un
  `if (is_siteadmin($userid)) return true;` que contradecía el requisito.
- **Archivos servidos** (`local_chatbot_pluginfile()` en `lib.php`): solo las áreas de `$allowedareas`; `kb_document`
  exige `local/chatbot:managekb` y las demás comparan el `userid` de la fila dueña (`$ownertables`) con `$USER->id`. Un
  área nueva va en **las dos** listas, con su tabla dueña. Nunca servir un archivo por `itemid` sin comparar el dueño.
- **Enlaces externos**: toda petición HTTP a una URL que venga del modelo o de la persona pasa por
  `centro_recursos::verify_url()` (protección SSRF del Modo C del Centro de recursos).
- **Datos al proveedor de IA**: `classes/pseudonymizer.php` traduce identidades reales a pseudónimos antes de que salgan
  hacia el proveedor (gobernanza del Módulo 1: minimizar los datos personales). Un prompt nuevo no lleva nombre real,
  correo ni datos que no necesite la tarea.
- **Matriz de acceso**: `cli/verificar_matriz_acceso.php` fija quién puede abrir qué. Una página o capacidad nueva entra
  en esa matriz.
- **Guardas del asistente**: `classes/guardrails.php`, con `cli/verificar_guardrails.php`.
- **Credenciales**: nunca una clave literal en un archivo versionado (variables de entorno y plantillas `*.example`);
  `config.php`, `.env` y todo `tools/operacion/` están en `.gitignore`, y `tools/operacion/deploy_vps.py` nunca se comitea
  ni sale del equipo. El hook `tools/hooks/pre-commit` bloquea secretos; `--no-verify` solo para un falso positivo
  comprobado.

## Lo general de Moodle

- Cada página: `require_login()` con su curso o contexto y `require_capability()` antes de leer o escribir datos.
- Toda acción que cambia datos (incluidos los `ajax_*.php`): `require_sesskey()` / `confirm_sesskey()`.
- Parámetros con `required_param()` / `optional_param()` y el `PARAM_*` que corresponda; nunca `$_GET` / `$_POST`.
- Base de datos con `$DB` y parámetros (`?` o `:nombre`, `get_in_or_equal()` para listas); nunca concatenar valores.
- Salida escapada (`s()`, `format_string()`, `format_text()` con contexto). El HTML que produce el modelo es entrada no
  confiable: se limpia antes de mostrarse.
