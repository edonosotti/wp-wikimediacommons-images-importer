# User manual

## Overview

The WMC Images plugin integrates Wikimedia Commons with the WordPress media library, allowing users to search for and select images from Wikimedia Commons directly in the WordPress admin interface.

## Installation

This plugin hasn't been released on the WordPress plugin repository yet. You can install it manually by following the steps below.

1. Download the WMC Images plugin from the GitHub repository.
2. Upload the plugin to your WordPress site's `wp-content/plugins` directory.
3. Activate the plugin from the **Plugins** menu in WordPress.
4. Configure the plugin settings in the WordPress admin interface, as needed.

## Usage

Once the plugin is installed and activated, you can search for and select images from Wikimedia Commons in the WordPress media library.

1. In the editor, click **Set featured image**. For a post or page that already has a featured image, click **Replace**.
2. Select the **Wikimedia Commons** tab at the top of the media library modal.
3. Search for an image and select it.
4. Click **Set featured image** to assign the image to your post or page.

### Displaying image credits

When you set an image from Wikimedia Commons as the featured image, you should credit the original author and provide a link to the image's page on Wikimedia Commons. The plugin helps you store and display this attribution information in your posts or pages.

The author's name and the URL of the original image on Wikimedia Commons are stored as part of the image metadata. You can display this information in your posts or pages to provide proper attribution.

The plugin also supports Advanced Custom Fields (ACF) for displaying image credits in custom fields. Check the plugin settings to configure which ACF fields should store the author's name and the URL of the original image on Wikimedia Commons.
