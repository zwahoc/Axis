<?php
namespace App\Helpers\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
class Route {
    public string $path;
    public string $method;

    public function __construct(string $path, string $method = 'GET') {
        $this->path = trim($path, '/');
        $this->method = strtoupper($method);
    }
}