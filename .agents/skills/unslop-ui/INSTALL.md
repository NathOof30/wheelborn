# Install Unslop UI: Make Vibecoded Screens Look Designed (Cross-Agent Guide)

Copy the `unslop-ui/` folder into your coding agent's skills directory.

## 1. Google Antigravity

- **Project-scoped (recommended)**: place `unslop-ui/` at `.agents/skills/unslop-ui/` in your repository root (verified against Antigravity CLI 1.5.21 and built-in `agy-customizations/SKILL.md`).
- **Global (machine-wide)**: place `unslop-ui/` at `~/.gemini/config/skills/unslop-ui/` (documented in built-in `agy-customizations/SKILL.md`; machine-global reload not live-tested in this build).

## 2. Claude Code

- **Project-scoped**: place `unslop-ui/` at `.claude/skills/unslop-ui/` (docs: https://code.claude.com/docs/en/skills).
- **Global**: place `unslop-ui/` at `~/.claude/skills/unslop-ui/` (docs: https://code.claude.com/docs/en/skills).

## 3. OpenAI Codex / Cursor (Not Locally Live-Tested)

- **OpenAI Codex**: place `unslop-ui/` at `.agents/skills/unslop-ui/` (docs: https://developers.openai.com/codex/skills; not locally live-tested by this package).
- **Cursor**: reference `unslop-ui/SKILL.md` from `.cursor/rules/` or `AGENTS.md` (not locally live-tested; confirm discovery path in Cursor docs: https://docs.cursor.com/context/rules).

## 4. Verify Installation (Read-Only)

Run `scripts/verify.sh` using the directory where you installed `unslop-ui`:

```bash
# Antigravity / Codex project install:
bash .agents/skills/unslop-ui/scripts/verify.sh

# Antigravity global install:
bash ~/.gemini/config/skills/unslop-ui/scripts/verify.sh

# Claude Code project install:
bash .claude/skills/unslop-ui/scripts/verify.sh

# Claude Code global install:
bash ~/.claude/skills/unslop-ui/scripts/verify.sh
```
