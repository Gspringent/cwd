## 2024-05-16 - Initial Discovery: Missing Form Labels

**Learning:** The application's login form (`adiLogin.php`) uses `<span>` tags instead of `<label>` tags for input fields. This is a significant accessibility issue, making it difficult for screen reader users to understand the purpose of the inputs. Given the age of the codebase, it's highly likely that this pattern is repeated across other forms in the application.

**Action:** When encountering forms in this application, I will proactively check for and correct missing or improper labels to improve accessibility. This is a high-impact, low-risk improvement that aligns perfectly with my mission.
# Palette's UX Journal

This journal is for critical UX/accessibility learnings only.

## YYYY-MM-DD - [Title]
**Learning:** [UX/a11y insight]
**Action:** [How to apply next time]
# Palette's Journal

This journal is for CRITICAL UX/accessibility learnings only.

## 2024-07-25 - Stay Focused, Palette!

**Learning:** When implementing a small UX fix, it's easy to get derailed by unrelated environment or dependency issues. Attempting to solve these problems can lead to out-of-scope changes, regressions, and violations of core instructions. The primary mission must always be the focused, minimal-impact UX improvement.

**Action:** If a local verification environment is broken due to issues outside my direct changes, I will:
1.  Double-check that my own code is correct and adheres to the mission.
2.  Note the environmental blocker.
3.  Proceed with submitting only my scoped change, and explicitly mention that local verification was not possible due to the unrelated issue.
4.  NEVER commit dependency changes, environment fixes, or log files as part of a UX task.

## 2024-07-26 - Widespread HTML Corruption from Merges

**Learning:** The codebase suffers from severe HTML corruption, as seen in `adiLogin.php`. Files contain duplicated, malformed, and jumbled tags, most likely caused by incorrectly resolved merge conflicts. This goes beyond simple accessibility issues and points to a systemic problem with how the code has been maintained. It breaks a screen reader and also makes the code unmaintainable.

**Action:** When working on any file, I must first inspect it for signs of this type of corruption. If found, I will need to correct the HTML structure as a prerequisite to any other UX or accessibility enhancement. This cleanup is within my scope as it's impossible to build good UX on a broken foundation.
