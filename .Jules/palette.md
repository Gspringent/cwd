## 2024-05-16 - Legacy Codebases and HTML Integrity

**Learning:** I've discovered that this legacy PHP codebase is prone to severe HTML duplication and malformed tags, likely stemming from incorrectly resolved merge conflicts in the past. This creates significant accessibility issues, particularly for screen reader users, as form elements become ambiguous and difficult to navigate. A prime example was found in `adiLogin.php`, where multiple `<label>` tags were associated with a single `<input>`, and `<input>` tags themselves were duplicated with conflicting attributes.

**Action:** When encountering similar UI issues in the future, I will make it a priority to inspect the raw HTML for structural integrity. Correcting these foundational issues is a high-impact, low-effort accessibility improvement that must be addressed before any other UX enhancements are layered on top.
