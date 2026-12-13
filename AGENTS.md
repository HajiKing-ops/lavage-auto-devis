# Lavage Auto development rules

- Use strict MVC. Models contain SQL and quotation logic. Controllers read requests, call models and choose views. Views display variables supplied by controllers. Keep configuration, static assets and SQL scripts in their supporting folders.
- Follow the style of [GSB ApplicationFrais](https://github.com/HajiKing-ops/ApplicationFrais). Use ordinary PHP files, explicit `require_once` calls, a root `switch`, simple PDO models and associative arrays.
- Use standard HTML, CSS and JavaScript with a French interface. Keep styles and scripts in separate files. Use no frameworks, Services or Repository layers. Dompdf and its required Composer packages are approved. Ask before adding dependencies or architectural layers.
- Write simple English comments immediately before meaningful instructions or blocks. Explain what the code does and why it matters, especially around database access, input handling, sessions, calculations and PDF generation.
- Keep the existing MariaDB tables, relationships, constraints and triggers. Ask before changing the schema, running migrations or changing existing data outside authorized application operations. Keep catalogue data faithful to the teacher’s PDFs. Treat catalogue prices as HT and use 20% initial VAT, as approved for the exercise.
- Preserve request validation, PDO parameter binding, escaped output, CSRF, session-based quotation access, duplicate submission protection and transactional writes. Keep historical quotation values in cents and basis points.
- Run under standard XAMPP on localhost. Use relative URLs, keep Apache protection for internal files and keep `vendor/` outside Git.
- Use installed ECC skills selectively for review and verification. Report the checks actually run and any limits.
- Work one approved stage at a time. Make separate local commits for approved changes and stop for approval before the next stage. Never run `git push`.
- Write the final English README after implementation and testing. Describe the actual files, setup, behavior and verified results.
