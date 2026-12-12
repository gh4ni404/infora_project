---
paths:
  - 'app/Http/Requests/**'
---

# Requests

## Domain-Grouped Form Requests
Validate mutation requests using dedicated Form Request classes placed in domain subdirectories (Wilayah, System, KonfigurasiSekolah, Master). Define custom Indonesian error messages directly in messages(): array.

## Import Field Scope

Follow [development-decisions.md](development-decisions.md) when selecting import fields. Keep template columns, examples, parser, and validation aligned with the user's requirements; model attributes do not automatically become import fields.
