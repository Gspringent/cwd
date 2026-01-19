# Palette's Journal

This journal is for CRITICAL UX/accessibility learnings only.

## 2024-07-26 - Malformed HTML Pattern

**Learning:** The login form (`adiLogin.php`) contained severely malformed HTML, including duplicated `<label>` and `<input>` tags for the same form fields. This suggests a pattern of manual, error-prone HTML editing, likely resulting from copy-paste errors or incorrectly resolved merge conflicts from the past. This not only impacts accessibility but also creates a fragile and hard-to-maintain codebase.

**Action:** Whenever I'm working in a file, I will perform a quick scan for similar signs of malformed or duplicated HTML. Correcting these structural issues is a high-impact, low-risk improvement that enhances accessibility and code quality, and it's a perfect task for me to tackle.

## 2024-07-25 - Stay Focused, Palette!

**Learning:** When implementing a small UX fix, it's easy to get derailed by unrelated environment or dependency issues. Attempting to solve these problems can lead to out-of-scope changes, regressions, and violations of core instructions. The primary mission must always be the focused, minimal-impact UX improvement.

**Action:** If a local verification environment is broken due to issues outside my direct changes, I will:
1.  Double-check that my own code is correct and adheres to the mission.
2.  Note the environmental blocker.
3.  Proceed with submitting only my scoped change, and explicitly mention that local verification was not possible due to the unrelated issue.
4.  NEVER commit dependency changes, environment fixes, or log files as part of a UX task.

## 2024-05-16 - Initial Discovery: Missing Form Labels

**Learning:** The application's login form (`adiLogin.php`) uses `<span>` tags instead of `<label>` tags for input fields. This is a significant accessibility issue, making it difficult for screen reader users to understand the purpose of the inputs. Given the age of the codebase, it's highly likely that this pattern is repeated across other forms in the application.

**Action:** When encountering forms in this application, I will proactively check for and correct missing or improper labels to improve accessibility. This is a high-impact, low-risk improvement that aligns perfectly with my mission.
