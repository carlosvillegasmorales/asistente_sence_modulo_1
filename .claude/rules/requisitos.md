---
paths:
  - "tools/matriz/**"
  - "tools/manual/**"
  - "docs/Spec_Asistente_IA_para_IDE.md"
  - "docs/matriz/**"
  - "docs/manual/**"
---

# Requisitos: SPEC, matriz y manual

Se carga sola cuando se toca un archivo de este módulo. Texto movido desde el `CLAUDE.md` raíz (sin cambios); las reglas generales del proyecto siguen allá.

## Fuente de verdad para requisitos

`docs/Spec_Asistente_IA_para_IDE.md` — 111 requisitos, cada uno con RU
(Requerimiento de Usuario), RS (Requerimiento de Sistema), redacción EARS,
caso de prueba y **estado de implementación** (verificado / implementado /
parcial / bloqueado). Se regenera con:

```bash
python tools/matriz/generar_matriz_v5.py   # SPEC + matriz Word/Excel
python tools/manual/generar_manual.py      # manual de facilitadores
```

Los datos fuente están en `tools/matriz/datos_v5.py` (diccionarios `RU` y
`EST`) — se edita ahí, nunca a mano en el `.md` generado. `docs/ESTADO_TRABAJO.md`
es el checkpoint de trabajo en curso: revisar su fecha antes de asumir que
está al día, porque se actualiza a mano en cada sesión y puede quedar atrás
de lo que ya se hizo.

Si vas a implementar algo nuevo, parte por el SPEC: cita el requisito
(`RU-TUT-007`) en el commit y en el verificador que le corresponda.
