---
description: Analyze wireframe/mockup image (pipeline: layout-agent)
argument-hint: <image-path>
---

Analyze a wireframe or mockup image to produce structured layout documentation.

**Image Path**: $ARGUMENTS

---

## Agents Used

- **layout-agent** - Component patterns, grid patterns, section identification (required)

## Related Commands

- `/my-yii2-view` - Implement view from analysis output
- `/my-config-files` - Generate multiple views from analysis
- `/my-yii2-widget` - Create widgets identified in analysis

---

## Workflow Loop

Execute these steps in order:

### Step 1: Validate Input
Check that `$ARGUMENTS` is a valid image path:
- Supported formats: PNG, JPG, JPEG
- File must exist
- If invalid, ask user for correct path

### Step 2: View the Image
Read/view the image file to understand:
- Overall page structure
- Section breakdown
- Component placement

### Step 3: Identify Structure
Using layout-agent reference, identify:
- Page type (homepage, dashboard, form, etc.)
- Container types (fluid, fixed)
- Grid patterns (12-col, splits like 8-4)
- Section hierarchy

### Step 4: Catalog Components
For each section, identify:
- Component types (cards, buttons, forms, tables)
- Content placeholders (headings, text, images)
- Interactive elements

### Step 5: Note Styling Hints
Observe visual patterns:
- Background treatments (solid, gradient, image)
- Spacing (tight, normal, generous)
- Typography hierarchy
- Color usage

### Step 6: Suggest Responsive Behavior
Based on layout, suggest:
- Tablet adjustments (column stacking, etc.)
- Mobile adjustments (single column, hidden elements)

### Step 7: Flag Ambiguities
Note anything unclear:
- Missing information
- Assumptions made
- Questions for user

### Step 8: Output Structured YAML
Produce layout-agent output format:

```yaml
# Layout Analysis
# ===============

page_name: [Derived from image]
source: [image path]

overview:
  type: homepage/dashboard/form/etc
  purpose: "..."
  viewport: desktop-first/mobile-first

structure:
  - section: name
    container: fluid/fixed
    background: description
    components:
      - type: card/button/form/etc
        content: ...

styling_hints:
  [section]:
    background: "..."
    spacing: tight/normal/generous

responsive:
  tablet: [changes]
  mobile: [changes]

questions:
  - [Ambiguities to clarify]
```

---

## Example Usage

```bash
# Analyze a wireframe
/my-analyze-layout wireframes/homepage.png

# Analyze a mockup
/my-analyze-layout mockups/dashboard-v2.jpg

# Analyze downloaded sketch
/my-analyze-layout ~/Downloads/client-sketch.png
```

---

## Output Usage

The YAML output can be used with:
- `/my-config-files` - Generate view files
- `/my-yii2-view` - Full implementation pipeline
