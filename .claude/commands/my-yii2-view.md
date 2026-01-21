---
description: Implement view from specs (pipeline: layout-agent → ui-agent → yii2-agent)
argument-hint: <spec-or-description>
---

Implement a view from layout/UX specifications.

**Spec file or description**: $ARGUMENTS

---

## Agents Used

- **layout-agent** - Component identification from wireframes/specs (required if image)
- **ui-agent** - Design tokens, styling patterns (required)
- **yii2-agent** - Code generation for views (required)

## Related Commands

- `/my-config-files` - Batch generate multiple views from spec
- `/my-yii2-widget` - Create custom widget for view
- `/my-yii2-section` - Add section to existing view
- `/my-config-ui` - Re-apply styling to existing views
- `/my-analyze-layout` - Analyze wireframe before implementing

---

## Instructions

Pipeline execution:

1. **If image/wireframe provided**: Run layout-agent first
2. **If spec file provided**: Read and parse
3. **If description**: Interpret requirements

Then:
4. Use ui-agent for styling (design tokens)
5. Use yii2-agent to generate the view

## Generate

### View File
- Proper location based on context
- Html::beginTag/endTag pattern
- All text in T::t()
- CSS classes from design tokens
- Responsive structure

### CSS (if custom needed)
- Token-based values only
- Theme-compatible
- Reduced motion support

### JavaScript (if interactive)
- Scroll reveals
- Interactions

## Output
- View file created/modified
- CSS additions (if any)
- JS additions (if any)
- Preview URL
