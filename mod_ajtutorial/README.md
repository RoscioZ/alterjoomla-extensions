# AJ Tutorial (`mod_ajtutorial`)

Native Joomla 6 module for building guided learning paths, multi-part tutorials, and progressive article series.

## Features
- **Modular Path Builder**: Combine single Joomla articles, dynamic categories, and custom resource links with Drag & Drop ordering.
- **Quick Category Importer**: Load all published articles from a category (with optional language filter) directly into editable blocks.
- **Smart Visibility & Security**: Automatically checks article published status, `publish_up` / `publish_down` dates, user access levels (ACL), active language, and safe URL validation.
- **Seamless Navigation**: Previous/Next buttons automatically skip external/custom links so readers stay smoothly inside the article series, while custom links remain available in the collapsible index.
- **Customizable Appearance & Labels**: Supports Joomla's native module title + optional FontAwesome icon, 3 visual presets, custom accent & background colors, custom singular/plural unit labels, and a live preview in the backend.

## Best Practices & Troubleshooting
- **Recommended Module Positions (Cassiopeia)**: Publish the module in positions outside the inner component container, such as `bottom-a` or `sidebar-right`, rather than `main-bottom`.
- **Joomla System Cache**: Keep the module's own caching option set to **No caching** (`0`). If Joomla's Global Configuration **System Cache** is enabled, use **Conservative Caching** instead of *Progressive Caching* so the active step and progress bar update dynamically across articles.
- **Single Article View**: Enable **Show only on single article view** in the *Appearance & Options* tab when assigning the module to category blog menu items via Joomla's native menu assignment.
