# GetIdList

Version: 1.2.3-pl

Authors: Coroicor, jcdm, jonathanhaslett

A general purpose snippet to get a list of resource ids for MODX Revolution. A fork of GetIds. GetIdList is a drop-in replacement for GetIds.

Released under GNU Public License 2.0 https://opensource.org/licenses/GPL-2.0

Needs MODX 2.8.10 or newer, or MODX 3, and PHP 7.4 or newer.

## Usage

	[[!GetIds? &depth=`5` &ids=`8,-c10,12,3,c3` &sampleSize=`10` &invert=`1`]]

**depth** - (Opt) Integer value indicating depth to search for resources from each parent (defaults to the system setting `getids.depth`, which is 10)

**ids** - Comma-delimited list of resource ids serving as parents, child or resource (defaults to the current page)

ids as `[ [+| |-] [c| |p|s]integer ]` where:

`-` : exclude ids             

`+` or `''` : include ids (default)

`p` : parents resources                           

`c` : children resources

`s` : provide a subsample of children             

`''` : current resource

**sampleSize** - number of children to provide in a subsample of children (defaults to the system setting `getids.subsample_size`, which is 10)

**invert** - inverts the output so that instead of short listing the IDs it lists IDs to remove in long form. If there is only one ID to remove, or none, you get the normal list

## Examples

	&ids=`18, c18, -c21, 34`

This will include #18 and children of #18, exclude children of #21 but keep #34

	&ids=`p12, -p3, -1, 2`

This include all parents of #12, exclude parents of #3 but keep #2

	&ids=`c0, s18` &sampleSize=`5`

This will include all resources in the site, then remove all children of 18 and add
back 5 children of 18


## Note on subsampling


The way subsampling works is that it selects all child IDs and sorts them in numerical order. It always includes the first one and then evenly spaced ones after it. This makes
the results reliable in terms of always choosing the same resources when the same range is available.


**For example:** If there are 10 IDs numbered 1 to 10 and we ask for a subsample of 3, the results will reliably be
IDs 1,3,7.


**Important:** take care of the order of arguments. To be excluded the id should be already in the list
``` &ids=`18, 19, -19, 20` ``` => ``` '18,20' ``` but ``` &ids=`18, -19, 19, 20` ``` => ``` '18,19,20' ```.

## Building a package

GitHub Actions builds the package and tests it on MODX 2.8 and 3, on every pull request and every push to `master`. Download `package` from the run's page and unzip it to get the `.transport.zip`. To install it, upload that file in the MODX manager under Extras > Installer.

To build one by hand, with any MODX 2.8 site:

```
php _build/build.php /path/to/modx
```

The version number is in `_build/build.config.php`.
