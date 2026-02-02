# FAQ Knowledge Base v2.1 - WordPress Plugin

A complete FAQ/Knowledge Base system for WordPress with live AJAX search, drag-and-drop ordering, CSV import/export with approval workflow, auto-generated pages, and AI-optimized schema markup.

**GitHub Repository:** https://github.com/roi-amplified/faq-wp-plugin

## Features

- **Live AJAX Search** - Real-time search results as users type
- **Drag-and-Drop Ordering** - Visually reorder questions within categories
- **CSV Import/Export** - With approval status column
- **Approval Workflow** - Only approved questions display on front-end
- **Auto-Create Pages** - Automatically creates pages for new categories
- **FAQ Schema Markup** - JSON-LD for AI search optimization
- **GitHub Auto-Updates** - Updates directly from the repository

## Installation

1. Upload the `faq-knowledge-base` folder to `/wp-content/plugins/`
2. Activate the plugin through 'Plugins' in WordPress
3. Go to **FAQ Knowledge Base > Settings** to configure

### Enable GitHub Auto-Updates

1. Download [Plugin Update Checker](https://github.com/YahnisElsts/plugin-update-checker)
2. Extract to `faq-knowledge-base/includes/plugin-update-checker/`
3. The plugin will automatically check for updates from GitHub

## CSV Format

The CSV uses 4 columns:

```csv
category,question,answer,approved
```

**Example:**

```csv
category,question,answer,approved
Getting Started,How do I sign up?,"Click the Sign Up button in the top right corner.",yes
Billing,How do I cancel?,"Go to Settings > Account > Cancel Subscription.",no
Billing,What payment methods?,We accept Visa and Mastercard.,yes
```

**Approved column values:**
- `yes`, `1`, `true`, `approved` = Will display on front-end
- `no`, `0`, `false`, or empty = Hidden from front-end (draft status)

When importing, if the "approved" column is missing, questions default to **not approved**.

## Approval Workflow

1. Questions have an "Approved" checkbox in the WordPress editor
2. Only approved questions appear on the front-end
3. Unapproved questions are visible in admin but hidden from visitors
4. The "All Questions" list shows approval status for each question
5. Export includes approval status so you can review and re-import

## Shortcodes

### Main Hub
```
[faq_knowledge_base]
```

### Category Page
```
[faq_category category="billing"]
```

Options:
- `show_unapproved="yes"` - Include unapproved questions (admin preview)

### Standalone Search
```
[faq_search]
```

## Releasing Updates

1. Update version in plugin header and `FAQ_KB_VERSION` constant
2. Commit and push to `main` branch on GitHub
3. WordPress sites will see the update within 12 hours

## Changelog

### 2.1.0
- Added approval workflow (approved/unapproved status)
- CSV export now includes "approved" column
- CSV import handles "approved" column
- Only approved FAQs show on front-end and in search
- Added "Approved" column to admin list
- Added GitHub auto-update support
- Updated for ROI Amplified repository

### 2.0.0
- Live AJAX search
- Drag-and-drop ordering
- CSV export
- Simplified admin interface
- Working FAQ schema markup

### 1.0.0
- Initial release

## License

GPL v2 or later
