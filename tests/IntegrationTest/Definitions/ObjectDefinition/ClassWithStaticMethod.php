<?php

declare(strict_types=1);

namespace DI\Test\IntegrationTest\Definitions\ObjectDefinition;

class ClassWithStaticMethod
{
    public static $staticItems = [];
    public $items = [];

    public static function addStatic($item)
    {
        self::$staticItems[] = $item;
    }

    public function add($item)
    {
        $this->items[] = $item;
    }
}
