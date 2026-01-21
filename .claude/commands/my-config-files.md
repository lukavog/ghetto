---
description: Generate view files from specs (pipeline: layout-agent → yii2-agent)
argument-hint: <spec-file.md>
---

Generate view files based on specification file.

**Spec File**: $ARGUMENTS

---

## Agents Used

- **layout-agent** - Component identification, grid patterns (required)
- **yii2-agent** - Code generation for views, widgets (required)

## Related Commands

- `/my-config-params` - Configure features before generating views
- `/my-config-db` - Set up database if views need models
- `/my-config-ui` - Apply styling after views are created
- `/my-yii2-view` - Alternative for single view with full pipeline
- `/my-yii2-widget` - Create custom widgets referenced in specs

---

## Workflow Loop

Execute these steps in order:

### Step 1: Read Spec File
Read the provided spec file (`$ARGUMENTS`) to understand:
- List of views/pages to create
- Section structure for each page
- Components and widgets needed
- Any wireframe images referenced

### Step 2: Analyze with Layout Agent
Use layout-agent reference to:
- Identify component types (cards, forms, tables, etc.)
- Map sections to grid patterns
- Determine container types (fluid, fixed)
- List existing widgets to reuse

### Step 3: Clarify if Needed
If the spec is unclear or ambiguous:
- Use `AskUserQuestion` tool for interactive survey
- Ask about: section order, component details, widget options
- Clarify missing information
- Do NOT guess - clarify first

### Step 4: Check Existing Files
Scan the codebase for:
- Existing view files that might be overwritten
- Existing widgets that can be reused
- Similar patterns to follow

### Step 5: Plan File Creation
For each page, determine:
- File path (e.g., `views/site/about.php`)
- Sections and their order
- Components per section
- Widgets to use or create

### Step 6: Generate View Files
Use yii2-agent conventions to generate:
- View files with Html helpers (NO raw HTML)
- All text wrapped in `T::t()`
- Proper 4-space indentation for nested tags
- Widget calls where appropriate

### Step 7: Create New Widgets (if needed)
If spec requires new widgets not in template:
- Create widget class in `widgets/`
- Create widget view in `views/widgets/`
- Follow existing widget patterns

### Step 8: Confirm to User
Report what was created:
- List files created/modified
- Note widgets used or created
- Suggest next steps (styling, controller actions)

---

## Example Usage

```bash
# From a page spec file
/my-files-configure specs/pages.md

# From a feature spec
/my-files-configure docs/dashboard-views.md
```

## Example Spec File Format

```markdown
# Views Specification

## Pages

### views/site/index.php (Homepage)
- Hero section: headline, subheadline, CTA button
- Features: 3-column grid of feature cards
- Testimonials: use TestimonialWidget (carousel)
- CTA: call-to-action banner

### views/site/about.php
- Hero: page title, breadcrumbs
- Content: 2-column (8-4), main content + sidebar
- Team: team member cards grid (3 columns)

### views/user/dashboard.php
- Stats row: 4 stat cards (orders, revenue, customers, products)
- Recent orders: table with pagination
- Quick actions: sidebar with action buttons

## Widgets Needed
- StatCard: title, value, icon, trend (up/down)

## Notes
- All pages use main.php layout
- Use existing ContentWidget for blog sections
```

---

## Input Formats Supported

### Simple List
```markdown
- views/site/index.php: Homepage with hero and features
- views/site/about.php: About page with team section
- views/user/dashboard.php: User dashboard with stats
```

### Detailed Specs
```markdown
### views/site/services.php
Sections:
1. Hero: "Our Services" title
2. Services grid: 3 columns, service cards with icon, title, description, price
3. FAQ: accordion with common questions
4. CTA: "Get Started" button
```

### With Wireframe Reference
```markdown
### views/site/index.php
Wireframe: wireframes/homepage.png
Implement the layout shown in the wireframe.
```
