# Lesson Progress Tracker

Organize public lessons by course with private completion status for each learner.

[Carlos Martínez Romero](https://carlosmr.com) · GPL-2.0-or-later · WordPress 6.0+ · PHP 7.4+

## Uso

Lecciones → Cursos. Crea un grupo, asigna lecciones y ordénalas. Usa `[cmr_lessons topic="fotografia"]` con el slug del grupo. Cada alumno conectado guarda su avance por lección. El contador resume la página actual.

Instala el ZIP individual desde Plugins → Añadir plugin → Subir plugin. Para usar el código fuente, copia la carpeta del plugin en `wp-content/plugins/lesson-progress-tracker/`. No requiere compilación. Prueba primero en una web aislada.

## Usage and limitations

Assign a course term, set the order in Page Attributes and use the topic attribute for each course. Sign in to mark lessons complete or undo. Exclude logged-in pages from full-page caching. Progress is stored in user metadata. Each learner can undo completion. Removing a lesson does not remove its completion record. Separate from Course Catalog. No paywall. Use [cmr_lessons] on a page. Optional topic (taxonomy slug) and limit (1–50, default 12).

## Distribución

La versión 1.0.1 contiene el plugin y catálogos de español. El dominio de traducción es **lesson-progress-tracker**. El ZIP instalable debe tener una única carpeta raíz con ese nombre y excluir los archivos de desarrollo de .distignore. Conserva los archivos de licencia y las traducciones. Consulta [readme.txt](readme.txt) para los requisitos y el historial.

## Verificación

Comprueba activación y desactivación por separado, acceso con perfiles diferentes, traducciones y comportamiento con el tema activo. Repite Plugin Check con cada versión. No utilices datos reales para los ejemplos.
