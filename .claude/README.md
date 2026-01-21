# Claude Agents & Commands Reference

## Architecture: Command = Loop, Agent = Reference

```
┌─────────────────────────────────────────────────────────────────┐
│                    COMMAND / AGENT PATTERN                       │
├─────────────────────────────────────────────────────────────────┤
│                                                                  │
│   COMMAND (Loop)              AGENT (Reference)                  │
│   ─────────────               ─────────────────                  │
│   • Workflow steps            • Tables & mappings                │
│   • When to clarify           • Naming conventions               │
│   • Input/output format       • Patterns & templates             │
│   • Orchestration             • Validation rules                 │
│                                                                  │
│   The COMMAND controls        The AGENT provides                 │
│   WHAT to do                  HOW to do it                       │
│                                                                  │
└─────────────────────────────────────────────────────────────────┘
```

---

## Client Project Workflow

Run these commands in order for a new client project:

```
┌─────────────────────────────────────────────────────────────────┐
│                    PROJECT SETUP PIPELINE                        │
├─────────────────────────────────────────────────────────────────┤
│                                                                  │
│  1. /my-config-params <requirements>                             │
│     └── Configure features, theme, header, footer                │
│     └── Input: natural language or preferences                   │
│     └── Output: params.php updated                               │
│                                                                  │
│  2. /my-config-db <spec-file.md | analyze>                       │
│     └── Add client-specific tables to schema                     │
│     └── Input: MD file (SQL, entities, natural lang) or analyze  │
│     └── Output: schema.sql updated                               │
│                                                                  │
│  3. /my-config-files <spec-file.md>                              │
│     └── Generate view files from specs                           │
│     └── Input: MD file (page list with sections)                 │
│     └── Output: View files in views/                             │
│                                                                  │
│  4. /my-config-ui <view-pattern>             (Optional)          │
│     └── Apply consistent styling using tokens                    │
│     └── Input: view file or pattern                              │
│     └── Output: Styled views                                     │
│                                                                  │
└─────────────────────────────────────────────────────────────────┘

Steps 2 & 3 are independent - run in any order.
Step 4 is optional enhancement.
```

---

## Command → Agent Relationship

### Project Setup Commands (Primary Workflow)

| Command | Agent | Input | Output |
|---------|-------|-------|--------|
| `/my-config-params` | params-agent | Natural language | `config/params.php` updated |
| `/my-config-db` | db-agent | MD spec or "analyze" | `db/schema.sql` updated |
| `/my-config-files` | layout-agent → yii2-agent | MD spec file | View files created |
| `/my-config-ui` | ui-agent | View pattern | Styled views |

### Feature Development Commands

| Command | Agent Pipeline | Input | Output |
|---------|----------------|-------|--------|
| `/my-yii2-view` | layout → ui → yii2 | Spec or image | Complete view |
| `/my-yii2-widget` | ui → yii2 | Name + description | Widget class |
| `/my-yii2-helper` | helpers → yii2 | Name + purpose | Helper class |
| `/my-yii2-section` | yii2 | Page + section type | Section code |
| `/my-yii2-review` | yii2 | File pattern | Code review |

### Analysis Commands

| Command | Agent | Purpose |
|---------|-------|---------|
| `/my-analyze-layout` | layout-agent | Analyze wireframe/mockup images |

---

## Agents (6 total)

| Agent | Role | Key Reference |
|-------|------|---------------|
| `params-agent` | Config mappings | Feature toggles → config paths |
| `db-agent` | Schema conventions | Naming, indexes, relationships |
| `layout-agent` | Component types | Grid patterns, spacing scale |
| `ui-agent` | Design tokens | Colors, typography, effects |
| `yii2-agent` | Code templates | Controllers, models, views |
| `helpers-agent` | Helper API | 36 helper classes reference |

---

## Pipeline Visualization

```
Project Setup:
  my-config-params ────→ params-agent ──→ params.php
  my-config-db ────────→ db-agent ─────→ schema.sql (or analysis)
  my-config-files ─────→ layout-agent → yii2-agent ──→ views/
  my-config-ui ────────→ ui-agent ────→ styled views

Feature Development:
  my-yii2-view ────────→ layout → ui → yii2 ──→ view
  my-yii2-widget ──────→ ui → yii2 ──→ widget
  my-yii2-helper ──────→ helpers → yii2 ──→ helper

Analysis:
  my-analyze-layout ───→ layout-agent ──→ YAML spec
```

---

## File Structure

```
.claude/
├── README.md              # This file
├── agents/
│   ├── params-agent.md    # Config mappings (reference only)
│   ├── db-agent.md        # Schema conventions (reference only)
│   ├── layout-agent.md    # Component patterns (reference only)
│   ├── ui-agent.md        # Design tokens (reference only)
│   ├── yii2-agent.md      # Code templates
│   └── helpers-agent.md   # Helper API reference
│
└── commands/
    ├── my-config-params.md    # Step 1: Configure params
    ├── my-config-db.md        # Step 2: Configure DB (+ analyze)
    ├── my-config-files.md     # Step 3: Generate views
    ├── my-config-ui.md        # Step 4: Apply styling
    ├── my-analyze-layout.md   # Analyze wireframes
    ├── my-yii2-view.md        # Full view pipeline
    ├── my-yii2-widget.md      # Create widget
    ├── my-yii2-helper.md      # Create helper
    ├── my-yii2-section.md     # Add section
    └── my-yii2-review.md      # Code review
```

---

## Example Workflow

```bash
# 1. Configure features
/my-config-params enable shop, dark theme, 3-column footer

# 2. Analyze existing schema (optional)
/my-config-db analyze

# 3. Add database tables
/my-config-db docs/db-requirements.md

# 4. Generate views
/my-config-files docs/pages-spec.md

# 5. Polish styling (optional)
/my-config-ui views/site/*.php
```

---

## Command Design Rules

1. **Command = Loop**: Defines step-by-step workflow
2. **Agent = Reference**: Provides tables, patterns, conventions
3. **Clarify first**: Use `AskUserQuestion` when input is ambiguous
4. **Output handoff**: Agents output YAML for downstream agents
5. **Independent steps**: Project setup commands work standalone

---

## Decision Tree: Which Command to Use

```
What do you need to do?
│
├── Configure/Setup
│   ├── Enable/disable features → /my-config-params
│   ├── Add database tables → /my-config-db
│   ├── Generate multiple views from spec → /my-config-files
│   └── Apply styling to views → /my-config-ui
│
├── Create Single Item
│   ├── Single view from wireframe/spec → /my-yii2-view
│   ├── New widget → /my-yii2-widget
│   ├── New helper class → /my-yii2-helper
│   └── Add section to existing page → /my-yii2-section
│
├── Analyze
│   ├── Wireframe/mockup → /my-analyze-layout
│   ├── Existing schema → /my-config-db analyze
│   └── Code quality → /my-yii2-review
│
└── Git Operations
    ├── Check status → /my-git-status
    ├── New project branch → /my-git-new-project
    ├── Pull template updates → /my-git-sync
    └── Merge to main → /my-git-merge-to-main
```

---

## Shell Scripts Reference

The repository includes shell scripts for common operations:

| Script | Purpose | Usage |
|--------|---------|-------|
| `my-db.sh` | Database setup/reset | Run migrations, seed data |
| `my-clean.sh` | Clean temporary files | Remove runtime, assets cache |
| `my-project.sh` | Copy project to new location | Duplicate for new client |
| `my-ftp.sh` | Deploy via FTP | Upload to production server |

**Note**: These scripts are standalone utilities. Run them directly from the terminal:

```bash
./my-db.sh
./my-clean.sh
./my-project.sh /path/to/new/project
./my-ftp.sh
```

---

## Planned Agents (Not Yet Implemented)

The following agents are referenced in documentation but not yet created:

| Agent | Purpose | Status |
|-------|---------|--------|
| `motion-agent` | Animation patterns, scroll effects, micro-interactions | Planned |
| `ux-agent` | Form validation, accessibility, interaction patterns | Planned |

When these are implemented, corresponding commands (`/my-config-motion`, `/my-config-ux`) will be added.
