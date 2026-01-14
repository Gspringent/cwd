## 2024-09-06 - Accessible Form Labels

**Learning:** I discovered that the login form (`adiLogin.php`) contained severely malformed HTML, including multiple `<label>` tags for a single input and incorrect nesting. This is a critical accessibility issue, as it prevents screen readers from correctly associating labels with their corresponding form fields. It's a reminder that even basic HTML structure can have a significant impact on UX.

**Action:** In the future, I will be extra vigilant about checking for proper form structure. When implementing new UI, I will ensure every input has a single, correctly-associated `<label for="...">`, and I will make it a priority to fix any similar issues I encounter in other parts of the application.
