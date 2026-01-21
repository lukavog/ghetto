---
description: Apply styling to views using design tokens (pipeline: ui-agent)
argument-hint: <view-file-or-pattern>
---

Apply consistent styling to view files using design tokens.

**Target**: $ARGUMENTS

---

## Agents Used

- **ui-agent** - Design tokens, color palette, typography, spacing (required)

## Related Commands

- `/my-config-files` - Generate views before styling
- `/my-yii2-view` - Create single view with integrated styling
- `/my-yii2-widget` - Style custom widgets

---

## Workflow Loop

Execute these steps in order:

### Step 1: Read Design Tokens
Read `web/css/variables.css` to understand:
- Color palette (primary, secondary, semantic)
- Typography scale (font sizes, weights)
- Spacing scale (margins, padding)
- Border radius, shadows, transitions

### Step 2: Identify Target Files
Parse `$ARGUMENTS` to determine:
- Single file: `views/site/index.php`
- Pattern: `views/site/*.php`
- All views: `views/**/*.php`

### Step 3: Analyze Current Styling
For each target file:
- Check for hardcoded values (colors, sizes)
- Identify missing CSS classes
- Note inconsistent patterns
- List components that need styling

### Step 4: Clarify if Needed
If styling requirements are unclear:
- Use `AskUserQuestion` tool for interactive survey
- Ask about: color scheme, spacing preferences, component styles
- Do NOT guess - clarify first

### Step 5: Map to Design Tokens
Use ui-agent reference to translate:
- Colors → `var(--primary)`, `var(--bg-surface)`
- Spacing → `var(--space-4)`, `var(--space-6)`
- Typography → `var(--font-size-lg)`, `var(--font-weight-semibold)`
- Effects → `var(--shadow-sm)`, `var(--radius-md)`

### Step 6: Apply Styling
Update view files with:
- Proper CSS classes using design tokens
- Consistent Bootstrap utility classes
- Theme-compatible color usage (light/dark)
- Responsive classes where needed

### Step 7: Add Custom CSS (if needed)
If custom styles are required:
- Add to `web/css/site.css` (or create a dedicated file like `web/css/landing-page.css` to keep code organized)
- Use only CSS variables (no hardcoded values)
- Ensure dark theme compatibility
- Add reduced-motion support for animations

### Step 8: Confirm to User
Report what was styled:
- List files modified
- Note CSS additions
- Suggest improvements (animations, interactions)

---

## Example Usage

```bash
# Style a single view
/my-ui-configure views/site/index.php

# Style all site views
/my-ui-configure views/site/*.php

# Style with specific focus
/my-ui-configure views/user/dashboard.php --focus=cards
```

---

## Styling Checklist

### Colors
- [ ] Primary actions use `--primary`
- [ ] Backgrounds use `--bg-*` tokens
- [ ] Text uses `--text-*` tokens
- [ ] No hardcoded hex colors

### Typography
- [ ] Headings use proper scale
- [ ] Body text uses `--font-size-base`
- [ ] Font weights are consistent

### Spacing
- [ ] Sections have consistent padding
- [ ] Components have proper margins
- [ ] Grid gaps are uniform

### Components
- [ ] Cards have shadows and radius
- [ ] Buttons have hover states
- [ ] Forms have consistent styling

### Responsive
- [ ] Mobile-friendly layouts
- [ ] Proper breakpoint usage
- [ ] Touch-friendly targets

### Theme Support
- [ ] Works in light mode
- [ ] Works in dark mode
- [ ] No color conflicts

---

## Future Enhancements

After UI styling, consider:
- Adding form validation and interactions manually
- Adding animations using AnimationHelper (see helpers-agent)
- Using CSS transitions for hover effects

Custom animation/interaction commands may be added as the system matures.
