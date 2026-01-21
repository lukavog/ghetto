---
description: Audit views against DB schema (pipeline: db-agent)
argument-hint: <ModelName|view-path>
---

Analyze model views (forms, grids, detail pages) against the database schema to find missing fields, recommend input types, and suggest code additions.

**Target**: $ARGUMENTS

---

## Agents Used

- **db-agent** - Schema reference, column types, relations (required)

## Related Commands

- `/my-yii2-view` - Implement view changes from analysis
- `/my-yii2-section` - Add form sections for missing fields
- `/my-config-db` - Update schema if needed

---

## Workflow

Execute these steps in order:

### Step 1: Validate Input & Determine Mode

Check `$ARGUMENTS` to determine analysis mode:

**Mode A - Model Name** (e.g., `ContentEvent`, `User`, `Product`):
- Find table in `db/schema-reference.md` (snake_case version: `content_event`)
- Find model file: `models/{ModelName}.php`
- Find views: `views/admin/{model-name}/*.php`

**Mode B - View File Path** (e.g., `views/admin/events/_form.php`):
- Extract model from view file (look for `$model` type hints, `$form->field($model,`)
- Find corresponding table and other view files

If unable to determine target, ask user for clarification.

### Step 2: Read Schema Reference

Read `db/schema-reference.md` and extract for target table:
- All column names and types
- Foreign key relationships
- Related tables

### Step 3: Read Model File

Read `models/{ModelName}.php` and extract:
- `rules()` - validation rules (identifies required fields, types)
- `attributeLabels()` - human-readable labels
- Relations (`hasOne`, `hasMany`, `belongsTo`)
- Any custom getters/computed attributes

### Step 4: Analyze Views

For each view type that exists, extract displayed fields:

**Form (`_form.php`)**:
```php
// Look for patterns:
$form->field($model, 'field_name')
$form->field($model, 'field_name')->textInput()
$form->field($model, 'field_name')->dropDownList()
$form->field($model, 'field_name')->checkbox()
$form->field($model, 'field_name')->textarea()
// Also check FormSectionCard widgets for grouped fields
```

**Index (`index.php`)**:
```php
// Look for GridView columns:
'columns' => [
    'id',
    'title',
    ['attribute' => 'status', ...],
]
```

**View (`view.php`)**:
```php
// Look for DetailView attributes:
'attributes' => [
    'id',
    'title',
    ['attribute' => 'status', ...],
]
```

### Step 5: Compare Schema vs Views

For each column in the schema:
1. Check if displayed in form → mark as "in form" or "missing from form"
2. Check if displayed in index → mark as "in grid" or "not in grid"
3. Check if displayed in view → mark as "in detail" or "missing from detail"

Categorize missing fields by priority:
- **High**: Required fields (NOT NULL, no default), user-facing data
- **Medium**: Optional fields that enhance UX
- **Low**: System fields (timestamps, internal IDs)

### Step 6: Map Column Types to Inputs

Use this mapping for suggestions:

| DB Type | Suggested Input | Notes |
|---------|-----------------|-------|
| `TINYINT(1)` | `checkbox()` | Boolean field |
| `INT`, `BIGINT` | `textInput(['type' => 'number'])` | Numeric |
| `FLOAT`, `DECIMAL` | `textInput(['type' => 'number', 'step' => '0.01'])` | Decimal |
| `VARCHAR(n)` | `textInput(['maxlength' => n])` | Short text |
| `TEXT` | `textarea(['rows' => 4])` | Long text |
| `DATETIME` | `textInput(['type' => 'datetime-local'])` | Date+time |
| `DATE` | `textInput(['type' => 'date'])` | Date only |
| `TIME` | `textInput(['type' => 'time'])` | Time only |
| `ENUM(...)` | `dropDownList([...])` | Fixed options |
| `JSON` | `textarea(['rows' => 6])` | With JSON hint |
| `*_id` (FK) | `dropDownList($relatedModel::getList())` | Relation |

Special patterns:
- `*_email` → `textInput(['type' => 'email'])`
- `*_url`, `*_link` → `textInput(['type' => 'url'])`
- `*_phone` → `textInput(['type' => 'tel'])`
- `*_password` → `passwordInput()`
- `*_color` → `textInput(['type' => 'color'])`

### Step 7: Check Relations

For each relation in the model:
- Check if related data is displayed in views
- Suggest displaying related counts or summaries

### Step 8: Generate Report

Output the analysis in this format:

```markdown
## Model Analysis: {ModelName}

### Schema Overview
- **Table**: {table_name}
- **Columns**: {count}
- **Relations**: {list}

---

### Form Analysis (_form.php)

**Status**: ✅ Found / ❌ Not found

| Status | Field | DB Type | Current Input | Suggested | Priority |
|--------|-------|---------|---------------|-----------|----------|
| ✅ | title | VARCHAR(255) | textInput | - | - |
| ❌ | organizer_name | VARCHAR(255) | - | textInput | Medium |
| ❌ | location_lat | FLOAT | - | textInput (number) | Low |

**Summary**: {displayed}/{total} fields displayed

---

### Index Analysis (index.php)

**Status**: ✅ Found / ❌ Not found

| Status | Column | Displayed |
|--------|--------|-----------|
| ✅ | id | Yes |
| ✅ | title | Yes |
| ⚠️ | status | No (consider adding) |

**Summary**: {displayed} columns in grid (typical: 5-8)

---

### View Analysis (view.php)

**Status**: ✅ Found / ❌ Not found

| Status | Attribute | Displayed |
|--------|-----------|-----------|
| ✅ | id | Yes |
| ❌ | organizer_email | No |

**Summary**: {displayed}/{total} attributes displayed

---

### Missing Relations

| Relation | Type | Currently Shown | Suggestion |
|----------|------|-----------------|------------|
| tickets | hasMany | No | Show count: "12 tickets" |
| registrations | hasMany | No | Show count in grid |

---

### Code Suggestions

#### Add to _form.php

```php
// Organizer Information Section
echo FormSectionCard::widget([
    'title' => T::t('Organizer'),
    'content' =>
        $form->field($model, 'organizer_name')->textInput(['maxlength' => 255]) .
        $form->field($model, 'organizer_email')->textInput(['type' => 'email']) .
        $form->field($model, 'organizer_phone')->textInput(),
]);
```

#### Add to view.php

```php
// In DetailView attributes array
[
    'attribute' => 'organizer_name',
    'label' => T::t('Organizer'),
],
[
    'attribute' => 'organizer_email',
    'format' => 'email',
],
```

#### Add to index.php (optional)

```php
// In GridView columns
[
    'attribute' => 'registrations_count',
    'label' => T::t('Registrations'),
    'value' => function($model) {
        return $model->getRegistrations()->count();
    },
],
```
```

---

## Excluded Fields

Always exclude from "missing" reports:
- `id` (auto-managed)
- `created_at`, `updated_at` (auto-managed by TimestampBehavior)
- `created_by`, `updated_by` (auto-managed by BlameableBehavior)
- `deleted_at` (soft delete, managed internally)

---

## Example Usage

```bash
# By model name
/my-analyze-model ContentEvent
/my-analyze-model User
/my-analyze-model ShopProduct

# By view file path
/my-analyze-model views/admin/events/_form.php
/my-analyze-model views/admin/users/view.php
/my-analyze-model views/admin/shop/products/index.php
```

---

## Output Usage

The analysis report helps you:
1. Identify fields missing from forms that users might need
2. Add missing attributes to detail views
3. Optimize grid columns for better overview
4. Ensure relations are properly displayed

Use `/my-yii2-view` or `/my-yii2-section` to implement the suggestions.
