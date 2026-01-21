---
description: Add section to existing page (pipeline: yii2-agent)
argument-hint: <page> <section-type>
---

Add a section to an existing page using template widgets/patterns.

**Page and section type**: $ARGUMENTS

---

## Agents Used

- **yii2-agent** - Code generation for sections (required)

## Related Commands

- `/my-yii2-view` - Create complete view instead of adding section
- `/my-yii2-widget` - Create custom widget for section
- `/my-config-ui` - Apply styling after section added

---

## Common Section Types

| Section | Widget/Pattern |
|---------|---------------|
| testimonials | TestimonialWidget |
| pricing | PricingWidget |
| features | Feature cards grid |
| hero | Hero section |
| cta | Call-to-action banner |
| team | Team member grid |
| faq | Accordion/FAQ list |
| stats | Statistics counters |
| gallery | Image gallery |
| newsletter | Newsletter signup |
| contact | Contact form |

## Instructions

1. Identify target view file
2. Check if widget exists for section type
3. If widget exists: Generate widget call with configuration
4. If custom: Use yii2-agent to generate section code

## Output

### For Existing Widgets
```php
<?php
echo TestimonialWidget::widget([
    'layout' => 'carousel',
    'limit' => 5,
    'title' => T::t('What Our Clients Say'),
]);
?>
```

### For Custom Sections
- Generated Html helper code
- CSS if needed
- Integration instructions

## Conventions
- Use existing widgets when available
- Follow page's existing structure
- Maintain consistent spacing
- All text translatable
