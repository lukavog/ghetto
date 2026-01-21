---
description: Configure template features in params (pipeline: params-agent)
argument-hint: <arguments>
---

Configure template features based on user arguments.

**User Request**: $ARGUMENTS

---

## Agents Used

- **params-agent** - Feature mappings, config paths, dependencies (required)

## Related Commands

- `/my-config-db` - Configure database after features are set
- `/my-config-files` - Generate views after params configured
- `/my-config-ui` - Apply styling to views

---

## Workflow Loop

Execute these steps in order:

### Step 1: Read Current State
Read `config/params.php` to understand:
- Which features are currently enabled/disabled
- Current configuration values

### Step 2: Parse Arguments
Analyze the user's request (`$ARGUMENTS`) to identify:
- Which features they want to enable/disable
- Which settings they want to change
- Any preferences or requirements mentioned

### Step 3: Clarify if Needed
If the request is unclear or ambiguous:
- Use `AskUserQuestion` tool for interactive survey
- Ask about specific features, preferences, or values
- Do NOT guess - clarify first

### Step 4: Read Feature Configs
For each identified feature, read its config file:
- Check `config/params/{feature}.php` for available options
- Refer to agent's "Configuration File Structure" table for file mapping

### Step 5: Map Preferences to Config
Use the agent's mapping tables to translate:
- User language → exact config paths
- User preferences → valid config values
- Example: "dark mode" → `theme.default = 'dark'`

### Step 6: Validate Dependencies
Check the agent's "Feature Dependencies" section:
- Warn if enabling a feature requires another feature
- Warn if .env credentials are needed (OAuth, API keys)
- Do NOT proceed if dependencies are unmet without user acknowledgment

### Step 7: Write Changes
Update the config files directly:
- `config/params.php` for feature toggles
- `config/params/{feature}.php` for detailed settings
- Preserve existing comments in files
- Only change the specific values needed

### Step 8: Confirm to User
Report what was changed:
- List each config path and its new value
- Note any dependencies or .env requirements
- Suggest next steps if applicable
