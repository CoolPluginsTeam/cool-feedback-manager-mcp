# Cool Feedback Manager MCP

Read-only [Model Context Protocol](https://modelcontextprotocol.io/) server for WordPress Feedback Manager data.

Built the **WordPress way**:

1. Register read-only **Abilities** with `wp_register_ability`
2. Expose them through a custom **MCP Adapter** server

**No insert, update, delete, or schema changes are ever exposed.**

## Requirements

- WordPress 6.9+ (Abilities API)
- PHP 7.4+
- `composer install` in this plugin directory (`wordpress/mcp-adapter`)
- Feedback Manager tables (`wp_cpfm_feedbacks`, `wp_cpfm_site_info`)

## Install

1. Copy to `wp-content/plugins/cool-feedback-manager-mcp/`
2. Run `composer install`
3. Activate the plugin
4. Create a WordPress **Application Password** (Users → Profile)
5. Copy a client config from **Cool Feedback MCP → Connections**

## Endpoint

```
POST /wp-json/cfmmcp/mcp
```

Auth: Application Passwords via [`@automattic/mcp-wordpress-remote`](https://www.npmjs.com/package/@automattic/mcp-wordpress-remote).

Server ID (WP-CLI): `cool-feedback-manager-mcp`

MCP tool names look like `cfmmcp-get-recent-feedback` (ability `cfmmcp/get-recent-feedback`).

## Architecture

```
AI client
  → mcp-wordpress-remote + Application Password
  → /wp-json/cfmmcp/mcp (MCP Adapter HttpTransport)
  → WordPress Ability (cfmmcp/*)
  → Tool::execute() → read-only repository
```

```
includes/
  Abilities/     AbilityRegistrar
  MCP/           AdapterServer, ToolRegistry, ToolInterface
  Tools/         Execute implementations (22)
  Database/      Read-only repositories
  Admin/         Dashboard, Connections, Tools, Settings
  Integrations/  Client connection configs
```

## Extending

Add `includes/Tools/**/*Tool.php` implementing `ToolInterface`, or:

```php
add_action( 'cfmmcp_register_tools', function ( $registry ) {
    $registry->register( new MyCustomTool() );
} );
```

## License

GPL-2.0-or-later
