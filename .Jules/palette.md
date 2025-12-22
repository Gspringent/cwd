## 2024-05-16 - Initial Discovery: Missing Form Labels

**Learning:** The application's login form (`adiLogin.php`) uses `<span>` tags instead of `<label>` tags for input fields. This is a significant accessibility issue, making it difficult for screen reader users to understand the purpose of the inputs. Given the age of the codebase, it's highly likely that this pattern is repeated across other forms in the application.

**Action:** When encountering forms in this application, I will proactively check for and correct missing or improper labels to improve accessibility. This is a high-impact, low-risk improvement that aligns perfectly with my mission.
