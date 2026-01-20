
## 2024-07-25 - Legacy Form Accessibility

**Learning:** The application contains severe HTML duplication and malformed tags, likely from previous incorrect merge conflict resolutions. A common accessibility issue is the use of `<span>` or other non-semantic tags for form labels instead of a proper `<label for='...'>` element.

**Action:** When encountering similar legacy forms, prioritize cleaning up the HTML structure and replacing non-semantic tags with proper labels to improve accessibility. This is a valid and necessary part of the UX/accessibility work in this codebase.
