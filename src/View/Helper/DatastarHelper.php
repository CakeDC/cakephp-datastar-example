<?php
declare(strict_types=1);

namespace App\View\Helper;

use Cake\Routing\Router;
use Cake\View\Helper;

/**
 * Builds Datastar action expressions from CakePHP routes, adding the
 * CSRF token header to every non-GET request.
 *
 *   <button data-on:click="<?= $this->Datastar->post(['action' => 'add']) ?>">
 */
class DatastarHelper extends Helper
{
    /**
     * @param array|string $url Route array or URL.
     * @return string HTML-escaped @get() expression
     */
    public function get(array|string $url): string
    {
        return $this->action('get', $url);
    }

    /**
     * @param array|string $url Route array or URL.
     * @return string HTML-escaped @post() expression
     */
    public function post(array|string $url): string
    {
        return $this->action('post', $url);
    }

    /**
     * @param array|string $url Route array or URL.
     * @return string HTML-escaped @put() expression
     */
    public function put(array|string $url): string
    {
        return $this->action('put', $url);
    }

    /**
     * @param array|string $url Route array or URL.
     * @return string HTML-escaped @patch() expression
     */
    public function patch(array|string $url): string
    {
        return $this->action('patch', $url);
    }

    /**
     * @param array|string $url Route array or URL.
     * @return string HTML-escaped @delete() expression
     */
    public function delete(array|string $url): string
    {
        return $this->action('delete', $url);
    }

    /**
     * Returns the expression already HTML-escaped, ready for an attribute.
     */
    protected function action(string $method, array|string $url): string
    {
        $flags = JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES;
        $expr = sprintf('@%s(%s', $method, json_encode(Router::url($url), $flags));
        if ($method !== 'get') {
            $token = (string)$this->getView()->getRequest()->getAttribute('csrfToken');
            $expr .= sprintf(', {headers: {"X-CSRF-Token": %s}}', json_encode($token, $flags));
        }

        return h($expr . ')');
    }
}
