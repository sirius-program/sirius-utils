# Integration decisions

- Keep database types and JSON contracts stable. Use a decimal string for an exact amount, a formatted string for display and an integer for validated minor units that fit the native range.
- Before replacing native logic, test empty input, zero, non-ASCII text, timezone boundaries, null keys and exceptions where relevant. Scope edits to the requested feature.
- Keep validation and authorization at application boundaries. A phone fragment is not a validated number. Key ordering is not access control.
- In a Livewire action, assign the terminal scalar to component state. Avoid keeping a wrapper with the original sensitive input in serialized state.
- Read published config and available macros before recommending an API. A PHP or Laravel method may already implement the exact behavior. Retain it when a switch changes semantics without a user request.
- Run focused tests and report remaining uncertainty, especially external dependencies and runtime locale differences.
