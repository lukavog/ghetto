---
description: Create new widget (pipeline: ui-agent → yii2-agent)
argument-hint: <WidgetName> <description of appearance and behavior>
---

Create a new Yii2 widget.

**Arguments**: $ARGUMENTS

---

## Agents Used

- **ui-agent** - Design tokens, styling approach (required)
- **yii2-agent** - Widget class generation (required)

## Related Commands

- `/my-yii2-view` - Create view that uses this widget
- `/my-yii2-section` - Add widget to existing page
- `/my-config-ui` - Apply styling to widget views
- `/my-yii2-review` - Review widget code

---

## Argument Parsing

Parse the arguments as follows:
- **First word**: Widget name (e.g., "FeatureCards", "PricingTable", "HeroSection")
- **Remaining words**: Description of what the widget should look like and do

## Instructions

1. Parse widget name (first argument) and description (remaining arguments)
2. Use ui-agent to determine styling approach from design tokens based on description
3. Use yii2-agent to generate:
   - Widget class in `widgets/` directory
   - Optional view file in `views/widgets/`

## Generate

### Widget Class (`widgets/{WidgetName}.php`)
- Namespace: `app\widgets`
- Extend `yii\base\Widget`
- Public properties for configuration (based on description requirements)
- `init()` for defaults and validation
- `run()` method using Html helpers
- All visible text wrapped in T::t()

### View File (if complex)
- `views/widgets/{widget-name}.php`
- Html helper pattern, no raw HTML
- Access widget via `$this->context`

## Output
- Created files list
- Usage example: `<?php echo WidgetName::widget(['option' => 'value']); ?>`
