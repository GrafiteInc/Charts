# Change Log - Grafite Charts
All notable changes to this project will be documented in this file.
This project adheres to [Semantic Versioning](http://semver.org/).
----

## [v3.2.2] - 2026-12-23

### Fix
- require patched phpunit releases

## [v3.2.1] - 2026-12-23

### Fix
- require patched pint and phpunit releases

## [v3.2.0] - 2026-12-08

### Fix
- add contextual escaping for rendered output
- escape API URL in chart script
- scope ChartAssets binding per request

### Performance
- stop runtime minification of chart assets

## [v3.1.1] - 2026-11-16

### Fix(chart)
- correct displayAxes property assignment

### Ci(php)
- test on PHP 8.4 and broaden PHPUnit versions

## [v3.1.0] - 2026-11-16

### Fix(chart)
- update Chart.js config and zoom plugin for v4 compatibility

## [v3.0.7] - 2026-06-29

### Fix
- typos and missing imports

### Feature
- performance enhancements

### Chore
- test updates
- test fix

## [v3.0.6] - 2026-04-14

### Chore
- doc blocks and return types

## [v3.0.5] - 2026-04-07

### Chore
- version updates

## [v3.0.4] - 2026-01-22

### Fix
- resolves issue with JS compression

### Chore
- updated readme

## [v3.0.3] - 2026-01-20

### Chore
- version bump
- update readme, and github

## [v3.0.2] - 2025-04-23

### Fixed
- Issues with global functions and event loading

## [v3.0.1] - 2025-01-16

### Changed
- Version bump

## [v3.0.0] - 2024-10-30

### Added
- New plugins injector

## [v2.8.2] - 2024-10-07

### Changed
- Bumped version number

## [v2.8.1] - 2024-08-20

### Fixed
- Couple issues with JS modularizing

## [v2.8.0] - 2024-08-19

### Changed
- Moved to JS modules

## [v2.7.1] - 2024-07-04

### Changed
- Bumped versions due to patch

## [v2.7.0] - 2024-03-12

### Added
- Support for Laravel 11

## [v2.6.1] - 2023-10-06

### Changed
- Updated version of ChartJS

## [v2.6.0] - 2023-09-29

### Added
- Ability to set Axes font sizes

## [v2.5.1] - 2023-05-29

### Added
- Nonce

## [v2.5.0] - 2023-02-27

### Changed
- Added Laravel 10 support

## [v2.4.2] - 2023-01-19

### Changed
- Upgraded to ChartJS 4.2

## [v2.4.1] - 2022-02-08

### Fixed
- Minor issue with L9 tests

## [v2.4.0] - 2022-02-08

### Added
- Compatibility with Laravel 9

## [v2.3.2] - 2022-01-26

### Changed
- Version to 3.7

### Fixed
- Issue with heights

## [v2.3.1] - 2022-01-18

### Fixed
- Issue with cdn

## [v2.3.0] - 2022-01-18

### Added
- New blade directives for nicer layouts

## [v2.2.1] - 2021-09-09

### Added
- Support for PHP8

## [v2.2.0] - 2021-08-17

### Added
- New point styling for datasets
- New caret spacing for cleaner UI

## [v2.1.0] - 2021-08-09

### Added
- Ability to handle click events in the chart

## [v2.0.1] - 2021-05-21

### Removed
- MapChart isnt ready for release

## [v2.0.0] - 2021-05-10

### Added
- Tooltip always on option

### Changed
- Removed __construct from charts - now use collectData or just pass the data in the constructor

### Fixed
- Issue with chart title

## [v1.0.1] - 2021-05-10

### Fixed
- Issue with pan on zoomed chart

## [v1.0.0] - 2021-05-08

### Added
- Zoom option
- Various Chart Classes with configs set

### Changed
- Moved to Chart 3.x

## [v0.5.2] - 2021-04-01

### Fixed
- Issue with disabling specific axes

## [v0.5.1] - 2020-11-15

### Fixed
- Issue with charts dataset

## [v0.5.0] - 2020-09-17

### Added
- Support for Laravel 8

## [v0.4.5] - 2020-07-29

### Fixed
- Issue with height being defined as pixels

## [v0.4.4] - 2020-07-29

### Fixed
- Issue with handler not loading for some charts

## [v0.4.3] - 2020-07-29

### Fixed
- Issue with reloading charts and sizing

## [v0.4.2] - 2020-07-17

### Fixed
- Issue with empty arrays for labels

## [v0.4.1] - 2020-06-18

### Fixed
- Issue with bar width

## [v0.4.0] - 2020-06-18

### Added
- Ability to override options
- Stub docblocks and options method

### Fixed
- Missing beginsAtZero for xAxes

## [v0.3.0] - 2020-06-18

### Fixed
- Missing component for API functionality

## [v0.2.0] - 2020-06-18

### Added
- CDN script link

## [v0.1.0] - 2020-06-18

### Added
- Initial build
