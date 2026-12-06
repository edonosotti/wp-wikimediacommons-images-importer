# WikiMedia Commons Images Importer Plugin for WordPress

![Wikimedia Commons Images Importer logo](assets/img/wmc-images.png "Wikimedia Commons Images Importer logo")

[![Quality gate status](https://sonarcloud.io/api/project_badges/measure?project=edonosotti_wp-wikimediacommons-images-importer&metric=alert_status)](https://sonarcloud.io/summary/new_code?id=edonosotti_wp-wikimediacommons-images-importer)
[![Reliability Rating](https://sonarcloud.io/api/project_badges/measure?project=edonosotti_wp-wikimediacommons-images-importer&metric=reliability_rating)](https://sonarcloud.io/summary/new_code?id=edonosotti_wp-wikimediacommons-images-importer)
[![Security Rating](https://sonarcloud.io/api/project_badges/measure?project=edonosotti_wp-wikimediacommons-images-importer&metric=security_rating)](https://sonarcloud.io/summary/new_code?id=edonosotti_wp-wikimediacommons-images-importer)
[![Maintainability Rating](https://sonarcloud.io/api/project_badges/measure?project=edonosotti_wp-wikimediacommons-images-importer&metric=sqale_rating)](https://sonarcloud.io/summary/new_code?id=edonosotti_wp-wikimediacommons-images-importer)
[![Technical Debt](https://sonarcloud.io/api/project_badges/measure?project=edonosotti_wp-wikimediacommons-images-importer&metric=sqale_index)](https://sonarcloud.io/summary/new_code?id=edonosotti_wp-wikimediacommons-images-importer)
[![CodeFactor](https://www.codefactor.io/repository/github/edonosotti/wp-wikimediacommons-images-importer/badge)](https://www.codefactor.io/repository/github/edonosotti/wp-wikimediacommons-images-importer)
[![Codacy Badge](https://app.codacy.com/project/badge/Grade/f609bbde43614353809bec455278e192)](https://app.codacy.com/gh/edonosotti/wp-wikimediacommons-images-importer/dashboard?utm_source=gh&utm_medium=referral&utm_content=&utm_campaign=Badge_grade)

Find and set Wikimedia Commons images as featured images for your WordPress posts directly from the editor.
The plugin integrates seamlessly with the WordPress Media Library, allowing users to search for and select images from Wikimedia Commons without leaving the WordPress dashboard.
It also automatically adds the image attribution information (author and source URL) to the image metadata, the post and custom fields provided by Advanced Custom Fields (ACF), if available.

## Features

- Search and select images from Wikimedia Commons directly within the WordPress editor.
- Set selected images as featured images for your posts.
- Automatically add image attribution information to image metadata, posts, and ACF custom fields.
- Seamless integration with the WordPress Media Library.

## Translations

Bundled translations are available for Italian (`it_IT`), Spanish (`es_ES`), French (`fr_FR`), and German (`de_DE`).

## Documentation

For detailed usage instructions and configuration options, refer to the [plugin documentation](docs/index.md).

The documentation can also be read in HTML format:

```bash
composer install
./vendor/bin/daux serve
```

Then browse the address shown in the console, typically `http://localhost:8085`, to view the documentation in your web browser.

## Tests

### PHP

Install the PHP development dependencies:

Run the following command to install the PHP development dependencies:

```bash
composer install
```

Then run the PHP test suite with:

```bash
composer test
```

### JavaScript

Run the JavaScript test suite with:

```bash
npm test
```

[![SonarQube Cloud](https://sonarcloud.io/images/project_badges/sonarcloud-highlight.svg)](https://sonarcloud.io/summary/new_code?id=edonosotti_wp-wikimediacommons-images-importer)
