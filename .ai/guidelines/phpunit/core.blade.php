# Testing

This project uses **Pest** for all testing. PHPUnit class-based tests have been migrated to Pest.

- Use `php artisan make:test --pest {name}` to create new tests.
- Write tests with `test()` or `it()` functions and `expect()` assertions.
- Do NOT write PHPUnit class-based tests. Do NOT convert Pest to PHPUnit.
- Run tests: `php artisan test --compact`. Filter: `php artisan test --compact --filter=testName`.
- See the `pest-testing` skill for full syntax, datasets, mocking, and architecture testing patterns.
