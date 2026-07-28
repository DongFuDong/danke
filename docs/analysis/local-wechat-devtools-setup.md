# Local WeChat DevTools Setup

## Goal
Make the merchant mini-program and user mini-program importable into WeChat DevTools from stable local project roots, so we do not keep hitting:

- `app.json: app.json not found in project root`
- wrong source directory imports
- stale `dist` output imported directly

## One-command prepare
Run this from the repo root:

```powershell
cd E:\fudong\online-code\supereggshell-new
powershell -ExecutionPolicy Bypass -File .\scripts\prepare-wechat-devtools-projects.ps1 -Mode test
```

This script does two things:

1. rebuilds the merchant and user `mp-weixin` test artifacts
2. syncs them into dedicated WeChat DevTools import roots

Prepared import roots:

- Merchant: `E:\fudong\online-code\supereggshell-new\.supereggshell-runtime\wechat-devtools\merchant`
- User: `E:\fudong\online-code\supereggshell-new\.supereggshell-runtime\wechat-devtools\user`

## Open the prepared projects
From the same repo root:

```powershell
cd E:\fudong\online-code\supereggshell-new
powershell -ExecutionPolicy Bypass -File .\scripts\open-merchant-wechat-devtools.ps1
powershell -ExecutionPolicy Bypass -File .\scripts\open-user-wechat-devtools.ps1
```

To open both:

```powershell
cd E:\fudong\online-code\supereggshell-new
powershell -ExecutionPolicy Bypass -File .\scripts\open-all-wechat-devtools.ps1
```

## Manual import roots
If you import by hand in WeChat DevTools, use only these roots:

### Merchant
`E:\fudong\online-code\supereggshell-new\.supereggshell-runtime\wechat-devtools\merchant`

### User
`E:\fudong\online-code\supereggshell-new\.supereggshell-runtime\wechat-devtools\user`

### AppID
Both use:

`wxc386d07c33090d0a`

## Do not import these directories
Do not import any of the following directly into WeChat DevTools:

- `E:\fudong\online-code\supereggshell-new\frontend\merchant`
- `E:\fudong\online-code\supereggshell-new\frontend\user\UniApp Vue3`
- any `dist\dev\mp-weixin`

Why:

1. source directories are not final mini-program roots
2. raw `dist\dev\mp-weixin` is not the stable import root for this workflow
3. the prepared runtime projects already include the right `project.config.json` and `project.private.config.json`

## Current local endpoints
- Admin H5: `http://127.0.0.1:5174`
- Merchant H5: `http://127.0.0.1:5179`
- User H5: `http://127.0.0.1:5180`
- Local proxy backend: `http://127.0.0.1:8001`
- Local Laravel backend: `http://127.0.0.1:8012`

Current test-mode API routing:

- Merchant API: `http://127.0.0.1:8001/api/merchant`
- User API: `http://127.0.0.1:8001/api/user`
- Admin API: `http://127.0.0.1:8001/api/admin`

## DevTools local debug settings
If requests are blocked in WeChat DevTools, enable the usual local-debug relaxations:

1. disable domain whitelist checks
2. disable TLS version checks
3. disable certificate checks

Use these only for local debugging.

## Verified status on 2026-06-16
The prepared import roots were rebuilt and re-synced successfully.

Verified facts:

1. both import roots contain root-level `app.json`
2. both import roots contain complete page-shell component artifacts
   - user: `AppPageShell.js/json/wxml/wxss`
   - merchant: `MerchantPageShell.js/json/wxml/wxss`
3. both `app.json` files parse successfully
4. both prepared projects can be opened through the WeChat DevTools CLI

If WeChat DevTools still shows an old component-not-found error, clear compile cache and rebuild inside the IDE once.
