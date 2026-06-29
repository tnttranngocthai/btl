<?php
/**
 * RouteRegistry
 *
 * Không phải router trung tâm. File này chỉ giúp backend có một bản đồ định tuyến
 * để biết endpoint file nào tương ứng resource/controller nào.
 */
class RouteRegistry
{
    private $routes = [];

    public function __construct(array $routes)
    {
        $this->routes = $routes;
    }

    public function all()
    {
        return $this->routes;
    }

    public function findByRequestUri($requestUri)
    {
        $path = parse_url((string)$requestUri, PHP_URL_PATH);
        foreach ($this->routes as $route) {
            $endpoint = $route['endpoint'] ?? '';
            if ($endpoint !== '' && substr($path, -strlen($endpoint)) === $endpoint) {
                return $route;
            }
        }
        return null;
    }
}
