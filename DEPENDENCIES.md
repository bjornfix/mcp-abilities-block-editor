# Runtime dependencies

- [WordPress Abilities API](https://developer.wordpress.org/apis/abilities-api/) WordPress 6.9 or newer provides the native ability registration layer.
- [PHP 8.0](https://www.php.net/releases/8.0/en.php) or newer provides the required server runtime.
- [WordPress MCP Adapter](https://github.com/WordPress/mcp-adapter/) installed and active exposes registered WordPress abilities to MCP clients.

## Native validation runtime

Page and post persistence requires the bundled local runtime, PHP CLI, Node.js 22 or newer, and Chrome with its sandbox available to an unprivileged server account. WordPress communicates through its native HTTP API; PHP process-launch functions are not required.

Run the bundled process under the account that can read the WordPress installation and start sandboxed Chrome. For example, when WordPress is installed at `/srv/wordpress`:

```sh
node /srv/wordpress/wp-content/plugins/mcp-abilities-block-editor/runtime/server.mjs /srv/wordpress 8766
```

Use the server's process manager to keep it running. Stopping it waits for active validations to finish. The second argument restricts it to that site directory; use the common parent only when intentionally serving several WordPress installations. The process listens on `127.0.0.1` only. Keep the bundled runtime current when updating the plugin.

WordPress uses `http://127.0.0.1:8766/validate` by default. Set `MCP_GUTENBERG_VALIDATION_URL` in WordPress configuration when using another local port. The endpoint must remain the loopback `/validate` operation. Requests use WordPress's existing auth salt to authenticate the writer; no additional password or account is needed.

The runtime uses `php` from its executable search path. Set its `MCP_GUTENBERG_PHP_BINARY` environment variable when another PHP CLI binary is required. Set `MCP_GUTENBERG_CHROME_BINARY` in WordPress configuration when Chrome is not available as `google-chrome`.

Validation loads the installed WordPress and block-plugin JavaScript files into a temporary local browser profile. External asset requests are blocked. Every used block must register and validate successfully. Missing dependencies, unknown blocks, script failures and unavailable validation prevent saving; no caller option disables this check. Run command-line content writes with an authorised WordPress writer.
