---
description: Create a new project branch from main template
argument-hint: <project-name> [--tag vX.X]
---

Create a new project branch from the main template.

**Project name**: $ARGUMENTS

Examples:
- `/my-git-new-project client-website`
- `/my-git-new-project portfolio --tag v1.0`
- `/my-git-new-project saas-app`

---

## Related Commands

- `/my-git-status` - Check current branch state
- `/my-git-sync` - Pull template updates later
- `/my-git-merge-to-main` - Share improvements back to template
- `/my-config-params` - Configure features for new project

---

## Instructions

1. **Check current state**:
   ```bash
   git branch --show-current
   git status
   ```

2. **Validate arguments**:
   - Extract project name (required)
   - Check for `--tag` flag and version

3. **Confirm with user**:
   - Show current branch and any uncommitted changes
   - Ask: "Create branch `project-{name}` from main?"
   - If `--tag` specified, ask: "Tag current main as `vX.X` first?"

4. **Execute**:
   ```bash
   # Switch to main
   git checkout main

   # Tag if requested
   git tag vX.X  # if --tag specified

   # Create and switch to project branch
   git checkout -b project-{name}
   ```

5. **Report result**:
   - Confirm branch created
   - Show `git log --oneline -3` for context
   - Remind about commit message convention: `Project: ...`

## Safety Checks

- Abort if uncommitted changes exist (ask user to commit or stash first)
- Abort if branch already exists (suggest different name)
- Always return to original branch if operation fails

## Output

After successful creation:
```
Created project branch: project-{name}
Started from: main (commit abc1234)
Tagged: v1.0 (if applicable)

Next steps:
- Make changes for your project
- Commit with: git commit -m "Project: description"
- Merge improvements to template: /my-git-merge-to-main
```
