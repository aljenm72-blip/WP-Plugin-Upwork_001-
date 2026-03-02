# Chatoyer Collapsible Bund Quote Tool

WordPress plugin: single-page quote configurator for made-to-measure Collapsible Bunds.

## Usage

1. Activate the plugin in **Plugins**.
2. On any page or post, add the shortcode: `[collapsible_bund_tool]`
3. Submissions are stored in the database and listed under **Bund Quote Requests** in the admin menu.

## Admin

- **Bund Quote Requests** (admin menu): list all quote submissions; click **View** to see contact details, configurations table, notes, and attachment filenames.

## Optional

- To show the bund icon in the tool header, add an image file at:  
  `wp-content/plugins/chatoyer-collapsible-bund-tool/assets/images/bund_icon.png`

## Data

- Chemical compatibility dropdown is driven by `assets/chemicalData.json`. Edit that file to update the list (keep exact chemical names as keys).
