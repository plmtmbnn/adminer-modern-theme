# adminer-modern-theme

Modern CSS theme and searchable dropdown plugin for **Adminer 6** (tested on Adminer `6.3.4`).

## What is included

- `adminer.css`: Automatic Light/Dark mode via `prefers-color-scheme`, responsive 3-state layout (desktop sidebar, tablet/mobile `#menuopen` drawer), flex-column sidebar without overlapping `#tables` or `#lang`, wrapped `#breadcrumb`, sticky table headers, `tabular-nums` alignment, and full-width `Limit` / `Text length` inputs.
- `plugins-enabled/searchable-select.php`: Converts single-select `<select>` dropdowns (database, schema, language, column types, operators) into keyboard-navigable searchable comboboxes (`ArrowUp`, `ArrowDown`, `Enter`, `Escape`) using Adminer's CSP `nonce`.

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
