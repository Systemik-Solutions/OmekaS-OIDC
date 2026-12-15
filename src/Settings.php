<?php
namespace Oidc;

final class Settings
{
    const IDP_DISCOVERY_URL   = 'oidc_idp_discovery_url';
    const BASE_URL            = 'oidc_base_url';
    const CLIENT_ID           = 'oidc_client_id';
    const CLIENT_SECRET       = 'oidc_client_secret';
    const SCOPES              = 'oidc_scopes';
    const ROLE_CLAIM          = 'oidc_role_claim';
    const ROLE_MATCH_MODE     = 'oidc_role_match_mode';
    const ROLES_MAP           = 'oidc_roles_map';
    const ROLE_DEFAULT        = 'oidc_role_default';
    const ACCESS_GUARD_CLAIM  = 'oidc_access_guard_claim';
    const ACCESS_GUARD_VALUE  = 'oidc_access_guard_value';
    const ACCESS_GUARD_MATCH_MODE = 'oidc_access_guard_match_mode';
    const HIDE_LOCAL_LOGIN    = 'oidc_hide_local_login';
    const REDIRECT            = 'oidc_redirect';
    const CLAIMS_DISPLAY      = 'oidc_claims_display';
    const LOGIN_LABEL         = 'oidc_login_label';
    const ROLE_SOURCE         = 'oidc_role_source';

    /** Roles are derived from the IdP claims on every login. */
    const ROLE_SOURCE_CLAIMS = 'claims';

    /** Omeka manages roles. New accounts receive the configured default role. */
    const ROLE_SOURCE_LOCAL = 'local';

    const ROLE_SOURCES = [
        self::ROLE_SOURCE_CLAIMS,
        self::ROLE_SOURCE_LOCAL,
    ];

    const MATCH_SUBSTRING = 'substring';
    const MATCH_EXACT = 'exact';
    const MATCH_MODES = [self::MATCH_SUBSTRING, self::MATCH_EXACT];

    const KEYS = [
        self::IDP_DISCOVERY_URL,
        self::BASE_URL,
        self::CLIENT_ID,
        self::CLIENT_SECRET,
        self::SCOPES,
        self::ROLE_CLAIM,
        self::ROLE_MATCH_MODE,
        self::ROLES_MAP,
        self::ROLE_DEFAULT,
        self::ACCESS_GUARD_CLAIM,
        self::ACCESS_GUARD_VALUE,
        self::ACCESS_GUARD_MATCH_MODE,
        self::HIDE_LOCAL_LOGIN,
        self::REDIRECT,
        self::CLAIMS_DISPLAY,
        self::LOGIN_LABEL,
        self::ROLE_SOURCE,
    ];

    const DEFAULTS = [
        self::IDP_DISCOVERY_URL  => 'https://cilogon.org/.well-known/openid-configuration', 
        self::BASE_URL           => null,
        self::SCOPES             => ['openid', 'email', 'profile', 'org.cilogon.userinfo'],
        self::ROLE_CLAIM         => 'isMemberOf',
        self::ROLE_MATCH_MODE    => self::MATCH_SUBSTRING,
        self::ROLE_DEFAULT       => null, 
        self::ROLES_MAP          => [],
        self::ACCESS_GUARD_CLAIM => null,
        self::ACCESS_GUARD_VALUE => null,
        self::ACCESS_GUARD_MATCH_MODE => self::MATCH_SUBSTRING,
        self::HIDE_LOCAL_LOGIN   => true,
        self::REDIRECT           => 'home',
        self::CLAIMS_DISPLAY     => [],
        self::LOGIN_LABEL        => 'Log in with CILogon', // @translate
        self::ROLE_SOURCE        => self::ROLE_SOURCE_CLAIMS,
    ];

    private function __construct()
    {
    }
}
