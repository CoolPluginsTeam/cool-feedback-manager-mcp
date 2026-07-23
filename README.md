# Cool Feedback Manager MCP

Read-only [Model Context Protocol](https://modelcontextprotocol.io/) server for WordPress Feedback Manager data.

Built the **WordPress way**:

1. Register read-only **Abilities** with `wp_register_ability`
2. Expose them through a custom **MCP Adapter** server
3. Optional **OAuth 2.1** authorization server for Claude web and other remote MCP clients

**No insert, update, delete, or schema changes are ever exposed.**

## Requirements

- WordPress 6.9+ (Abilities API)
- PHP 7.4+
- `composer install` in this plugin directory (`wordpress/mcp-adapter`)
- Feedback Manager tables (`wp_cpfm_feedbacks`, `wp_cpfm_site_info`)
- Public **HTTPS** URL for Claude web (remote connectors connect from Anthropic's cloud)

## Install

1. Copy to `wp-content/plugins/cool-feedback-manager-mcp/`
2. Run `composer install`
3. Activate the plugin
4. Choose a connection method below

## Endpoint

```
POST /wp-json/cfmmcp/mcp
```

Server ID (WP-CLI): `cool-feedback-manager-mcp`

MCP tool names look like `cfmmcp-get-recent-feedback` (ability `cfmmcp/get-recent-feedback`).

## Claude web (remote MCP + OAuth)

1. Go to **Cool Feedback MCP → Connections**
2. Copy the **Remote MCP URL**, **OAuth Client ID**, and **OAuth Client Secret**
3. In Claude: **Settings → Connectors → Add custom connector**
4. Paste the Remote MCP URL
5. Open **Advanced settings** and paste the OAuth Client ID and Client Secret
6. Click **Connect** and approve on the WordPress consent screen

OAuth discovery endpoints:

- `/.well-known/oauth-authorization-server`
- `/.well-known/oauth-protected-resource/...` (see Connections page for the exact URL)

Dynamic client registration is also available at `/wp-json/cfmmcp/oauth/register` for clients that support RFC 7591.

## Desktop clients (Application Passwords)

1. Create a WordPress **Application Password** (Users → Profile)
2. Copy a client config from **Cool Feedback MCP → Connections**
3. Use `@automattic/mcp-wordpress-remote` with HTTP Basic auth

## Architecture

```
Claude web
  → OAuth 2.1 (PKCE + client credentials)
  → /wp-json/cfmmcp/mcp (MCP Adapter HttpTransport)
  → WordPress Ability (cfmmcp/*)
  → Tool::execute() → read-only repository

Desktop client
  → mcp-wordpress-remote + Application Password
  → /wp-json/cfmmcp/mcp
  → (same ability layer)
```

```
includes/
  Abilities/     AbilityRegistrar
  MCP/           AdapterServer, ToolRegistry, ToolInterface
  OAuth/         OAuth server (metadata, token, authorize, bearer auth)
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
