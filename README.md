# Schema Diff

Compare two MySQL database schemas and generate a reviewable migration script. Built for multi-tenant setups where tenant databases drift apart.

## Install

```bash
composer install
chmod +x bin/schema-diff
```

## Usage

```bash
./bin/schema-diff \
  --source-dsn="mysql:host=127.0.0.1;dbname=tenant_old" --source-user=root --source-pass=secret \
  --target-dsn="mysql:host=127.0.0.1;dbname=tenant_template" --target-user=root --target-pass=secret \
  --output=migration.sql
```

## What it detects

- Missing / extra tables
- Column add, drop, and type changes
- Index and primary key differences

Always review generated SQL before applying to production tenant databases.

## License

MIT © Richard Iu
