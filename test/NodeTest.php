<?php

namespace TomasKuba\VPTree\Test;

use PHPUnit\Framework\TestCase;
use TomasKuba\VPTree\Element;
use TomasKuba\VPTree\ElementInterface;
use TomasKuba\VPTree\Node;

class NodeTest extends TestCase {
    private $a;
    private $b;
    private $c;
    private $d;
    private $e;

    /** @var  array */
    private $els;

    /** @var  Node */
    private $node;

    private function findNearestAttributesBruteForce(ElementInterface $query, array $dataSet, $count = 1)
    {
        $smallestDistance = INF;
        $nearestElement = NULL;
        $cycles = 0;
        $nearestElsQueue = new \SplPriorityQueue;
        $nearestElements = [];

        foreach ($dataSet as $element) {
            $distance = $this->node->distance($query, $element);
            if ($distance < $smallestDistance) {
                $smallestDistance = $distance;
                $nearestElement = $element;
            }
            $priority = (1 / (1 + $distance));
            $nearestElsQueue->insert($element, $priority);
            $cycles++;
        }

        while ($count > 0 && $nearestElsQueue->count() > 0){
            $nearestElements[] = $nearestElsQueue->extract();
            $count--;
        }

        return new \ArrayObject([
            'distance' => $smallestDistance,
            'element' => $nearestElement,
            'elements' => $nearestElements,
            'cycles' => $cycles
            ]);
    }

    private function mockElement(array $coords)
    {
        return new Element($coords);
    }

    private function mockElements(){
        $arrayOfCoords = func_get_args();
        $elements = [];
        foreach ($arrayOfCoords as $coords) {
            $elements[] = $this->mockElement($coords);
        }
        return $elements;
    }

    protected function setUp(): void
    {
        $this->els = $this->mockElements(
            [1, 2, 3],
            [4, 5, 6],
            [7, 8, 9]
        );
        $this->node = new Node($this->els);

        $this->a = $this->mockElement([1, 1]);
        $this->b = $this->mockElement([2, 1]); // |AB| = 1
        $this->c = $this->mockElement([2, 3]); // |BC| = 2
        $this->d = $this->mockElement([5, 3]); // |CD| = 3
        $this->e = $this->mockElement([5, 7]); // |DE| = 4
    }

    public function testItIsInstantiableObject(): void
    {
        $this->assertEquals('object', gettype($this->node));
    }

    public function testItTakesAndReturnsElements(): void
    {
        $this->assertEquals($this->els, $this->node->getElements());
    }

    public function testItRandomlyPickAndReturnVantagePointFromElements(): void
    {
        $this->assertContains($this->node->getVantagePoint(), $this->els);
    }

    public function testItFindsMedianValueInUnsortedSet(): void
    {
        $this->assertEquals(7, $this->node->findMedian([3, 5, 9, 7, 22]));
        $this->assertEquals(8, $this->node->findMedian([3, 5, 9, 7, 22, 745]));
        $this->assertEquals(17.5, $this->node->findMedian([5, 15, 20, 25]));
    }

    public function testItCalculatesAndReturnAnyMuValue(): void
    {
        $this->assertNotEmpty($this->node->getMu());
        $this->assertNotEquals(0, $this->node->getMu());
    }

    public function testCalculateDistance(): void
    {
        $el1 = $this->mockElement([1, 2, 3, 4, 5]);
        $el2 = $this->mockElement([9, 8, 7, 6, 5]);

        $this->assertEquals(sqrt(120), $this->node->distance($el1, $el2));
        $this->assertEquals($this->node->distance($el1, $el2), $this->node->distance($el2, $el1));
        $this->assertNotEquals(0, $this->node->distance($el1, $el2));
    }

    public function testCalculateDistanceWithNamedDimensions(): void
    {
        $el1 = $this->mockElement(['x' => 3, 'y' => 2, 'z' => 1]);
        $el2 = $this->mockElement(['x' => 2, 'y' => 1, 'z' => 0]);

        $this->assertEquals($this->node->distance($el1, $el2), $this->node->distance($el2, $el1));
        $this->assertNotEquals(0, $this->node->distance($el1, $el2));
    }

    public function testItThrowsOnDistanceCalculationWhenDimensionsUnequal(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $el1 = $this->mockElement([1, 2, 3, 4, 5]);
        $el2 = $this->mockElement([9, 8, 7, 5]);

        $this->assertEquals($this->node->distance($el1, $el2), $this->node->distance($el2, $el1));
    }


    public function testItThrowsOnDistanceCalculationWhenNamedDimensionsUnequal(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $el1 = $this->mockElement(['z' => 3, 'y' => 2, 'x' => 1]);
        $el2 = $this->mockElement(['x' => 2, 'y' => 1, 'z' => 0]);

        $this->assertEquals($this->node->distance($el1, $el2), $this->node->distance($el2, $el1));
    }

    public function testItSetsAndReturnChildNodesFromElements(): void
    {
        $elsCount = count($this->els);
        $innerCount = $this->node->hasInnerChild() ? $this->node->getInnerChild()->getElementsCount() : 0;
        $outerCount = $this->node->hasOuterChild() ? $this->node->getOuterChild()->getElementsCount() : 0;

        $this->assertEquals($elsCount, 1 + $innerCount + $outerCount);
    }

    public function testItHandlesNonUniqueSetOfInitialElements(): void
    {
        $elsPlusDuplicates = $this->els;
        $elsPlusDuplicates[] = $this->els[1];
        $elsPlusDuplicates[] = $this->els[0];
        $node = new Node($elsPlusDuplicates);

        $this->assertNotEquals(count($elsPlusDuplicates), $node->getElementsCount());
        $this->assertNotEquals(count($this->els) + 2, $node->getElementsCount());
    }

    public function testItIsNumberingTreeLevels(): void
    {
        if (!is_null($this->node->getInnerChild())) {
            $childNode = $this->node->getInnerChild();
        } else {
            $childNode = $this->node->getOuterChild();
        }

        $this->assertEquals(0, $this->node->getLevel());
        $this->assertEquals(1, $childNode->getLevel());
    }

    public function testFindOneNearestElement(): void
    {
        $set = [$this->a, $this->b, $this->d, $this->e];
        $VPTree = new Node($set);

        $BFNearestEls = $this->findNearestAttributesBruteForce($this->c, $set);
        $VPNearest = $VPTree->findNearestOne($this->c);

        $this->assertEquals($this->b, $BFNearestEls['element']);
        $this->assertEquals($this->b, $VPNearest);
        $this->assertEquals(2, $BFNearestEls['distance']);
        $this->assertEquals(4, $BFNearestEls['cycles']);
    }

    public function testFindSeveralNearestElements(): void
    {
        $set = [$this->a, $this->b, $this->d, $this->c];
        $query = $this->e;
        $VPTree = new Node($set);
        $count = 30;

        $BFNearestEls = $this->findNearestAttributesBruteForce($query, $set, $count);
        $VPNearestEls = $VPTree->findNearest($query, $count);

        foreach ($BFNearestEls['elements'] as $BFElement){
            $this->assertContains($BFElement, $VPNearestEls);
        }
    }

    public function testCoincidentPointsKeepDistinctPayloads(): void
    {
        $points = [];
        foreach (range(1, 15) as $id) {
            $points[] = new Element([0, 0], [$id]);
        }
        $tree = new Node($points);
        $this->assertSame(7, $tree->getInnerChild()->getElementsCount());
        $this->assertSame(7, $tree->getOuterChild()->getElementsCount());
        $results = $tree->findNearest($points[0], 20);
        $this->assertCount(15, $results);
        foreach ($points as $point) {
            $this->assertContains($point, $results);
        }
    }

    public function testSearchSkipsDistantBranch(): void
    {
        $tree = new Node($this->mockElements([0], [1], [2], [30], [31]));
        $query = $tree->getVantagePoint();
        $this->assertSame($query, $tree->findNearestOne($query));
        $this->assertLessThan(5, $tree->getLastSearchCycles());
        $this->assertSame([], $tree->findNearest($query, 0));
    }

    public function testNearestDistancesMatchFullScanInOrder(): void
    {
        foreach ([1, 2, 5, 16] as $dimensions) {
            $points = [];
            foreach (range(0, 63) as $i) {
                $coordinates = [];
                foreach (range(1, $dimensions) as $j) {
                    $coordinates[] = (($i + 3) * $j * $j) % 71;
                }
                $points[] = new Element($coordinates);
            }
            $tree = new Node($points);
            foreach ([0, 19, 35, 68] as $value) {
                $query = new Element(array_fill(0, $dimensions, $value));
                $distance = function ($point) use ($tree, $query) {
                    return $tree->distance($query, $point);
                };
                $expected = array_map($distance, $points);
                sort($expected, SORT_NUMERIC);
                foreach ([1, 3, 10, 70] as $count) {
                    $actual = array_map($distance, $tree->findNearest($query, $count));
                    $this->assertSame(array_slice($expected, 0, $count), $actual);
                }
            }
        }
    }

    public function testEmptyTreeIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Node([]);
    }

    public function testSinglePointWithSparseKey(): void
    {
        $tree = new Node([42 => $this->a]);
        $this->assertSame(0, $tree->getLastSearchCycles());
        $this->assertSame([$this->a], $tree->findNearest($this->b, 3));
        $this->assertSame(1, $tree->getLastSearchCycles());
    }

    public function testDimensionKeysAreComparedStrictly(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->node->distance(new Element(['01' => 3]), new Element([1 => 3]));
    }
}
