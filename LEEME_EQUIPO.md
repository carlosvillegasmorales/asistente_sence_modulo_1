# Asistente de IA — SENCE / Interfases Consultores

Estado del repositorio al **15-12-2026**: Moodle **5.2.1+** (Build 20260722) con el plugin del asistente
(`local_chatbot`) en **M1-v1.47.0** (versión `2026113023`). El plugin cubre el Módulo 1 anterior (Tutor, Coach,
Evaluador formativo), el nuevo Módulo 1 «Núcleo» (rama `modulo1-nucleo`) y los Módulos 2 y 3.

Los dos servidores (el propio y el del cliente) deben estar en la misma versión, pero este archivo no la registra:
para saber qué corre en cada uno, ver la última entrada de `docs/ESTADO_TRABAJO.md` o comprobarlo con la skill
`desplegar`.

Es el proyecto completo en un solo repositorio, sin historial previo. El plugin está **dentro**, en
`moodle/public/local/chatbot/`, como archivos normales: basta con clonar.

## Qué leer primero

1. **`README.md`**: instalación del entorno local, hook anti-secretos y reglas de credenciales.
2. **`CLAUDE.md`**: la regla que nunca se relaja (el asistente no califica ni certifica), trampas conocidas de Moodle
   y el índice del detalle por módulo, que está en `.claude/rules/` (arquitectura de cada módulo) y en
   `.claude/skills/` (despliegue en los dos VPS, revisión de seguridad y revisión visual).
3. **`docs/ESTADO_TRABAJO.md`**: qué se hizo, qué está pendiente y qué depende del cliente.
4. **`docs/Spec_Asistente_IA_para_IDE.md`**: los 111 requisitos con su estado. Se regenera desde
   `tools/matriz/datos_v5.py`; no se edita a mano.
5. **`moodle/public/local/chatbot/CHANGES.md`**: qué trae cada versión del plugin.

## Pruebas

No hay PHPUnit. La suite son los **47 verificadores** del plugin, que al 15-12-2026 pasan todos sin fallos (3.076
claves de idioma en `lang/es` y `lang/en`). Es el mismo comando que corre el CI:

```bash
cd moodle/public/local/chatbot
for f in cli/verificar_*.php; do php $f; done
```

`verificar_puente.php` y `verificar_versionado.php` necesitan un Moodle con base de datos: en local y en el CI se
saltan solos y solo se prueban en el servidor.

## Lo que este repositorio no trae, a propósito

- **Credenciales**: ni las de los servidores, ni la llave del proveedor de IA, ni las de la base de datos. Hay
  plantillas `*.example` (`.env.example`, `deploy/.env.example`, `deploy/config.php.example`,
  `moodle/config.php.example`).
- **Scripts de operación de los servidores** (`tools/operacion/`): llevan credenciales y se quedan con quien despliega.
- Para desarrollar, cada persona usa su propio Moodle local y su propia llave de IA.

## Cómo trabajar

- Una rama por cambio y pull request hacia `main`.
- Toda mejora visible nueva lleva su interruptor en `classes/ux.php`.
- Lógica nueva = función pura + caso en un `cli/verificar_*.php`.
- Todo en español: código de cara al cliente, commits y documentos.
