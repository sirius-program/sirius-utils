# Sirius Utils

## Project conventions

- Use four spaces per indentation level in all source and configuration files, including YAML and GitHub Actions workflows. Do not use tabs for indentation.

## Feature maintenance

- Cover each behavior with focused automated tests. Update the English user guides in the sibling `sirius-utils-docs` project and the relevant `resources/boost/skills/sirius-utils-development` references with each change.
- Regenerate public API signatures with `composer skills:generate`. Check them with `composer skills:check`. Review activation scenarios when supported tasks or intent boundaries change.
- Check verified tasks in the docs implementation plan and record environments, results and gaps in its verification log. Run `composer test` in both projects before reporting completion.
