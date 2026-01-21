---
description: Review code for conventions (pipeline: yii2-agent)
argument-hint: <file-or-pattern>
---

Review code for Yii2 and project conventions.

**File or pattern**: $ARGUMENTS

---

## Agents Used

- **yii2-agent** - Code conventions, patterns reference (required)

## Related Commands

- `/my-yii2-view` - Fix view issues found in review
- `/my-yii2-widget` - Fix widget issues found in review
- `/my-yii2-helper` - Fix helper issues found in review
- `/my-config-ui` - Apply styling fixes from review

---

## Check For

### Yii2 Conventions
- [ ] Proper namespaces
- [ ] Correct class inheritance
- [ ] Standard method signatures
- [ ] Proper use of Yii components

### Project Conventions
- [ ] Html helpers used (no raw HTML)
- [ ] T::t() for all user-facing strings
- [ ] Single `<?php` / `?>` per file, use `echo` (no `<?=`)
- [ ] Project helpers used (ConfigHelper, SeoHelper, etc.)
- [ ] Proper indentation (4 spaces for beginTag/endTag)

### Security
- [ ] No SQL injection vulnerabilities
- [ ] XSS prevention (Html::encode)
- [ ] CSRF tokens in forms
- [ ] Proper access control

### Best Practices
- [ ] No hardcoded values (use config/tokens)
- [ ] Proper error handling
- [ ] Activity logging for important actions
- [ ] Flash messages for user feedback

## Output

```markdown
## Code Review: [file/pattern]

### Summary
- Files reviewed: X
- Issues found: X
- Severity: low/medium/high

### Issues

#### [File:Line] - [Severity]
**Issue**: [description]
**Fix**: [suggestion]

### Recommendations
- [General improvements]

### Compliant
- [What's done well]
```
