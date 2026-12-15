# OIDC — OpenID Connect Single Sign-On for Omeka S

OpenID Connect (OIDC) Single Sign-On module for Omeka S. Designed primarily for **CILogon** (US) and **AAF CILogon** (Australia), but works against any standards-compliant OIDC identity provider.

Users sign in with their institutional credentials. The module creates an Omeka account on first login. Roles can come from the identity provider's groups or be managed in Omeka.

---

## Features

- OIDC Authorization Code flow + PKCE
- Just-in-time user provisioning from claims
- Group-based role mapping (e.g. `omeka-instance-a-editor` → `editor`)
- Per-instance access guard
- RP-initiated logout
- Blocks password reset and password change for OIDC-managed accounts

---

## Requirements

| Requirement | Version |
|---|---|
| PHP | ≥ 8.1 |
| Omeka S | ^4.0.0 |
| HTTPS in production | required by all real IdPs |

---

## Installation

### Release ZIP (recommended)

1. Download the `Oidc-<version>.zip` asset from the [latest release](https://github.com/Systemik-Solutions/OmekaS-OIDC/releases/latest).
   It includes the Composer dependencies. GitHub's **Source code (zip)** and **Download ZIP** archives omit them.
2. Extract the archive into Omeka's `modules/` directory. Check that `modules/Oidc/vendor/autoload.php` exists.
3. In Omeka admin → Modules, find **OIDC**, click **Install**, then **Configure**.

### Ghent University Omeka S CLI

Run these commands from the Omeka root. Replace the example URL with the
asset URL for the release you want.

```bash
php omeka-s-cli.phar module:download https://github.com/Systemik-Solutions/OmekaS-OIDC/releases/download/v1.1.1/Oidc-1.1.1.zip
php omeka-s-cli.phar module:install Oidc
```

The `gh:Systemik-Solutions/OmekaS-OIDC` shortcut clones the source. The CLI
uses `composer.lock` to install dependencies and needs Composer on its PATH.
Before running `module:install`, check for `modules/Oidc/vendor/autoload.php`.
If it is missing, run `composer install --no-dev` inside `modules/Oidc`.

### From source (Git and Composer)

```bash
cd omeka-s/modules
git clone https://github.com/Systemik-Solutions/OmekaS-OIDC.git Oidc
cd Oidc
composer install --no-dev
```

Then install and configure **OIDC** in Omeka admin → Modules.

### Restoring missing dependencies

If an update removes `vendor/autoload.php`, restore the complete release ZIP
or run `composer install --no-dev` inside `modules/Oidc`. You can keep the
existing module settings. While dependencies are missing, OIDC sign-in is
unavailable. Local accounts can still sign in at `/login`, and OIDC-managed
accounts retain their password protections.

---

## Configuration overview

After install, go to **Admin → Modules → OIDC → Configure**. The settings split into three groups:

### 1. Identity provider connection

| Field | Description |
|---|---|
| **Public base URL** | Canonical browser-facing URL of this Omeka installation, including any subdirectory and excluding a trailing slash, for example `https://omeka.example.org/omeka`. This trusted value is used for callback and redirect URLs instead of the incoming `Host` header. |
| **IdP discovery URL** | The OIDC discovery document URL — usually `<issuer>/.well-known/openid-configuration`. The module fetches all endpoints from here. |
| **Client ID** | Issued by the IdP when you register your client. |
| **Client Secret** | Issued by the IdP. Treat as sensitive. Leave blank in the config form to keep the existing stored value. |
| **Scopes** | Space-separated. Must include `openid`. For CILogon, add `org.cilogon.userinfo` to receive group membership. Example: `openid email profile org.cilogon.userinfo` |

### 2. Access control & roles

| Field | Description |
|---|---|
| **Role source** | **Identity provider claims** (default) checks group membership on each login. **Omeka** lets administrators manage roles under **Admin → Users**. |
| **Role claim** | Required for **Identity provider claims**. Enter the name of the group claim, such as `isMemberOf` for CILogon or `groups` for Dex. **Omeka** ignores this field. |
| **Role matching mode** | Choose **Substring** (default) or **Exact** for the keys in the roles map. |
| **Roles map** | Used only for **Identity provider claims**. Enter one `<claim value> = <omeka-role>` mapping per line. The module checks that keys are non-empty strings and that roles are among the six IDs below. It cannot check whether a key exists at your provider. |
| **Default role** | **Omeka** requires a starting role for new accounts. With **Identity provider claims**, this role applies if no group matches. Leave it blank to deny unmatched logins. |
| **Access-guard claim** / **Access-guard value** | **Optional gate** — restricts who can sign in. Both fields must be set together for the gate to activate; leave both blank to disable it. A partially configured pair is rejected. Set them only if you want to limit access to a specific institution, project group, or affiliation. |
| **Access guard matching mode** | Choose **Substring** (default) or **Exact** independently of role matching. This guard also applies when Omeka manages roles. |

**Allowed Omeka role IDs:** `global_admin`, `site_admin`, `editor`, `reviewer`, `author`, `researcher`. Note that `site_admin` is displayed as **"Supervisor"** in the Omeka UI but the internal ID is `site_admin`.

#### Choosing how claims match

Both modes are case-sensitive and compare each string in a multi-valued claim separately.
Existing installations keep **Substring** matching until you change a setting.

- **Substring** matches text anywhere in a value. For example, `omeka-instance-a-editor` matches `CO:COU:omeka-instance-a-editor:members:active`.
- **Exact** requires the entire value. A key of `admin` matches only `admin`, so `admins-readonly` and `project-admin-pending` do not grant that role. Use this mode for complete group names or email addresses. Characters such as `@`, `^` and `$` are literal in both modes.

The roles map uses the last `=` on each line as the separator. This lets you
map a full directory group name, for example `CN=Editors,OU=Library = editor`.

You can use **Substring** for a CILogon group path and **Exact** for an access guard
that requires a specific affiliation. Check the values your provider sends before
changing modes. An unmatched guard denies login. An unmatched role mapping uses
the default role or denies login if the default is blank.

For programmatic configuration, set `role_match_mode` and `access_guard_match_mode`
to `substring` or `exact`. The stored keys are `oidc_role_match_mode` and
`oidc_access_guard_match_mode`.

### 3. UI / behaviour

| Field | Description |
|---|---|
| **Login button label** | Omeka translates the default `Log in with CILogon` for the current language when a translation is available. Custom labels appear as entered. Leave a login link block’s **Button label** blank to use this setting. |
| **Hide local login form** | Hides the username/password fields on the standard login page. The local form is still reachable as a super-admin fallback (the URL works, the fields are CSS-hidden). |
| **Post-login redirect** | Where to send users after successful login. Use `home`, a site-relative path like `/items`, or an HTTP(S) URL on the same origin. |
| **Claims to display** | Lines like `<claim-name> = <label>`. Stored on every login as user-settings. Empty label = stored but not shown in the user admin UI. |

Existing installations must set **Public base URL** after upgrading. OIDC sign-in remains disabled until this trusted URL is configured.

---
 
### Production with CILogon

**Step 1 — Register your OIDC client at CILogon** (https://cilogon.org/oauth2/register):

| Field | Value |
|---|---|
| Client Name | descriptive, e.g. `My Omeka Site` |
| Contact Email | admin email |
| Home URL | `https://your-domain/path-to-omeka/` |
| Callback URL | `https://your-domain/path-to-omeka/oidc/callback` |
| Client Type | Confidential |
| Scopes | `openid`, `email`, `profile`, `org.cilogon.userinfo` |
| Refresh tokens | not required |

CILogon **manually approves** registrations. Approval takes 1–7 business days. Non-commercial research use; they coordinate Australian use through AAF and prefer registrations from a university-affiliated applicant.

**Step 2 — Set up groups in COmanage** (https://registry.cilogon.org):

You need a CO (Collaborative Organization). If your institution doesn't have one, email `help@cilogon.org`. Inside the CO, create COUs whose names match your roles map, then enroll users into the right COUs.

Example COUs:
```
omeka-instance-a-supervisor
omeka-instance-a-editor
omeka-instance-a-reviewer
omeka-instance-a-author
omeka-instance-a-researcher
```

**Step 3 — Configure the module:**

| Field | Value |
|---|---|
| Public base URL | `https://your-domain/path-to-omeka` |
| IdP discovery URL | `https://cilogon.org/.well-known/openid-configuration` |
| Client ID | *(from CILogon approval email)* |
| Client Secret | *(from CILogon approval email)* |
| Scopes | `openid email profile org.cilogon.userinfo` |
| Role claim | `isMemberOf` |
| Role matching mode | Substring for COU names within full group paths |
| Roles map | one line per COU → role mapping |
| Default role | blank (recommended) — denies users with no mapped COU |
| Access-guard claim | `isMemberOf` |
| Access guard matching mode | Substring for the instance prefix below |
| Access-guard value | `omeka-instance-a` (or whatever prefix you chose) |
| Hide local login | checked |

When Omeka runs behind a TLS-terminating reverse proxy, set **Public base URL** to the external HTTPS URL seen by users and registered with the IdP, even if the proxy connects to Omeka over HTTP. The OIDC module does not derive its public scheme or host from `Host` or `X-Forwarded-*` request headers.




## Login flow

```
1. User clicks "Sign in with CILogon" on the login page
   ↓
2. Module redirects to the IdP's authorize endpoint
   (state, nonce, PKCE saved in session)
   ↓
3. User authenticates with their institution / Google / ORCID / etc.
   ↓
4. IdP redirects back to /oidc/callback with an authorization code
   ↓
5. Module exchanges the code for tokens (server-to-server)
   ↓
6. Module fetches userinfo and merges with id_token claims
   ↓
7. Access guard check (if configured)
   ↓
8. Check group mappings or the starting role for new Omeka accounts
   ↓
9. Session ID is regenerated; login stops if rotation fails
   ↓
10. User looked up by sub+iss → found: sync; not found: provision
   ↓
11. Identity written to Omeka's auth storage → user is logged in
   ↓
12. Redirect to post-login URL
```

---

## How accounts are managed

- **Identity:** stable composite key `sub` + `iss` from the IdP. Email changes don't break the link.
- **Required email:** the IdP must return a non-empty string `email` claim. Login is denied with an actionable error when the claim is missing; the module never fabricates placeholder addresses.
- **Provisioning:** new user created on first login with a random 32-byte password (never disclosed — the account is OIDC-only).
- **Existing email addresses:** local accounts are never linked to OIDC identities automatically. If the IdP-provided email belongs to another Omeka user, login is denied until an administrator reconciles the accounts.
- **Profile updates** — The module syncs name and email on every successful login. **Role source** determines whether it also updates the role.
- **Local password protection:**
  - Forgot-password flow blocked for OIDC users on the standard login page.
  - Change-password fieldset hidden and blocked on the user edit page.
- **Logout:** clears the local session, then redirects to the IdP's `end_session_endpoint` (if advertised) so the user is signed out everywhere.

---

## Managing roles in Omeka

By default, **Identity provider claims** (`oidc_role_source = claims`) recalculates
roles at each login. If a user loses their last mapped group, the module assigns
the default role or denies login if no default is set. A denied login leaves the
stored role unchanged.

If your provider sends no group information, the default role can overwrite
manual changes at every login. To keep those changes, use **Omeka** (`oidc_role_source = local`).

1. **Review existing accounts before switching.** A user previously denied access
   because they lost a group may regain access with their old role. Review privileged
   roles and deactivate accounts that should remain blocked.
2. Under **Admin → Modules → OIDC → Configure**, set **Role source** to **Omeka**.
   Choose a **Default role** for new accounts, such as `researcher`. You can leave
   **Role claim** and **Roles map** blank.
3. Manage roles under **Admin → Users**. If you promote a researcher to editor,
   they keep the editor role at their next login.

In **Omeka** mode, group changes no longer update or revoke roles. The provider
must still authenticate the user, the account must be active, and any configured
access guard still applies. To return to **Identity provider claims**, supply the
role claim and review the mappings and default role before saving.

## Diagnosing refused logins

Search the Omeka application log for `OIDC login denied`. The module logs a
`WARN` entry with the reason (`access_guard_failed`, `no_role`, or
`inactive_account`), the subject (`sub`) and the issuer (`iss`). For a guard
or role check, `claim` names the configured claim and `claim_present` tells
you whether the provider sent it. If it is missing, check the claim name
and requested scopes. If it is present, check the match mode and configured
guard value or role mappings.

Omeka must have logging enabled (`logger.log`) at a priority that includes
`WARN`. Check `logger.path` for the destination. Restrict access to the log
because subject and issuer together identify an account.

## Routes

| URL | Purpose |
|---|---|
| `/oidc/login` | Start the OIDC flow (this is what the "Sign in" button hits) |
| `/oidc/callback` | IdP redirects back here after authentication — must match the registered Callback URL exactly |
| `/oidc/logout` | RP-initiated logout (called automatically when an OIDC-managed user uses Omeka's standard `/logout`) |

---

## License

GPL-3.0-or-later. See module.ini.
