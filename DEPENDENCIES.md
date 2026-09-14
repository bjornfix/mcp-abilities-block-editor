# Runtime dependencies

- [WordPress Abilities API](https://developer.wordpress.org/apis/abilities-api/) WordPress 6.9 or newer provides the native ability registration layer.
- [PHP 8.0](https://www.php.net/releases/8.0/en.php) or newer provides the required server runtime.
- [WordPress MCP Adapter](https://github.com/WordPress/mcp-adapter/) installed and active exposes registered WordPress abilities to MCP clients.

Page and post persistence also requires PHP CLI, enabled `proc_open`, Node.js 22 or newer, and a local Chrome executable whose sandbox works under the web-server account. The default executable names are PHP's `PHP_BINDIR/php`, `node`, and `google-chrome`. Set `MCP_GUTENBERG_PHP_BINARY`, `MCP_GUTENBERG_NODE_BINARY`, or `MCP_GUTENBERG_CHROME_BINARY` in WordPress configuration when the executable paths differ. Run command-line content writes under an account that can start sandboxed Chrome and specify the authenticated WordPress writer.

Validation loads the installed WordPress and block-plugin JavaScript files into a temporary local browser profile. External asset requests are blocked. All used blocks must register and validate successfully. Missing dependencies, unknown blocks, script failures and unavailable validation prevent saving; no caller option disables this check.
