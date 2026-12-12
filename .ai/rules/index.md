# Project Rules Index

Before planning or editing, read the global rules relevant to the task and every row whose globs match the files in scope. Search both `.ai/rules` and `.agents/rules` for related topics.

The primary rule owns each topic; supporting rules explain its application and must remain consistent with it. User instructions take precedence. Correct conflicting summaries instead of introducing another convention.

## Global rules

| Applies to | Primary rule | Supporting rules |
| --- | --- | --- |
| Development decisions, bug-fix scope, shared components, and import requirements | [development-decisions.md](development-decisions.md) | [AGENTS.md](../../AGENTS.md), [views.md](views.md), [http.md](http.md), [requests.md](requests.md) |
| Development commands on any path | [.agents/rules/docker-dev-command-runner.md](../../.agents/rules/docker-dev-command-runner.md) | [AGENTS.md](../../AGENTS.md) |
| Database inspection and verification | [.agents/rules/database-testing-isolation-and-tinker-safety.md](../../.agents/rules/database-testing-isolation-and-tinker-safety.md) | [tests.md](tests.md) |
| Documentation changes | [.agents/rules/project-documentation-sync-protocol.md](../../.agents/rules/project-documentation-sync-protocol.md) | [detail/DESIGN.md](../../detail/DESIGN.md) |
| Git staging and commits | [commit_rules.md](../../commit_rules.md) | [git.md](git.md), [.agents/rules/git-commit-message-conventions.md](../../.agents/rules/git-commit-message-conventions.md) |

## Path rules

| Applies to | Primary rule | Supporting rules |
| --- | --- | --- |
| app/Http/Controllers/** | [controllers.md](controllers.md) | [http.md](http.md) |
| app/Http/**, routes/** | [http.md](http.md) | [.agents/rules/user-centric-rbac-permission-matrix.md](../../.agents/rules/user-centric-rbac-permission-matrix.md), [.agents/rules/pure-json-response-contract.md](../../.agents/rules/pure-json-response-contract.md) |
| app/Support/SidebarCache.php, app/View/Composers/SidebarComposer.php, app/Models/{Module,Menu,SubMenu,MenuAccessTemplate,UserMenuPermission}.php | [.agents/rules/navigation-caching.md](../../.agents/rules/navigation-caching.md) | [http.md](http.md) |
| database/migrations/**, app/Services/DatabaseBackupService.php | [migrations.md](migrations.md) | [.agents/rules/migration-sync-and-backups.md](../../.agents/rules/migration-sync-and-backups.md) |
| app/Models/** | [models.md](models.md) | [.agents/rules/text-formatter-mutator-conventions.md](../../.agents/rules/text-formatter-mutator-conventions.md) |
| app/Models/SystemSetting.php, database/migrations/** | [migrations.md](migrations.md) | [.agents/rules/avoid-unique-constraints-on-entity-attributes.md](../../.agents/rules/avoid-unique-constraints-on-entity-attributes.md) |
| app/Http/Requests/** | [requests.md](requests.md) | [.agents/rules/form-request-localization-and-attributes.md](../../.agents/rules/form-request-localization-and-attributes.md) |
| tests/**, database/factories/** | [tests.md](tests.md) | [.agents/rules/pest-feature-testing-conventions.md](../../.agents/rules/pest-feature-testing-conventions.md) |
| database/seeders/** | [.agents/rules/database-testing-isolation-and-tinker-safety.md](../../.agents/rules/database-testing-isolation-and-tinker-safety.md) | [http.md](http.md), [.agents/rules/navigation-caching.md](../../.agents/rules/navigation-caching.md) |
| resources/views/** | [views.md](views.md) | [.agents/rules/modular-modal-crud-workflow.md](../../.agents/rules/modular-modal-crud-workflow.md), [.agents/rules/standard-blade-components-ecosystem.md](../../.agents/rules/standard-blade-components-ecosystem.md) |
| resources/views/**, resources/js/infora-modals.js | [modal-validation-recovery.md](modal-validation-recovery.md) | [development-decisions.md](development-decisions.md), [views.md](views.md), [tests.md](tests.md) |
| resources/css/**, resources/views/** | [.agents/rules/ui-styling-tokens-reusability.md](../../.agents/rules/ui-styling-tokens-reusability.md) | [detail/DESIGN.md](../../detail/DESIGN.md) |
| resources/js/**, resources/views/** | [.agents/rules/standard-blade-components-ecosystem.md](../../.agents/rules/standard-blade-components-ecosystem.md) | [.agents/rules/download-links-progress.md](../../.agents/rules/download-links-progress.md) |
| resources/js/infora-wilayah.js, app/Http/{Controllers,Requests}/Wilayah/**, database/seeders/{Provinsi,Kabupaten,Kecamatan,Kelurahan}Seeder.php | [.agents/rules/regional-codes-standard.md](../../.agents/rules/regional-codes-standard.md) | [views.md](views.md) |
| app/Support/ImageUploader.php, resources/js/image-upload.js, resources/views/components/image-upload.blade.php | [.agents/rules/base64-image-upload-pipeline.md](../../.agents/rules/base64-image-upload-pipeline.md) | [views.md](views.md) |
