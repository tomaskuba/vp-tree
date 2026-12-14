# VP-tree

A PHP implementation of a vantage-point tree for exact k-nearest-neighbor
search using Euclidean distance in n dimensions.

## When to use a VP-tree

Build the tree once and query it repeatedly when you need the closest
matches in a mostly static collection. For example, you can:

- Find the nearest sensors on a factory floor using coordinates in meters.
- Match a machine's current readings to similar historical measurements.
- Find products with similar dimensions using length, width and height.

Choose scales carefully. If you combine temperature and pressure, a feature
with a larger numeric range can dominate the distance. Apply the same
scaling to stored points and queries.

The tree skips branches that cannot contain a closer match. For small
collections or high-dimensional data, a linear scan can be faster.

## Example

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use TomasKuba\VPTree\Element;
use TomasKuba\VPTree\Node;

$tree = new Node([
    new Element([1, 1]),
    new Element([2, 1]),
    new Element([5, 3]),
    new Element([5, 7]),
]);

$query = new Element([2, 3]);
$nearest = $tree->findNearestOne($query);
print_r($nearest->getCoordinates());

$neighbors = $tree->findNearest($query, 2);
```

The closest point is `[2, 1]`, followed by `[1, 1]`. Results are sorted by
distance. Ties may appear in any order.

Build the tree from a nonempty array. Use the same numeric dimensions
with identical keys in the same order for every point and query.
Rebuild the tree after changing coordinates. Equal elements are deduplicated.
Points with identical coordinates and different payloads are retained.

## Requirements and tests

The library targets PHP 8.6 and has no runtime dependencies beyond PHP.
Run these commands from the repository root to install PHPUnit and run the tests.

```sh
composer install
composer test
```
