# adminer-modern-theme

Modern CSS theme and searchable dropdown plugin for **Adminer 6** (tested on Adminer `6.3.4`).

## What is included

- `adminer.css`: Automatic Light/Dark mode via `prefers-color-scheme`, responsive 3-state layout (desktop sidebar, tablet/mobile `#menuopen` drawer), flex-column sidebar without overlapping `#tables` or `#lang`, wrapped `#breadcrumb`, sticky table headers, `tabular-nums` alignment, and full-width `Limit` / `Text length` inputs.
- `plugins-enabled/searchable-select.php`: Converts single-select `<select>` dropdowns (database, schema, language, column types, operators) into keyboard-navigable searchable comboboxes (`ArrowUp`, `ArrowDown`, `Enter`, `Escape`) using Adminer's CSP `nonce`.

## Screenshots

### 1. Searchable Dropdowns

Every single-select `<select>` includes an inline search filter and keyboard navigation (`ArrowUp`, `ArrowDown`, `Enter`, `Escape`), rendered above scroll containers so options are never clipped.

![Searchable dropdown list](./docs/screenshots/searchable-dropdown.png)

### 2. Readable Table & Sidebar Layout

Flex-column sidebar keeps language, database, schema, and table links aligned without overlap, paired with rounded scroll containers, subtle column dividers, muted `NULL` labels, and `tabular-nums` alignment.

![Enhanced table view](./docs/screenshots/table-view.jpg)

### 3. Clean Filter & Action Controls

`Select`, `Search`, `Sort`, `Limit`, `Text length`, and `Action` fieldsets stay aligned on one baseline with full-width numeric inputs (`50`, `100` never truncated).

![Filter and action controls](./docs/screenshots/filter-bar.png)

### 4. Table Preview

Expanded search criteria, syntax-highlighted SQL query bar, and horizontally scrollable data grid with sticky headers and compact row action checkboxes.

![Table preview with search filter and results](./docs/screenshots/table-preview.png)

## Install with an AI agent

Paste this prompt into your AI coding agent (Claude Code, Cursor, Codex, or Antigravity) to integrate the theme and searchable dropdown plugin into your existing Adminer setup:

```text
Inspect my Adminer deployment (Docker Compose, Kubernetes, or standalone PHP) and integrate https://github.com/plmtmbnn/adminer-modern-theme:
1. Download `adminer.css` and `plugins-enabled/searchable-select.php` from the `master` branch (`https://raw.githubusercontent.com/plmtmbnn/adminer-modern-theme/master/adminer.css` and `https://raw.githubusercontent.com/plmtmbnn/adminer-modern-theme/master/plugins-enabled/searchable-select.php`).
2. Mount or place `adminer.css` at `/var/www/html/adminer.css` (or next to `adminer.php`) and `searchable-select.php` at `/var/www/html/plugins-enabled/searchable-select.php` (or require it in `adminer_object()`).
3. Restart/apply the Adminer service and verify `adminer.css` returns HTTP 200 and `AdminerSearchableSelect` loads without breaking existing mounts or CSP rules.
```

## Usage

### Docker / Docker Compose

Mount `adminer.css` and `plugins-enabled/searchable-select.php` into the official Adminer container:

```yaml
services:
  adminer:
    image: adminer:6.3.4-standalone
    ports:
      - "8080:8080"
    volumes:
      - ./adminer.css:/var/www/html/adminer.css:ro
      - ./plugins-enabled/searchable-select.php:/var/www/html/plugins-enabled/searchable-select.php:ro
```

> If you only want the styling without JavaScript enhancements, mount `adminer.css` alone.

### Kubernetes

1. Create ConfigMaps from the files:

```bash
kubectl create configmap adminer-modern-theme --from-file=adminer.css=./adminer.css
kubectl create configmap adminer-searchable-select --from-file=searchable-select.php=./plugins-enabled/searchable-select.php
```

2. Mount both in your Adminer `Deployment`:

```yaml
volumeMounts:
  - name: theme
    mountPath: /var/www/html/adminer.css
    subPath: adminer.css
    readOnly: true
  - name: searchable-select
    mountPath: /var/www/html/plugins-enabled/searchable-select.php
    subPath: searchable-select.php
    readOnly: true
volumes:
  - name: theme
    configMap:
      name: adminer-modern-theme
  - name: searchable-select
    configMap:
      name: adminer-searchable-select
```

### Standalone PHP

Place `adminer.css` next to `adminer.php` and require `plugins-enabled/searchable-select.php` inside your `adminer_object()` plugin loader.
