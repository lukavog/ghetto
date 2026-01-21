---
description: Create new helper class (pipeline: helpers-agent → yii2-agent)
argument-hint: <HelperName> <purpose-description>
---

Create a new helper class.

**Helper name and purpose**: $ARGUMENTS

Examples:
- `/my-yii2-helper Date formatting and timezone conversion`
- `/my-yii2-helper Export CSV and PDF generation`
- `/my-yii2-helper Slug URL-friendly string generation`

---

## Agents Used

- **helpers-agent** - Check for existing functionality, API patterns (required, run first)
- **yii2-agent** - Helper class generation (required)

## Related Commands

- `/my-yii2-review` - Review helper code after creation
- `/my-config-db` - If helper needs database access

---

## Instructions

1. Parse helper name and purpose from arguments
2. **MANDATORY: Invoke helpers-agent first** to check for existing functionality:
   - Search for similar methods in existing helpers
   - Report if the requested functionality already exists (fully or partially)
   - If exists: suggest using/extending existing helper instead of creating new one
   - If partial overlap: identify what new methods are needed vs what already exists
3. Only proceed to create new helper if helpers-agent confirms no duplication
4. Use yii2-agent to generate helper class

## Generate

### Helper Class (`helpers/{Name}Helper.php`)

```php
<?php
namespace app\helpers;

use Yii;

class {Name}Helper
{
    /**
     * Check if feature is enabled
     */
    public static function isEnabled(): bool
    {
        return Yii::$app->params['features']['{feature}'] ?? false;
    }

    /**
     * Get configuration value
     */
    public static function getConfig(string $key, $default = null)
    {
        // Implementation
    }

    // Domain-specific methods...
}
```

## Conventions
- Static methods for stateless operations
- `isEnabled()` if feature-gated
- `getConfig()` for accessing params
- Clear PHPDoc comments
- Return types specified

## Output
- Helper file created
- Usage examples
- Integration notes
