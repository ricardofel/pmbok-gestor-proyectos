# Guía rápida de validación: spec 013

Requisitos: tener Docker Desktop y el repositorio clonado, y haber hecho `docker compose pull` (después de eso no hace falta internet).

1. **Arranque y datos** (Historia 1, SC-001 y SC-002)
   ```bash
   docker compose up -d
   docker compose exec app php artisan demo:reiniciar --force
   ```
   Entra como `superadmin@example.com`. El portafolio muestra 5 proyectos, uno por fase, en verde, amarillo y rojo.
2. **Reinicio** (Historia 2, SC-003): crea un proyecto a mano y vuelve a ejecutar el comando. Debe tardar menos de 30 s, y el proyecto creado a mano desaparece.
3. **Tests** (Historia 3, SC-005)
   ```bash
   docker compose exec app php artisan test --filter="DatosDemo|ReiniciarDemo|CicloDeVidaCompleto"
   ```
   Los tres pasan. En el PR, el check de tests está en verde.
4. **Documentación** (Historia 4, SC-006): otra persona del equipo sigue solo el README en una máquina limpia y entra con cada rol. `GUIA-DE-USO.md` tiene una sección para cada uno de los 4 roles.
5. **Ensayo** (Historia 5, SC-004 y SC-007): con el wifi apagado, recorre el guion del plan (sección 11.1) con un cronómetro y marca la lista del plan B (11.2). Anota el tiempo en el PR y guarda la grabación de respaldo.
