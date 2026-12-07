# Implementation Plan: CMI básico de proyecto y de portafolio

**Branch**: `feat/005-cmi-basico` | **Date**: 2026-12-07 | **Spec**: [spec.md](spec.md)
**Input**: Feature specification from `specs/005-cmi-basico/spec.md`

## Summary

Dos cuadros de mando de solo lectura: el CMI de proyecto (fase, días en la fase, entregables, días esperando aprobación y semáforo de salud) para el gerente asignado y el Superadmin, y el CMI de portafolio (totales, distribución por fase, por gerente y por salud, y alertas con enlace) para el Superadmin. Un servicio `Indicadores` calcula todo al vuelo desde `proyectos`, con los umbrales por defecto en `config/indicadores.php`.

## Technical Context

**Language/Version**: PHP 8.4, Laravel 13
**Primary Dependencies**: `mongodb/laravel-mongodb` 5.12; ninguna nueva
**Storage**: MongoDB 8.0; solo lectura de `proyectos` y `usuarios`
**Testing**: Pest con PCOV; la hora se fija con `CarbonImmutable::setTestNow()`
**Target Platform**: Docker Compose (PHP-FPM y Nginx)
**Project Type**: aplicación web MVC con Blade
**Performance Goals**: el cuadro del portafolio responde en menos de 1 s con 100 proyectos
**Constraints**: sin internet ni JavaScript; interfaz en español; accesible (el color nunca va solo)
**Scale/Scope**: decenas de proyectos; 2 pantallas

## Constitution Check

- **Test-first**: las pruebas del servicio y de las pantallas se escriben antes que el código. ✅
- **Controladores delgados y lógica en Services**: `CmiController` solo autoriza (por ruta) y pasa a la vista lo que calcula `Indicadores`. ✅
- **Autorización por Policy**: `verCmi` en `ProyectoPolicy` y la Gate `ver-cmi-portafolio`, en las rutas con `->can()`. ✅
- **Cobertura ≥ 80 % en Services y Policies**. ✅ (se mide al cerrar)
- **Arquitectura**: no cambia; implementa `svc-indicadores` y `graficas-cmi` (en su versión sin Chart.js, research R5). `docs/` no se toca. ✅
- **PMBOK 7**: el cuadro mide el dominio de desempeño de Medición con los datos de los demás dominios disponibles hasta ahora. ✅

## Project Structure

### Documentation (this feature)

```text
specs/005-cmi-basico/
├── spec.md
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── contracts/rutas-y-permisos.md
├── checklists/requirements.md
└── tasks.md
```

### Source Code (repository root)

```text
config/indicadores.php                    # umbrales por defecto (R2)
app/Enums/Semaforo.php                    # verde, amarillo, rojo
app/Services/Indicadores.php              # CMI de proyecto y de portafolio
app/Policies/ProyectoPolicy.php           # + verCmi
app/Providers/AppServiceProvider.php      # + Gate ver-cmi-portafolio
app/Http/Controllers/CmiController.php    # proyecto() y portafolio()
routes/web.php                            # 2 rutas GET
resources/views/cmi/                      # proyecto, portafolio y parciales
resources/views/layouts/app.blade.php     # enlace del menú
resources/views/proyectos/show.blade.php  # enlace al CMI
resources/views/partials/estilos.blade.php# barras y semáforo
tests/Feature/Cmi/                        # pruebas del servicio y de las pantallas
```

**Structure Decision**: la del proyecto desde la spec 001 (Laravel MVC con Services).

## Complexity Tracking

Sin desviaciones de la constitución.
