---
description: Configure database schema from specs (pipeline: db-agent)
argument-hint: <spec-file.md | analyze [table-pattern]>
---

Configure database schema based on specification file, or analyze existing schema.

**Arguments**: $ARGUMENTS

---

## Agents Used

- **db-agent** - Schema conventions, naming patterns, relationships (required)

## Related Commands

- `/my-config-params` - Configure features before database setup
- `/my-config-files` - Generate views after schema is ready
- `/my-yii2-helper` - Create helper if custom DB logic needed

---

## Mode Detection

Check `$ARGUMENTS` to determine mode:

- **Analyze mode**: If `$ARGUMENTS` is empty, "analyze", or starts with "analyze "
  - Go to **Analyze Workflow** below
- **Configure mode**: If `$ARGUMENTS` is a file path (e.g., `docs/db-spec.md`)
  - Go to **Configure Workflow** below

---

## Analyze Workflow

Use when: `/my-config-db` or `/my-config-db analyze user`

### Step A1: Read Schema
Read `db/schema-reference.md` to understand the full schema.

### Step A2: Filter (if pattern provided)
If a table pattern was given (e.g., "analyze user"):
- Focus on that table and its relationships
- Otherwise analyze the full schema

### Step A3: Output Analysis
Report:
```markdown
## Schema Overview
- Tables: X total
- Categories: [auth, content, commerce, etc.]

## Relationships
[ASCII diagram or list]

## Conventions
- Timestamps: created_at, updated_at
- Soft deletes: [yes/no]
- User tracking: [fields]
```

### Step A4: Suggest Next Steps
- If changes needed: "Run `/my-config-db spec-file.md` to add tables"
- If questions: Ask user for clarification

---

## Configure Workflow

Use when: `/my-config-db docs/db-spec.md`

### Step 1: Read Current Schema
Read `db/schema-reference.md` to understand:
- Existing tables and their purposes
- Current naming conventions
- Available relationships

### Step 2: Read Spec File
Read the provided spec file (`$ARGUMENTS`) and identify:
- Input format (natural language, entities, table definitions, or raw SQL)
- New tables/entities needed
- Relationships between entities
- Any modifications to existing tables

### Step 3: Clarify if Needed
If the spec is unclear or ambiguous:
- Use `AskUserQuestion` tool for interactive survey
- Ask about: table names, column types, relationships, indexes
- Clarify conflicts with existing tables
- Do NOT guess - clarify first

### Step 4: Validate Against Existing Schema
Check for conflicts:
- Table name collisions
- Foreign key targets exist
- Naming convention consistency
- Index duplications

### Step 5: Design Schema Changes
Use the agent's reference material to:
- Apply naming conventions (snake_case, singular tables)
- Add standard columns (timestamps, status, soft delete)
- Define proper indexes
- Map relationships (belongsTo, hasMany, junction tables)

### Step 6: Generate SQL
Create SQL statements following project patterns:
- Use ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
- Include all constraints and indexes
- Add comments for clarity

### Step 7: Update Schema Files
Update the following files:
- `db/schema.sql` - Add new CREATE TABLE statements
- `db/schema-reference.md` - Add table documentation
- Optionally create migration file

### Step 8: Confirm to User
Report what was changed:
- List tables added/modified
- Show relationships created
- Note any migration steps needed
- Suggest next steps (run migration, generate models)

---

## Example Usage

```bash
# From a requirements file
/my-config-db docs/db-requirements.md

# From a quick spec
/my-config-db specs/booking-tables.md
```

## Example Spec File Format

```markdown
# Database Requirements: Booking System

## Entities

### Service
- name: string, required
- description: text
- duration_minutes: integer
- price: decimal
- is_active: boolean

### Booking
- user_id: references user
- service_id: references service
- booking_date: date
- booking_time: time
- status: enum (pending, confirmed, cancelled, completed)
- notes: text

## Relationships
- User has many Bookings
- Service has many Bookings
- Booking belongs to User and Service
```
