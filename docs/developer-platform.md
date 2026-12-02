# Garwin Developer Platform Guide

## Developer payouts and account setup

### Developer company profile and dashboard

The Developer App keeps a separate company profile and does not overwrite the user's GarwinAI account name, address, or contact details. Developers maintain a company name, business address, support email and/or support phone, and optional HTTPS company website. AppZone listings identify the developer using this company profile.

The developer dashboard summarizes the developer's uploaded/draft/published items, subscriber counts and most-subscribed rankings, recent items/releases, held/available/paid earnings, payout history, and AppZone code-storage use. It is scoped to the signed-in developer account.

### Per-user AppZone storage

Each user has a private cloud drive named `UCSD-<publicUserId>-001` under the private `ACSD` application-storage container. Future additional drives use incrementing suffixes (`-002`, `-003`, and so on); they are separate drives, not folders inside the user's account profile.

Every installed AppZone app, widget, theme, plugin, or tool gets its own managed directory in the user's UCSD. Use the item title with a type extension, for example `Planner.app`, `Clock.wgt`, `Midnight.thm`, `Editor.plg`, or `Calculator.tool`. These directories are listed alongside standard Storage folders. Storage is read-only for managed package folders; package contents and folder removal are controlled by AppZone install/uninstall operations.

`sys_storage.sys` is the system-owned storage allocation and package inventory record displayed in Storage. AppZone code storage starts with a 0.10 GiB reserved allocation, grows only as package contents need it, and has a hard maximum of 0.50 GiB per user. The allocation applies to package code size, while the user's normal UCSD quota remains separately visible. No package is activated if it would exceed the 0.50 GiB cap.

The Storage interface must not allow user-created lookalike `.app`, `.wgt`, `.thm`, `.plg`, or `.tool` directories. Managed package files cannot be uploaded over, shared, or deleted directly from Storage. AppZone is the only supported package management surface.

Before a developer can receive sales revenue, the Developer App must collect and store:

- full payee name
- bank name
- nine-digit routing number
- four-to-seventeen-digit account number
- W-9 tax/payee name
- W-9 tax classification
- SSN or EIN
- W-9 mailing address
- W-9 electronic certification signature and date
- GarwinAI AppZone Developer Terms electronic signature and date

Routing numbers, account numbers, and tax IDs are sensitive information. Store only encrypted in the application database. Display only the last four digits on ordinary pages. Never write them to logs, browser data, CSV exports, or URLs.

The payout model is:

- Developers receive 88% of a verified paid AppZone sale.
- GarwinAI, LLC retains a 12% AppZone fee.
- A sale enters a 14-calendar-day holding period after the verified payment.
- Held earnings become available automatically after the holding period.
- GarwinAI processes payouts on the 1st and 14th of each month.
- Payout is issued only when the developer's available balance is at least $50.00.
- Refunds, chargebacks, fraud reversals, taxes, and payment-provider reversals may reduce or cancel affected earnings.
- GarwinAI may hold or reverse a payout for disputes, invalid details, legal requirements, or security concerns.
- A payment vendor is not yet selected. Until an ACH or other payout vendor is approved and connected, payout records remain pending and no developer banking credentials are sent to a third party.

## Status

This guide defines the minimum package contract for Garwin apps, widgets, and themes. The Developer App currently provides documentation only. Package upload, automated validation, review, installation, updates, and the isolated runtime are not enabled yet. Do not treat a package as installable until those services are released.

## AppZone package and launch acceptance criteria

### Item detail page contract

Every published item has a dedicated AppZone details page. The listing owner (a developer or GarwinAI) must provide:

- a primary preview image
- a title and developer/company name
- monthly and yearly prices, with a monthly/yearly toggle
- a package or download file size
- created and last-updated dates
- a full description
- the current version
- earlier releases from the same developer with version, date, and notes
- the product type: app, widget, theme, plugin, or tool

GarwinAI uploads use the GarwinAI developer name. Third-party developers use their verified developer or company name.

The details page uses these entitlement states:

- **Not subscribed**: show Subscribe. A free item can subscribe without payment; a paid item completes verified Stripe Checkout.
- **Subscribed**: show a Subscribed state and an Unsubscribe control.
- **Unsubscribe**: require the item to be deactivated first. Show an explicit browser confirmation because the action removes the subscription.
- **Activation**: default to Activate. Activate makes the item available to the workspace. Deactivate disables the item before it can be uninstalled or unsubscribed.
- **GO**: visible only after activation. Open the app launch frame, widget panel, theme panel, or supported host app for plugins and tools.

Do not claim an item is active or allow GO until its entitlement and activation records are valid.

The version 1 submission pipeline must support two explicit package modes:

- **Static package ZIP**: a reviewed, self-contained browser app in a ZIP archive. The archive may contain HTML, CSS, JavaScript, images, fonts, and package-local data. It may not contain PHP, Node, Python, shell, native executables, databases, secrets, or a server.
- **Existing web app launch**: an HTTPS or workspace-relative launch URL for an already hosted application. This mode is for browser/PWA applications and SaaS products such as QuickBooks Online, Microsoft 365, and hosted IDEs. It must not advertise or imply support for a desktop `.exe`, `.msi`, `.dmg`, `.app`, or proprietary native installer.

Desktop software must use an approved remote browser, virtual desktop, or vendor web product. Garwin will not execute downloaded native installers or programs inside the web server or an ordinary iframe.

### ZIP acceptance

- Upload only `.zip` files; reject other extensions and archive mismatches.
- A package must be 25 MB compressed or less, 100 MB expanded or less, contain no more than 1,000 files, and use no more than eight directory levels.
- Every archive path must be relative, canonical, unique, and free of `..`, absolute paths, symlinks, Windows reparse points, duplicate names, and case-colliding names.
- Validate every file before extraction. Extract only after quarantine, content scanning, path validation, and size checks pass.
- Require a root `manifest.json`, `README.md`, and `LICENSE`, plus every file declared by `manifest.json`.
- Reject undeclared files, hidden environment files, credentials, private keys, server-side source, database files, native binaries, and executable content.
- Reject invalid JSON, unsupported schema versions, duplicate IDs, invalid reverse-domain IDs, invalid semantic versions, unknown permissions, and unsupported entry points.
- Store only an immutable, digest-verified package outside the public web root. Serving uses a separate origin and deny-by-default CSP.
- Versions are immutable. A change requires a new semantic version and another review.

### Existing app launch acceptance

- Require a valid absolute HTTPS URL or approved workspace-relative path. Reject credentials, fragments, JavaScript URLs, redirects to private networks, and control characters.
- Enforce HTTPS and an allow/deny host policy. A host's X-Frame-Options or CSP must permit embedding before launch; no frame-busting bypass is allowed.
- If a third-party app refuses framing, show a clear fallback and open it in a separate secure tab without claiming it is embedded.
- Preserve the purchased or installed entitlement check before rendering or launching.
- Never pass Garwin cookies, access tokens, local storage, database paths, or plaintext secrets into the frame.
- Record a clear privacy and account-linking disclosure before opening third-party SaaS applications.

### Garwin Assistant bridge acceptance

- App-to-host communication uses `window.postMessage` only. The app may not inspect the host DOM or Garwin session data.
- Verify `event.origin`, `event.source`, message type, message schema, requested capability, app ownership/install status, and a per-message size/rate limit.
- Context sharing is opt-in for each app message. A frame may send context only after the user enables sharing.
- Apps request narrowly scoped capabilities such as `workspace.profile.read`, `calendar.events.read`, `storage.files.read`, or `storage.files.write`.
- The server authorizes every capability request for the signed-in user. Consent is required before the first grant and again when permissions change.
- Assistant responses are sent back to the app through a typed, origin-verified message. The app must handle denied, unavailable, rate-limited, and failed capability responses.
- If an app is cross-origin or does not implement the bridge, Garwin Assistant can answer only from the user's explicit prompt and approved Garwin workspace context; it cannot scrape the frame or read its DOM.

### Acceptance tests

1. A valid static ZIP appears as a draft, passes validation, and is not served before approval.
2. A ZIP with traversal, symlinks, undeclared files, native binaries, server code, or duplicate/case-colliding paths is rejected with a safe, user-readable reason.
3. Oversized, deeply nested, too-many-file, decompression-bomb, invalid-manifest, unknown-permission, and invalid-semantics submissions are rejected before extraction.
4. A valid existing HTTPS app opens inside the AppZone frame only when its embedding policy allows it.
5. A non-frameable app shows a fallback and opens in a separate tab rather than being embedded unsafely.
6. Native or executable uploads are rejected; users are directed to a supported web launch or approved remote-desktop integration.
7. Free items install once per user; paid items require a verified payment before launch.
8. Context sharing is off by default, is shown clearly before sending, and does not leak cookies or Garwin credentials.
9. The assistant bridge rejects mismatched origins, source frames, schemas, permissions, oversized payloads, and uninstalled apps.
10. Assistant replies and app actions remain attributable to the signed-in user and are never sent to an untrusted origin.

## Product types

Every package has exactly one type:

- **App**: a complete workspace tool with its own view and navigation entry.
- **Widget**: a small, wide, or full dashboard panel with an optional settings form.
- **Theme**: a set of approved design tokens that changes colors, type, and surface styling.

Version 1 packages are ZIP archives with `manifest.json` at the archive root. Keep the package self-contained; do not include a PHP, Node, Python, shell, or database server.

```text
focus-widget/
  manifest.json
  README.md
  LICENSE
  index.html
  assets/
    widget.css
    widget.js
```

The smallest valid package contains `manifest.json`, `README.md`, `LICENSE`, and every file declared in `manifest.json`. App and widget entry points are static browser files. A theme uses `theme.json` as its entry point.

## Required manifest

All manifest keys below are required unless identified as optional. IDs are permanent reverse-domain identifiers controlled by the developer. Use semantic versions and increment the version for every published change.

```json
{
  "schemaVersion": 1,
  "id": "com.example.focus-widget",
  "type": "widget",
  "name": "Focus Widget",
  "version": "1.0.0",
  "description": "A concise focus timer for your dashboard.",
  "minimumPlatformVersion": "1.0.0",
  "entrypoint": "index.html",
  "files": [
    "index.html",
    "assets/widget.css",
    "assets/widget.js"
  ],
  "permissions": [],
  "configuration": [],
  "widget": {
    "defaultSize": "small",
    "allowedSizes": ["small", "wide", "full"]
  }
}
```

Use only package-relative paths. `files` is the complete allowlist of package files; reject archives containing undeclared files, absolute paths, `..` path segments, symlinks, or case-colliding paths. The `widget` block is required only for widgets. Apps and themes must not include it.

## Type-specific rules

### Apps

- Use a responsive static web entry point. The platform owns the surrounding navigation and account chrome.
- Apps execute in a cross-origin sandboxed frame with scripts enabled only when the package requires them. The frame must not receive Garwin session cookies, local storage, filesystem paths, or database credentials.
- Direct network access is denied by default. Apps request narrowly scoped platform capabilities through a validated message bridge; the server authorizes every request for the signed-in user.
- Apps cannot include or execute server-side code. A service that needs a backend must use an explicitly approved Garwin API or a separately operated service reviewed for that product.

### Widgets

- Widgets use the same isolated browser runtime as apps and render only in the dashboard slots offered by the platform.
- `defaultSize` must be one of `small`, `wide`, or `full`. `allowedSizes` must contain one or more of those values.
- Keep each widget focused, responsive, keyboard accessible, and usable when its optional permissions are denied.
- Widgets cannot read another user's data or change the dashboard layout outside the host controls.

### Themes

- Themes are declarative JSON tokens only. Arbitrary CSS, JavaScript, HTML, font code, and remote assets are not permitted in version 1.
- Use `theme.json` as the entry point and change only tokens supported by the platform.
- Include readable foreground/background contrast, a visible focus treatment, and a preview image made from package-local assets.

```json
{
  "schemaVersion": 1,
  "tokens": {
    "color.brand": "#245fba",
    "color.page": "#f4f5f7",
    "color.surface": "#ffffff",
    "color.text": "#252a32",
    "color.muted": "#626b78",
    "color.border": "#dfe3e8",
    "radius.card": "12px"
  }
}
```

The accepted theme token names and value formats are controlled by the platform, not by a package. Unknown tokens and CSS expressions are rejected.

## Configuration and permissions

Declare only settings the product needs. Each setting has a unique `key`, a user-facing `label`, a supported `type`, and an optional `required`, `default`, and `options` value.

Supported settings in version 1 are `text`, `number`, `email`, `url`, `password`, `select`, `checkbox`, and `color`. Define validation bounds for numbers and explicit allowed values for selects. Do not put secrets or user data in package files or defaults. Password settings are stored encrypted and are never returned to ordinary pages after saving.

Packages start with no permissions. Ask for the minimum capability required and explain it in the product listing. Initial capability names are:

- `workspace.profile.read`
- `calendar.events.read`
- `storage.files.read`
- `storage.files.write`
- `notifications.create`

Permission grants are per user and per product. The installer shows the requested capabilities before consent. Changing a published version to request new capabilities requires fresh consent. Unsupported capability names fail validation.

## Build, validate, and submit

Before submission:

- Keep the package root flat enough to find `manifest.json` immediately.
- Check that the manifest is valid JSON, uses schema version `1`, has a valid reverse-domain ID and semantic version, and lists every shipped file.
- Confirm that entry points exist, settings and permissions are valid for the package type, and there are no secrets, hidden environment files, or test data in the ZIP.
- Test keyboard operation, narrow screens, empty states, denied permissions, and failure responses.
- Include setup instructions, support contact, privacy behavior, license, and a changelog in `README.md` or the product listing.

The planned package validator must reject traversal, symlinks, duplicate/case-colliding paths, undeclared files, oversized archives, decompression bombs, invalid manifests, unsupported permissions, and executable server-side files. Proposed first-release limits are 25 MB compressed, 100 MB expanded, 1,000 files, and eight directory levels.

## Review, release, and installation

The release pipeline is designed to work in this order:

- Upload the ZIP into quarantine storage outside the public web root.
- Validate the manifest and archive without extracting untrusted paths.
- Scan the files, calculate a SHA-256 digest, and produce a validation report.
- Review the listing, requested permissions, privacy information, and package behavior.
- Approve an immutable version and store its verified digest.
- On installation, verify ownership or free eligibility, compatibility, consent, quota, and package digest before registering the product.
- Record the installed product and keep its version and configuration scoped to that user.

Published versions are immutable. Updates are new versions and must pass validation and review again. Show the changelog and permission changes before updating. Rollback is permitted only to a previously approved version. Uninstalling removes package files but must preserve user-created data unless the user confirms its deletion.

Paid AppZone items use Stripe Checkout; a product is not owned until a verified payment webhook records the purchase. Version 1 package pricing is a free or one-time price. Subscription products, developer payouts, and automatic marketplace revenue sharing are future work and must not be represented as active.

## Security rules

- Never execute developer-supplied PHP or other server code in the Garwin application process.
- Never extract an archive before validating every path and enforcing compressed and expanded size limits.
- Keep packages and user configuration outside the public web root. Serve verified static package files from an isolated origin.
- Sandbox app and widget frames without same-origin, top-navigation, popup, form, or unrestricted network privileges.
- Validate the origin, source frame, message schema, capability, user ownership, and request rate for every host bridge message.
- Escape developer listing text on output. Treat package metadata, screenshots, filenames, and all client messages as untrusted input.
- Do not log secrets, personal configuration values, or private user content.

## Current Developer App

Open **Developer App** from the workspace navigation or install **Garwin Developer** from AppZone. The page is the package guide and contract; it does not yet accept applications or ZIP uploads. Publishing, package execution, installation, product analytics, and developer payouts remain disabled until their review, storage, and sandbox services are implemented.
