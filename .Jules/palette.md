## 2024-05-16 - Initial Discovery: Missing Form Labels

**Learning:** The application's login form (`adiLogin.php`) uses `<span>` tags instead of `<label>` tags for input fields. This is a significant accessibility issue, making it difficult for screen reader users to understand the purpose of the inputs. Given the age of the codebase, it's highly likely that this pattern is repeated across other forms in the application.

**Action:** When encountering forms in this application, I will proactively check for and correct missing or improper labels to improve accessibility. This is a high-impact, low-risk improvement that aligns perfectly with my mission.

## 2024-07-25 - Stay Focused, Palette!

**Learning:** When implementing a small UX fix, it's easy to get derailed by unrelated environment or dependency issues. Attempting to solve these problems can lead to out-of-scope changes, regressions, and violations of core instructions. The primary mission must always be the focused, minimal-impact UX improvement.

**Action:** If a local verification environment is broken due to issues outside my direct changes, I will:
1.  Double-check that my own code is correct and adheres to the mission.
2.  Note the environmental blocker.
3.  Proceed with submitting only my scoped change, and explicitly mention that local verification was not possible due to the unrelated issue.
4.  NEVER commit dependency changes, environment fixes, or log files as part of a UX task.

## 2026-01-24 - Keep Commits Clean

**Learning:** Committing generated artifacts, such as log files (`php_server.log`), is a significant error that pollutes the repository. These files are machine-specific and provide no value to the codebase history. This was identified as a blocking issue during code review.

**Action:** Before any submission, I will double-check my changes to ensure no generated files are included. If I find any, I will remove them and add a corresponding rule to the `.gitignore` file to prevent the mistake from happening again.

## 2026-01-24 - Holistic Form Enhancements

**Learning:** When improving the validation on a form, it is crucial to apply the enhancement to all relevant fields for a consistent user experience. My initial patch only added the `required` attribute to the password field, but not the email field, which was flagged as an incomplete solution.

**Action:** When I work on a form, I will analyze the entire form, not just a single element, to ensure that my UX improvements are applied holistically and consistently across all related fields.
