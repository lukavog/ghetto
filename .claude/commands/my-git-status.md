---
description: Show branch state and comparison with main template
---

Show current Git workflow status: branch, divergence from main, and available actions.

Examples:
- `/my-git-status`

---

## Related Commands

- `/my-git-new-project` - Create new project branch from main
- `/my-git-sync` - Pull template updates into project
- `/my-git-merge-to-main` - Share improvements back to template

---

## Instructions

1. **Gather information**:
   ```bash
   # Current branch
   git branch --show-current

   # Working directory status
   git status --short

   # All branches
   git branch -a

   # Commits ahead/behind main
   git rev-list --left-right --count main...HEAD

   # Recent commits on current branch
   git log --oneline -5

   # If not on main: diff summary
   git diff main..HEAD --stat
   ```

2. **Format report**:

   ```
   ## Git Workflow Status

   **Current branch**: project-website
   **Working directory**: Clean (or: 3 modified, 1 untracked)

   ### Comparison with Main

   - Commits ahead of main: 12 (your project changes)
   - Commits behind main: 3 (template updates available)

   ### Recent Commits
   abc1234 Project: add contact form
   def5678 Project: update homepage
   ...

   ### Files Changed vs Main
   config/params.php | 15 +++--
   views/site/index.php | 42 ++++++++++
   ...
   Total: 8 files changed, 156 insertions, 23 deletions

   ### All Branches
   * project-website (current)
     project-portfolio
     main
   ```

3. **Suggest actions**:
   - If behind main: "Run `/my-git-sync` to get template updates"
   - If ahead of main: "Run `/my-git-merge-to-main` to share improvements"
   - If uncommitted changes: "Commit changes before Git operations"
   - If on main: "Run `/my-git-new-project` to start a new project"

## Output Sections

### When on a Project Branch

```
## Git Workflow Status

**Branch**: project-website
**Status**: Clean

### vs Main Template
- Your project is 12 commits ahead (project changes)
- Template has 3 new commits (available to sync)

### Suggested Actions
- `/my-git-sync` - Pull 3 template updates
- `/my-git-merge-to-main` - Share improvements back

### Recent Activity
abc1234 Project: add contact form
def5678 Project: fix header layout
ghi9012 Sync: pull template updates
```

### When on Main

```
## Git Workflow Status

**Branch**: main (template)
**Status**: Clean

### Template State
- 5 total commits
- Last update: 2 days ago

### Project Branches
- project-website (12 commits ahead)
- project-portfolio (5 commits ahead)

### Suggested Actions
- `/my-git-new-project` - Start a new project
```

### Visual History (Optional)

If user wants more detail, show:
```bash
git log --oneline --all --graph -15
```
