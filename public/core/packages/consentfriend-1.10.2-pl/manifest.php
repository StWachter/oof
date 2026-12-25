<?php return array (
  'manifest-version' => '1.1',
  'manifest-attributes' => 
  array (
    'license' => 'ConsentFriend is proprietary software, developed by Thomas Jakobi for Treehill
Studio. By purchasing ConsentFriend you have received a usage license for one
single MODX Revolution installation, including one year email support (starting
at the day of purchase).

While we hope that ConsentFriend is useful for you, and we will try to help you
successfully use ConsentFriend, Treehill Studio is not liable for loss of
revenue, damages or other financial loss resulting from the installation or use
of ConsentFriend.

By using and installing this package, you acknowledge that you shall only use
this on one single MODX installation.

Redistribution in any shape or form is strictly prohibited. You may customize or
change the provided source code of ConsentFriend for your own needs, as long as
there is no attempt to remove the license protection code. By changing the
source code you acknowledge that you lose your right of support unless the code
change is coordinated with the support of Treehill Studio.
',
    'readme' => '# ConsentFriend

Consent management platform for MODX

- Author: Thomas Jakobi <office@treehillstudio.com>
- License: Proprietary

## Features and License

For a list of features and licensing possibilities, please check https://modmore.com/consentfriend/

## Installation

MODX Package Management

## Documentation

For more information please read the documentation on https://docs.treehillstudio.de/en/consentfriend/

## Translations

Translations of ConsentFriend can be made on [Weblate](https://hosted.weblate.org/projects/treehillstudio/consentfriend/)

## Klaro license

This extra includes the Klaro frontend script, for which we are thankful.

- Klaro (by KIProtect GmbH), BSD 3-Clause License (core/components/consentfriend/docs/klaro-license.txt).

## Third party licenses

This extra includes third party software, for which we are thankful.

* composer/ca-bundle@1.5.10 [MIT]
* danielsreichenbach/geoip2-update@v2.5.1 [MIT]
* geoip2/geoip2@v2.13.0 [Apache-2.0]
* jaybizzle/crawler-detect@v1.3.6 [MIT]
* maxmind-db/reader@v1.13.1 [Apache-2.0]
* maxmind/web-service-common@v0.9.0 [Apache-2.0]
* symfony/deprecation-contracts@v2.5.4 [MIT]
* symfony/polyfill-ctype@v1.33.0 [MIT]
* symfony/yaml@v5.4.45 [MIT]',
    'changelog' => '# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.10.2] - 2026-12-23

### Fixed

- Too wide and too high multi select fields in the windows in MODX 3
- Fatal error in the manager after the GeoIP2 database update

## [1.10.1] - 2026-12-01

### Changed

- Add the service code in the OnBeforeRegisterClientScripts event instead of the OnHandleRequest event, so it follows the scripts registered by snippets and plugins and the plugin priority for context routing plugins is not needed anymore
- Change the database type of the service code, callback and cookies fields to mediumtext
- Update Klaro to 0.7.25, which shows the keyboard focus on buttons, links and switches and requires at least Chrome 80, Edge 80, Firefox 78 or Safari 14
- Anonymize the last 80 bits instead of the last 32 bits of IPv6 addresses in the usage log, also in the existing entries during the upgrade

### Fixed

- Fix the enabled_templates and disabled_templates system settings
- Fix the import and export of the configuration, the setup files and the purposes without losing data
- Fix the fatal errors during an upgrade from a version before 1.8.0 and if Composer could not install the dependencies
- Fix the context assignments, the grids, the statistics and the windows in the custom manager page
- Fix the page scrolling after closing a ConsentFriend modal window
- Generate a random cronjob ID
- Don\'t log the suppressed open_basedir warnings of Composer

## [1.10.0] - 2026-11-13

### Added

- Add the `consentfriend_manage` and `consentfriend_settings` permissions with the ConsentFriend and ConsentFriend Admin access policies

### Changed

- Changing services, purposes, contexts and statistics requires the `consentfriend_manage` permission
- Raise the minimum requirements to PHP 7.3 and MODX 2.8
- Don\'t parse the service callbacks with the MODX parser, except system/context setting tags
- Output only the needed options in the manager and don\'t export/import the GeoIP2 credentials and the cronjob ID
- Improve the Composer and synctables resolvers

### Fixed

- Fix service callbacks with tabs or backslashes and regular expression cookies with escaped characters
- Block srcset, poster, video, audio and track tags and unusually quoted attributes in the service code until the consent
- Fix the consent texts and the privacy policy url, that were shared between contexts
- Insert the head script and stylesheet only once and case-insensitive
- Fix the GeoIP2 database update and retry a failed download after an hour
- Fix the required countries of services, stale caches and data loss on a failed import
- Don\'t output inactive purposes and escape the entered values in the custom manager page
- Fix the statistics, the duplicate check, the import of comma separated values and the PHP 8.1 deprecations
- Fix the Enter key in the rich text editor fields, the namespace filter and the license check
- Fix and complete the translations and load the custom lexicon in the language of the page

## [1.9.0] - 2025-12-16

### Added

- Add consentfriend-modal-open class to the html body, when a ConsentFriend modal window is opened

### Changed

- Use an own fork [Jako/klaro-js](https://github.com/Jako/klaro-js) of klaro-js instead of [klaro-org/klaro-js](https://github.com/klaro-org/klaro-js) for the consent management script

### Fixed

- Fix ARIA labelledby when a ConsentFriend modal does not contain a title

## [1.8.3] - 2025-07-19

### Changed

- Update composer dependencies

### Fixed

- Restore the accidentally removed css variables prefixed with `consentfriend-` in 1.8.2

## [1.8.2] - 2025-03-13

### Added

- Add consentfriend.head_script system setting to make the script code in the head tag configurable

### Change

- Use werk21/klaro-js instead of klaro-org/klaro-js for the consent management script

## [1.8.1] - 2025-01-28

### Added

- Allow searching for the record id
- Check the namespaced settings permission for the listing of the system settings too

### Fixed

- Fix retrieving the context list in the service edit window and in the context tab with newer MySQL databases

## [1.8.0] - 2024-10-14

### Added

- Add Jaybizzle/Crawler-Detect to filter crawlers from logging

### Removed

- Remove consentfriend.user_agent_filter system setting

## [1.7.5] - 2024-08-12

### Fixed

- Fix ConsentFriend logging not collecting the active services (since ConsentFriend 1.7.0)

## [1.7.4] - 2024-08-12

### Fixed

- Fix consentfriend.log_usage system setting is permanently set to false (since ConsentFriend 1.7.0)

## [1.7.3] - 2024-08-08

### Fixed

- Fix a javascript order issue with Gulp 5
- Fix a group by issue in MySQL

## [1.7.2] - 2024-05-08

### Added

- Add consentfriend.mmdb_account_id system setting.

### Security

- Switched dependency from tronovav/geoip2-update to danielsreichenbach/geoip2-update because of security reasons. See https://github.com/tronovav/geoip2-update/issues/12

## [1.7.1] - 2024-04-04

### Fixed

- Fix a module namespace issue in the Klaro javascript introduced in 1.7.0

## [1.7.0] - 2024-03-30

### Added

- Make consentfriend services required/not required on base of the country detected by GeoIP.

### Fixed

- Don\'t remove purposes, contexts and countries when editing values in the service grid

## [1.6.5] - 2024-02-22

### Changed

- Extend googleAnalytics service data for consent mode v2

## [1.6.4] - 2024-01-26

### Added

- Don\'t log the usage when an invalid session key is detected

## [1.6.3] - 2023-06-27

### Fixed

- Clear the translations and services cache after editing a service too

## [1.6.2] - 2023-06-18

### Fixed

- Fix a warning in the regular expression detection

## [1.6.1] - 2023-05-19

### Fixed

- Fix undefined array key "required"

## [1.6.0] - 2023-05-04

### Added

- Statistics tab in the custom manager page
- Clean and empty buttons for the statistics in the statistics tab

### Changed

- Use the order of services for the order logged services to avoid duplicate entries in the statistics

### Fixed

- Fix the height of the statistics widget in MODX 3

## [1.5.5] - 2023-03-31

### Changed

- Enable an a service in all contexts, when the contexts input is empty
- Use Google Analytics 4 service code and cookie settings (only in new installations)

### Removed

- Remove IE support in the consentfriend css

## [1.5.4] - 2023-03-02

### Fixed

- Fix importing YAML exports in PHP 8+

## [1.5.3] - 2022-09-10

### Fixed

- Fix a widget issue, when when the user is not an admin
- Fix some styling issues in the custom manager page

## [1.5.2] - 2022-08-15

### Fixed

- Fix date column renderer in Safari
- Fix html validator issue \'Element "script" must not have attribute "defer" unless attribute "src" is also specified\'

## [1.5.1] - 2022-07-04

### Added

- Enable/disable ConsentFriend for templates by system settings

## [1.5.0] - 2022-06-23

### Added

- Context based service configuration
- New system setting consentfriend.use_contexts
- New contexts tab for assigning services to contexts
- Clear the ConsentFriend cache, when the MODX cache is cleared
- Inline editing of some columns in the service and purpose grid

### Changed

- Don\'t allow invalid MODX lexicon strings to break the Klaro lexicon

## [1.4.6] - 2022-04-25

### Added

- Status message with a successful download
- Add missing data-type="text/css" automatically in a service

### Fixed

- Fix a PHP warning in the user agent check

## [1.4.5] - 2022-03-16

### Changed

- Update lexicon

## [1.4.4] - 2022-02-28

### Added

- Install the Composer dependencies directly on the server

### Fixed

- Fix loading the wrong javascript when a css_url is implicitly set

## [1.4.3] - 2022-02-25

### Fixed

- Fix a wrong DB query during logging
- Show the logs of the current day in the widget

## [1.4.2] - 2022-02-24

### Changed

- User agent filter for the logging

## [1.4.1] - 2022-02-16

### Changed

- Update the visitor consent state during logging (if needed).

### Added

- Link to the ConsentFriend manager page on the dashboard widget

## [1.4.0] - 2022-02-12

### Added

- Add Czech, Portuguese and Chinese lexicon
- Additional \'consentfriend-\' prefix for css variables
- Set a depending plugin priority for the OnHandleRequest event
- Log session-based status of accepted and denied services from visitors with an anonymized IP address for later analysis
- Dashbord widget to see the logged data of ConsentFriend usage

## [1.3.5] - 2021-11-12

### Fixed

- MODX 3 beta compatibility

## [1.3.4] - 2021-09-10

### Fixed

- Fix a wrong isArray check
- Fix a too greedy regular expression for selecting the starting head tag 

## [1.3.3] - 2021-06-10

### Fixed

- Fix registering the the script tag in the head section with attributes in the head tag
- Fix a loadDropZones script issue in the modal window in the MODX backend

## [1.3.2] - 2021-04-29

### Fixed

- Fix default themes because of renamed scss variables in Klaro

## [1.3.1] - 2021-04-25

### Fixed

- Fix a install resolver issue

## [1.3.0] - 2021-04-23

### Added

- Import configuration during package setup from file located in `{core_path}/config/consentfriend/`
- Add Facebook Pixel service to the demo services
- Add Google Tag Manager service to the demo services

### Changed

- Import/Export format changed to YAML (old XML exports can still be imported)
- Import/Export the full consentfriend configuration to one file
- Update Klaro! to 0.7.18
- Changing the themes to use the new Klaro vars.scss. If you have created your own theme, please check the display of the consent popup after the update and after compiling the scss file for your site.

### Fixed

- Fix a syntax error in the frontend when the description of a service contains a line feed

## [1.2.2] - 2021-01-02

### Added

- Allow to install \'essential only\' demo data (will install only the session and the consentfriend service)

### Changed

- Don\'t run the license check on the manager login page
- Remove the column menu for the cookies grid

### Fixed

- Fix a missing data-type attribute in a script tag

## [1.2.1] - 2020-12-04

### Fixed

- Fix a not displayed value change in the cookies grid

## [1.2.0] - 2020-12-02

### Added

- Callback code for services
- Enable ACE Editor in ConsentFriend
- Allow the demo data be skipped/installed/updated/replaced on install/update
- `no_autoLoad` system setting, that will keep ConsentFriend from automatically loading itself when the page is being loaded.

### Changed

- Update Klaro! to 0.7.9
- Change the database default values to the used default values

### Fixed

- Fix a not updated/saved value in the cookies grid

### Removed

- Removed `advertisement` service key and translation (changed to `advertising` during an package update)

## [1.1.3] - 2020-11-17

### Added

- Updated/Added strings in the lexicon 

### Fixed

- Fix a missing custom name in the purpose dropdown in the service edit window

## [1.1.2] - 2020-11-11

### Added

- Updated/Added strings in the lexicon 

## [1.1.1] - 2020-11-04

### Added

- Allow context/system settings tags in the service code

### Fixed

- Fix scss files in installed assets

## [1.1.0] - 2020-11-04

### Added

- Import/Export of services and purposes

## [1.0.1] - 2020-10-25

### Changed

- Update Klaro! to 0.6.18

## [1.0.0] - 2020-10-15

### Added

- Public release

## [0.9.0] - 2020-10-02

### Added

- Initial beta release
',
    'setup-options' => 'consentfriend-1.10.2-pl/setup-options.php',
    'requires' => 
    array (
      'php' => '>=7.3',
      'modx' => '>=2.8',
    ),
  ),
  'manifest-vehicles' => 
  array (
    0 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modNamespace',
      'guid' => 'd4029fdfc84d864d13ba70c323e30b8d',
      'native_key' => 'consentfriend',
      'filename' => 'modNamespace/4d731985ceccc3c0048a6ddf940615ca.vehicle',
      'namespace' => 'consentfriend',
    ),
    1 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOFileVehicle',
      'class' => 'xPDOFileVehicle',
      'guid' => 'c95413f0bdb66206bf5e91b28aeec1a5',
      'native_key' => NULL,
      'filename' => 'xPDOFileVehicle/565e0c2e42305d5face09a4a967f7b74.vehicle',
      'namespace' => 'consentfriend',
    ),
    2 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOScriptVehicle',
      'class' => 'xPDOScriptVehicle',
      'guid' => '38ec1d434a3d31c6ce26da161346c718',
      'native_key' => NULL,
      'filename' => 'xPDOScriptVehicle/e489394569718d855c140a70c84aefd3.vehicle',
      'namespace' => 'consentfriend',
    ),
    3 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modDashboardWidget',
      'guid' => 'e4014344e0e106253d0f91b503b4ba47',
      'native_key' => NULL,
      'filename' => 'modDashboardWidget/3c37354e9be0cff5982645a2b1edf3b8.vehicle',
      'namespace' => 'consentfriend',
    ),
    4 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => '37847dc0289a04ecbb766a74116c395e',
      'native_key' => 'consentfriend.debug',
      'filename' => 'modSystemSetting/ce8e3fb727624ce20db50759943a6fa2.vehicle',
      'namespace' => 'consentfriend',
    ),
    5 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => '76f653741f04ec43c2953bbc7704dc4c',
      'native_key' => 'consentfriend.use_contexts',
      'filename' => 'modSystemSetting/2987972eca5e4d16efc5c2cff236790e.vehicle',
      'namespace' => 'consentfriend',
    ),
    6 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => 'eb4bdb69dd6837fc90fc44c8995e5ec6',
      'native_key' => 'consentfriend.enabled_templates',
      'filename' => 'modSystemSetting/41879aa41911f58773d4934da84b641a.vehicle',
      'namespace' => 'consentfriend',
    ),
    7 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => '0db9e6727c0e7b5346e33ab0191df5b5',
      'native_key' => 'consentfriend.disabled_templates',
      'filename' => 'modSystemSetting/54952bd85d62c6da3890f0bd180e7b3c.vehicle',
      'namespace' => 'consentfriend',
    ),
    8 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => '91cef1c6811549ae0e3224a2022414be',
      'native_key' => 'consentfriend.cronjob_id',
      'filename' => 'modSystemSetting/ec542ecd30f15a87a405b8f06f307ad3.vehicle',
      'namespace' => 'consentfriend',
    ),
    9 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => 'f3e7ff5c68a7249ba5f4a78d0fabcb9c',
      'native_key' => 'consentfriend.use_cron',
      'filename' => 'modSystemSetting/92bf4fdf3a5e6dee32e553188dff5bfa.vehicle',
      'namespace' => 'consentfriend',
    ),
    10 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => 'a79b45f7e3a671eb3f1fe226e22feae1',
      'native_key' => 'consentfriend.css_url',
      'filename' => 'modSystemSetting/de07047e5456a015bf25639d48cd9304.vehicle',
      'namespace' => 'consentfriend',
    ),
    11 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => '0327b2fe4d45f4b4911638f6ee80d21e',
      'native_key' => 'consentfriend.js_url',
      'filename' => 'modSystemSetting/020ea8088e322f3db1cf112a85db48f4.vehicle',
      'namespace' => 'consentfriend',
    ),
    12 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => '30f51712ab357dd6fbb37400ec4d2a21',
      'native_key' => 'consentfriend.head_script',
      'filename' => 'modSystemSetting/6896ae5f7f4047b0bcd8d7127fc74f21.vehicle',
      'namespace' => 'consentfriend',
    ),
    13 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => '6a0247fd1e59b5a76379c456366316ab',
      'native_key' => 'consentfriend.privacy_policy_id',
      'filename' => 'modSystemSetting/920d7a1b7f4f58b5dafa9eb035fee44d.vehicle',
      'namespace' => 'consentfriend',
    ),
    14 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => '49eefa55db4885cfb38d718f423d08ed',
      'native_key' => 'consentfriend.theme',
      'filename' => 'modSystemSetting/33b884787e17651f222213a41e232aee.vehicle',
      'namespace' => 'consentfriend',
    ),
    15 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => '878bf0bfd859a05ce4e1021c541b2dbd',
      'native_key' => 'consentfriend.enable',
      'filename' => 'modSystemSetting/9a82cf713d511d472370bed3722dbcf4.vehicle',
      'namespace' => 'consentfriend',
    ),
    16 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => '13c3b2c2f67cf0ec9acb78300c09bc70',
      'native_key' => 'consentfriend.element_id',
      'filename' => 'modSystemSetting/71c7b32f456fe9f19bbab4c3f5df2148.vehicle',
      'namespace' => 'consentfriend',
    ),
    17 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => '4c44c72ecaaa26da493a9f1d6a28dd74',
      'native_key' => 'consentfriend.no_autoLoad',
      'filename' => 'modSystemSetting/f68934ab8af6f6da965bdda4fac373cf.vehicle',
      'namespace' => 'consentfriend',
    ),
    18 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => 'b05c03a02579e111d0b10ed29d235eb2',
      'native_key' => 'consentfriend.html_texts',
      'filename' => 'modSystemSetting/449e59d5b11858c0f326f42fadc79b5d.vehicle',
      'namespace' => 'consentfriend',
    ),
    19 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => 'df1b16b4fa456a970954aa0890213c4e',
      'native_key' => 'consentfriend.embedded',
      'filename' => 'modSystemSetting/312720692b66bb58f3282ddb76413606.vehicle',
      'namespace' => 'consentfriend',
    ),
    20 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => '265f1b3b583e2380763dcfc820e58775',
      'native_key' => 'consentfriend.group_by_purpose',
      'filename' => 'modSystemSetting/4d4c5e1ca02048047607d7411c769598.vehicle',
      'namespace' => 'consentfriend',
    ),
    21 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => '722d726b2fd6076f37d07fb37c8aaa2c',
      'native_key' => 'consentfriend.storage_method',
      'filename' => 'modSystemSetting/50cb9399d41a066b8d218cbf33296fbb.vehicle',
      'namespace' => 'consentfriend',
    ),
    22 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => 'c19331e20470b9c1d3d2b84c0a7d6058',
      'native_key' => 'consentfriend.default',
      'filename' => 'modSystemSetting/9bae0e2ec6c2f418b1f950867a4a7432.vehicle',
      'namespace' => 'consentfriend',
    ),
    23 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => 'a77ac2889e01013d52820763d8185344',
      'native_key' => 'consentfriend.must_consent',
      'filename' => 'modSystemSetting/434867396753a864e927e072c3671094.vehicle',
      'namespace' => 'consentfriend',
    ),
    24 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => '94107bfceec5c2c190922872180542c1',
      'native_key' => 'consentfriend.accept_all',
      'filename' => 'modSystemSetting/0d57e9df1fd8e93c22728586dd9a336d.vehicle',
      'namespace' => 'consentfriend',
    ),
    25 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => 'cad4a2e1d622f4c026f957b523c930ff',
      'native_key' => 'consentfriend.hide_decline_all',
      'filename' => 'modSystemSetting/82fad91619bedf36c39f6ccd961e270b.vehicle',
      'namespace' => 'consentfriend',
    ),
    26 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => 'd7b355db8accbab458fb8211f6871f77',
      'native_key' => 'consentfriend.hide_learn_more',
      'filename' => 'modSystemSetting/5dfd540f02d5458f5462ff72fbe09b2d.vehicle',
      'namespace' => 'consentfriend',
    ),
    27 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => '790f4fd0128dbb35444fbd07ce0e1a9c',
      'native_key' => 'consentfriend.hide_learn_more_required_only',
      'filename' => 'modSystemSetting/77a286ca5c575750e740e3fcbd214528.vehicle',
      'namespace' => 'consentfriend',
    ),
    28 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => 'c606e4715ed4c8f94249320df1fb4b3e',
      'native_key' => 'consentfriend.notice_as_modal',
      'filename' => 'modSystemSetting/ba6ca4d1b909e104dc7cd3aa9735cde8.vehicle',
      'namespace' => 'consentfriend',
    ),
    29 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => '6deb8aa8ed3a9dd2c13ade70ab17b904',
      'native_key' => 'consentfriend.hide_powered_by',
      'filename' => 'modSystemSetting/ed313f21c20d37295e71533e99b1a800.vehicle',
      'namespace' => 'consentfriend',
    ),
    30 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => '2ea2fb544441d5e76a4a7bcd54d1a321',
      'native_key' => 'consentfriend.cookie_name',
      'filename' => 'modSystemSetting/b8af50179a2d8236b81af6df782e108c.vehicle',
      'namespace' => 'consentfriend',
    ),
    31 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => 'c15b0f40271fc4e02b683899c648c48f',
      'native_key' => 'consentfriend.cookie_expires_after_days',
      'filename' => 'modSystemSetting/9e62556248282e152750bc7bb0e96668.vehicle',
      'namespace' => 'consentfriend',
    ),
    32 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => 'f099aa66941600af34304d4b6294fc77',
      'native_key' => 'consentfriend.cookie_domain',
      'filename' => 'modSystemSetting/712cf543cf685a4f939a4b827a6ef9d0.vehicle',
      'namespace' => 'consentfriend',
    ),
    33 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => 'c93d2587e4eae1d17f56f39a30ae4e16',
      'native_key' => 'consentfriend.log_usage',
      'filename' => 'modSystemSetting/1effc604c4c2faea5beddc0a68fbd571.vehicle',
      'namespace' => 'consentfriend',
    ),
    34 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => 'ae42bb0d33d250db824bd27a7541263a',
      'native_key' => 'consentfriend.mmdb_database',
      'filename' => 'modSystemSetting/012f33826f1304e09f0e63385249b9ed.vehicle',
      'namespace' => 'consentfriend',
    ),
    35 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => 'd982eb9764f5945e8874756881b51aa7',
      'native_key' => 'consentfriend.mmdb_refresh',
      'filename' => 'modSystemSetting/debd3da18e4d6addcf557c0f15439635.vehicle',
      'namespace' => 'consentfriend',
    ),
    36 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => '886efa1f18c5ec9c4c66a9a1ac0780fc',
      'native_key' => 'consentfriend.mmdb_account_id',
      'filename' => 'modSystemSetting/9f08e110e151c6e9fc8b941058dfb987.vehicle',
      'namespace' => 'consentfriend',
    ),
    37 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => '390d4e0110f75d346e1359f018067252',
      'native_key' => 'consentfriend.mmdb_license_key',
      'filename' => 'modSystemSetting/ebbb8091c840fa529fbe0fc84fc436ee.vehicle',
      'namespace' => 'consentfriend',
    ),
    38 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => '48325972a4e0d4170e9acb641a8142be',
      'native_key' => 'consentfriend.use_geoip',
      'filename' => 'modSystemSetting/2d8d7d2cc62a43b39c033775db31a40c.vehicle',
      'namespace' => 'consentfriend',
    ),
    39 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'encryptVehicle',
      'class' => 'modCategory',
      'guid' => '096bdc96e20bce5f8bd0332b13892ceb',
      'native_key' => NULL,
      'filename' => 'modCategory/e1b03d2c6be6b20aabbd9877da56049d.vehicle',
      'namespace' => 'consentfriend',
    ),
    40 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modMenu',
      'guid' => '3a48e3b93b47b4b4be1e287094f7fdcf',
      'native_key' => 'consentfriend.menu_home',
      'filename' => 'modMenu/b4d0e9a48bbc0d60bb37a0299aee7407.vehicle',
      'namespace' => 'consentfriend',
    ),
  ),
);