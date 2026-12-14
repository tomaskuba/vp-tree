<?php


namespace TomasKuba\VPTree;


class Node
{

    /** @var int */
    private $level;

    /** @var  array */
    private $elements = [];

    /** @var  ElementInterface */
    private $vp;

    /** @var  mixed */
    private $mu;

    /** @var  Node */
    private $innerChild;

    /** @var  Node */
    private $outerChild;

    /** @var  int */
    private $lastSearchCycles = 0;

    public function __construct(array $elements, $level = 0)
    {
        $this->level = $level;
        $this->elements = array_values($level == 0 ? array_unique($elements, SORT_REGULAR) : $elements);
        if (!$this->elements) {
            throw new \InvalidArgumentException('Cannot build a tree without elements');
        }

        $remaining = $this->elements;
        $index = array_rand($remaining);
        $this->vp = $remaining[$index];
        unset($remaining[$index]);
        if (!$remaining) {
            $this->mu = 0.0;
            return;
        }

        $distances = [];
        foreach ($remaining as $key => $element) {
            $distances[$key] = $this->distance($this->vp, $element);
        }
        asort($distances, SORT_NUMERIC);
        $this->mu = $this->sortedMedian(array_values($distances));
        $ordered = [];
        foreach ($distances as $key => $distance) {
            $ordered[] = $remaining[$key];
        }

        $split = intdiv(count($ordered) + 1, 2);
        $this->innerChild = new self(array_slice($ordered, 0, $split), $level + 1);
        if ($split < count($ordered)) {
            $this->outerChild = new self(array_slice($ordered, $split), $level + 1);
        }
    }

    public function distance(ElementInterface $a, ElementInterface $b)
    {
        $aCoordinates = $a->getCoordinates();
        $bCoordinates = $b->getCoordinates();

        if (array_keys($aCoordinates) !== array_keys($bCoordinates)) {
            throw new \InvalidArgumentException('Unequal elements\' dimensions');
        }

        $sum = 0;
        foreach ($aCoordinates as $dimension => $value) {
            $diff = abs($bCoordinates[$dimension] - $aCoordinates[$dimension]);
            $sum += pow($diff, 2);
        }
        $distance = sqrt($sum);

        return $distance;
    }

    public function findMedian(array $set)
    {
        if (!$set) {
            throw new \InvalidArgumentException('Cannot calculate an empty median');
        }
        sort($set, SORT_NUMERIC);
        return $this->sortedMedian($set);
    }

    private function sortedMedian(array $values)
    {
        $middle = intdiv(count($values), 2);
        if (count($values) % 2) {
            return $values[$middle];
        }
        $low = $values[$middle - 1];
        return $low + ($values[$middle] - $low) / 2;
    }

    public function findNearestOne(ElementInterface $query)
    {
        return $this->findNearest($query, 1)[0];
    }

    public function findNearest(ElementInterface $query, $count)
    {
        $this->lastSearchCycles = 0;
        $count = (int) $count;
        if ($count <= 0) {
            return [];
        }

        $best = new \SplPriorityQueue();
        $best->setExtractFlags(\SplPriorityQueue::EXTR_BOTH);
        $this->search($query, $count, $best, $this->lastSearchCycles);

        $result = [];
        while (!$best->isEmpty()) {
            $result[] = $best->extract()['data'];
        }
        return array_reverse($result);
    }

    private function search(ElementInterface $query, $count, \SplPriorityQueue $best, &$cycles)
    {
        $cycles++;
        $distance = $this->distance($query, $this->vp);
        if ($best->count() < $count || $distance < $best->top()['priority']) {
            $best->insert($this->vp, $distance);
            if ($best->count() > $count) {
                $best->extract();
            }
        }

        $inside = $distance <= $this->mu;
        $near = $inside ? $this->innerChild : $this->outerChild;
        $far = $inside ? $this->outerChild : $this->innerChild;
        if ($near) {
            $near->search($query, $count, $best, $cycles);
        }

        $radius = $best->count() < $count ? INF : $best->top()['priority'];
        if ($far && abs($distance - $this->mu) <= $radius) {
            $far->search($query, $count, $best, $cycles);
        }
    }

    public function getLevel()
    {
        return $this->level;
    }

    public function getVantagePoint()
    {
        return $this->vp;
    }

    public function getMu()
    {
        return $this->mu;
    }

    public function hasInnerChild()
    {
        return !is_null($this->innerChild);
    }

    public function getInnerChild()
    {
        return $this->innerChild;
    }

    public function hasOuterChild()
    {
        return !is_null($this->outerChild);
    }

    public function getOuterChild()
    {
        return $this->outerChild;
    }

    public function getLastSearchCycles()
    {
        return $this->lastSearchCycles;
    }

    public function getElements()
    {
        return $this->elements;
    }

    public function getElement()
    {
        return $this->vp;
    }

    public function getElementsCount()
    {
        return count($this->elements);
    }

    public function isLeaf()
    {
        return ($this->getElementsCount() == 1);
    }

    public function isBranch()
    {
        return !$this->isLeaf();
    }
}
