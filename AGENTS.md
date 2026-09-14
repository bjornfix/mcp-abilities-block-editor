# Native content validation

- Every page and post save, including native editor saves and autosave revisions, must pass the installed Gutenberg JavaScript validator. Reject invalid blocks and unavailable validation; caller flags cannot bypass this requirement.
- Run the bundled validator locally with the authenticated writer and the installed WordPress block scripts. Resolve URLs, paths, registrations and permissions through native WordPress Interfaces. Keep the browser sandbox enabled and isolate its profile; require no external service.
- Document PHP CLI, Node.js and Chrome requirements and configuration. Pass worker input through process pipes, authenticate it with the native WordPress auth salt, and prevent preparation from saving content or sending mail.
- Verify bootstrap with `php tools/check-portable-bootstrap.php` and exercise valid and invalid content through the native persistence and content-write Interfaces.
