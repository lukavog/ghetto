---
description: Merge current branch improvements back to main template
argument-hint: [description of what to merge]
---

Merge improvements from current project branch back to the main template.

**Merge description**: $ARGUMENTS

Examples:
- `/my-git-merge-to-main add email helper and config improvements`
- `/my-git-merge-to-main` (will prompt for description)

---

## Related Commands

- `/my-git-status` - Check what's ahead of main
- `/my-git-sync` - Pull template updates into project
- `/my-git-new-project` - Create new project branch

---

## Instructions

1. **Check current state**:
   ```bash
   git branch --show-current
   git status
   git diff main..HEAD --stat
   ```

2. **Validate**:
   - Abort if on `main` (nothing to merge)
   - Abort if uncommitted changes exist
   - Show what will be merged (files changed, commits)

3. **Confirm with user**:
   - Display diff summary: files changed, insertions, deletions
   - Show commits that will be merged
   - Ask: "Merge these changes to main template?"
   - Remind what SHOULD go to main (reusable, not project-specific)

4. **Execute**:
   ```bash
   # Store current branch
   CURRENT_BRANCH=$(git branch --show-current)

   # Switch to main
   git checkout main

   # Merge with no-ff to preserve history
   git merge $CURRENT_BRANCH --no-ff -m "Template: {description}"

   # Return to project branch
   git checkout $CURRENT_BRANCH
   ```

5. **Handle conflicts**:
   - If conflicts occur, list conflicted files
   - Guide user through resolution
   - After resolution: `git add . && git commit`

6. **Report result**:
   - Confirm merge completed
   - Show new commit on main
   - Remind to test template still works

## Safety Checks

- Never merge if on main already
- Require all changes to be committed first
- Use `--no-ff` to preserve merge history
- Always return to original branch after merge

## What Should Go to Main

**DO merge**:
- New helpers, utilities, components
- Bug fixes in template code
- Configuration improvements
- Features useful for all projects

**DON'T merge**:
- Project-specific content (texts, images, branding)
- Project-specific configs
- Experimental/unfinished code

## Output

After successful merge:
```
Merged to main: Template: {description}
Commit: abc1234
Files changed: 5

Returned to branch: project-{name}

Main template now includes your improvements!
Future projects will start with these changes.
```
