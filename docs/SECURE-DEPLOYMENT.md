# Secure deployment

Use HTTPS, APP_ENV=production, APP_DEBUG=false, SESSION_SECURE_COOKIE=true, and a trusted SMTP server. Serve only public/. Never use the development server for production.

## Access logs

Group invitation URLs also contain bearer registration credentials; redact /join/ tokens across all log sinks. Magic links contain a single-use credential in /login/<token>. Never log this path with its token, the request body, query string, Referer, cookies or authentication headers. Configure all upstream proxies and monitoring services similarly.

For Nginx, in the http context:

```nginx
map $uri $santa_safe_uri {
    ~^/(login|join)/[^/]+$ /login/[redacted];
    default $uri;
}
log_format santa_safe '$remote_addr $request_method $santa_safe_uri $status';
```

In the HTTPS server block use:

```nginx
access_log /var/log/nginx/santa-access.log santa_safe;
```

Disable any inherited alternate access-log formats that capture the original request URI. Nginx error logs can also contain request URLs: restrict access and configure secure retention and redaction, or disable error logging for the token endpoint. For Apache, exclude /login/ token paths from CustomLog using SetEnvIf Request_URI "^/(login|join)/[^/]+$" santa_secret and env=!santa_secret. Ensure no additional access log captures the URL.

Use test credentials only when checking logs. Review all log sinks after requesting, opening and consuming a test link. The token must not appear. This is deployment-dependent; application tests cannot certify the behaviour of an arbitrary proxy.

## Database and backups

Use a dedicated database and account, or an SQLite file outside public/. Preserve the application key and encrypted backups; do not expose raw assignments or tokens. The pre-release schema has changed: use an empty disposable database for acceptance, not an existing production database.

## Public legal configuration (release gate)

Set LEGAL_OPERATOR to the actual legal controller name and LEGAL_CONTACT to its working privacy contact. Set LEGAL_HOSTING, LEGAL_RETENTION and LEGAL_TRANSFERS to verified bilingual provider/location, retention and transfer/safeguard disclosures. Define and execute a deletion/anonymisation procedure for expired records and verified rights requests (including locked groups and backups). Do not publish the hosted instance with unverified placeholders. Configure log minimisation and rotation, and no advertising/analytics integrations. The software does not automatically purge all expired database records or provide a self-service erasure workflow; the operator must handle these obligations. Legal pages are a starting point, not certification of GDPR compliance.
