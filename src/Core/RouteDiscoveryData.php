<?php

namespace GCWorld\Routing\Core;

/**
 * Class RouteDiscoveryData.
 */
class RouteDiscoveryData
{
    protected string $pattern;
    protected array $handler;
    protected array $matches;

    /**
     * @param string $pattern
     * @param array  $handler
     * @param array  $matches
     */
    public function __construct(string $pattern, array $handler, array $matches = [])
    {
        $this->pattern = $pattern;
        $this->handler = $handler;
        $this->matches = $matches;
    }

    /**
     * @return string
     */
    public function getPattern(): string
    {
        return $this->pattern;
    }

    /**
     * @return array
     */
    public function getHandler(): array
    {
        return $this->handler;
    }

    /**
     * @return array
     */
    public function getMatches(): array
    {
        return $this->matches;
    }

    public function getRouteName(): ?string
    {
        return $this->handler['name'] ?? null;
    }

    public function getRouteNameClean(): ?string
    {
        $name = $this->getRouteName();
        if ($name === null) {
            return null;
        }

        $parts = explode('_', $name);
        if (is_numeric(end($parts))) {
            array_pop($parts);
        }

        return implode('_', $parts);
    }

    public function getHandlerClass(): ?string
    {
        return is_string($this->handler['class'] ?? null) ? $this->handler['class'] : null;
    }

    /**
     * Positional arguments passed to the handler, including configured extras.
     */
    public function getArguments(): array
    {
        $pre  = $this->handler['preArgs'] ?? [];
        $post = $this->handler['postArgs'] ?? [];

        return array_merge(
            is_array($pre) ? array_values($pre) : [],
            $this->matches,
            is_array($post) ? array_values($post) : []
        );
    }
}
