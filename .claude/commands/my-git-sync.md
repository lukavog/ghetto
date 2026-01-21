---
description: Pull template updates from main into current project branch
---

Sync template updates from main into the current project branch.

Examples:
- `/my-git-sync`

---

## Related Commands

- `/my-git-status` - Check if sync is needed
- `/my-git-merge-to-main` - Share improvements back to template
- `/my-git-new-project` - Create new project branch

---

## Instructions

1. **Check current state**:
   ```bash
   git branch --show-current
   git status
   git log main..HEAD --oneline  # Project commits ahead of main
   git log HEAD..main --oneline  # Main commits not in project
   ```

2. **Validate**:
   - Abort if on `main` (nothing to sync)
   - Abort if uncommitted changes exist
   - Check if main has new commits

3. **Show what will be synced**:
   - List commits from main that will be pulled in
   - Show files that changed in main
   - Warn about potential conflicts

4. **Confirm with user**:
   - Display: "Main has X new commits to sync"
   - Show commit list
   - Ask: "Pull these template updates into your project?"

5. **Execute**:
   ```bash
   git merge main -m "Sync: pull template updates"
   ```

6. **Handle conflicts**:
   - If conflicts occur, list conflicted files
   - Explain: these are places where your project diverged from template
   - Guide through resolution:
     ```bash
     # After manually resolving conflicts
     git add .
     git commit -m "Sync: resolved merge conflicts with template"
     ```

7. **Report result**:
   - Confirm sync completed
   - Show what was updated
   - Note any files that had conflicts

## Safety Checks

- Never sync if on main
- Require clean working directory
- Show preview of changes before merging

## Conflict Resolution Tips

When conflicts occur between template and project:

1. **Template improvements you want**: Keep the incoming (main) changes
2. **Project customizations**: Keep your version
3. **Both matter**: Combine the changes manually

Common conflict areas:
- `config/params.php` - project may have different settings
- `views/layouts/main.php` - project may have custom layout changes
- `web/css/site.css` - project styling overrides

## Output

After successful sync:
```
Synced template updates into project-{name}
Commits merged: 3
Files updated: 8

Your project now includes latest template improvements!

Conflicts resolved: (if any)
- config/params.php
- views/site/index.php
```

If no updates available:
```
Your project is already up to date with main template.
No changes to sync.
```
