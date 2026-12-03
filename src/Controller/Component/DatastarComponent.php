<?php
declare(strict_types=1);

namespace App\Controller\Component;

use Cake\Controller\Component;
use Cake\Http\CallbackStream;
use Cake\Http\Response;

/**
 * Small, dependency-free bridge between CakePHP controllers and Datastar.
 *
 * - signals():        read the signals Datastar sent with the request
 * - patchElements():  build a `datastar-patch-elements` SSE event
 * - patchSignals():   build a `datastar-patch-signals` SSE event
 * - respond():        send one or more events in a normal (short) response
 * - stream():         keep the connection open and push events as they happen
 */
class DatastarComponent extends Component
{
    /**
     * Is this request coming from a Datastar action (@get, @post, ...)?
     */
    public function isDatastar(): bool
    {
        return $this->getController()->getRequest()->getHeaderLine('Datastar-Request') === 'true';
    }

    /**
     * Datastar sends signals as a `datastar` query parameter on GET requests
     * and as a JSON body on everything else (parsed by BodyParserMiddleware).
     *
     * @return array<string, mixed>
     */
    public function signals(): array
    {
        $request = $this->getController()->getRequest();
        if ($request->is('get')) {
            $raw = (string)$request->getQuery('datastar', '');
            $decoded = $raw === '' ? [] : json_decode($raw, true);

            return is_array($decoded) ? $decoded : [];
        }

        $data = $request->getData();

        return is_array($data) ? $data : [];
    }

    /**
     * Render an element (templates/element/...) to a string.
     *
     * @param array<string, mixed> $data
     */
    public function element(string $name, array $data = []): string
    {
        return $this->getController()->createView()->element($name, $data);
    }

    /**
     * @param array{selector?: string, mode?: string, useViewTransition?: bool} $options
     */
    public function patchElements(string $html, array $options = []): string
    {
        $lines = [];
        if (isset($options['selector'])) {
            $lines[] = 'selector ' . $options['selector'];
        }
        if (isset($options['mode'])) {
            $lines[] = 'mode ' . $options['mode'];
        }
        if (!empty($options['useViewTransition'])) {
            $lines[] = 'useViewTransition true';
        }
        $html = trim($html);
        if ($html !== '') {
            foreach (preg_split('/\r\n|\r|\n/', $html) ?: [] as $line) {
                $lines[] = 'elements ' . $line;
            }
        }

        return $this->event('datastar-patch-elements', $lines);
    }

    /**
     * @param array<string, mixed> $signals
     */
    public function patchSignals(array $signals, bool $onlyIfMissing = false): string
    {
        $lines = [];
        if ($onlyIfMissing) {
            $lines[] = 'onlyIfMissing true';
        }
        $lines[] = 'signals ' . json_encode($signals, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);

        return $this->event('datastar-patch-signals', $lines);
    }

    /**
     * Send a handful of events and close the connection.
     */
    public function respond(string ...$events): Response
    {
        return $this->sseResponse()->withStringBody(implode('', $events));
    }

    /**
     * Keep the connection open. The callback receives a `$send(string $event)`
     * function that writes and flushes one event immediately.
     *
     * @param callable(callable(string): void): void $producer
     */
    public function stream(callable $producer): Response
    {
        // Don't hold the session lock while streaming: other requests
        // from the same user would block until the stream ends.
        $this->getController()->getRequest()->getSession()->close();

        $body = new CallbackStream(function () use ($producer): void {
            while (ob_get_level() > 0) {
                ob_end_flush();
            }
            $send = function (string $event): void {
                echo $event;
                flush();
            };
            $producer($send);
        });

        return $this->sseResponse()->withBody($body);
    }

    /**
     * @param array<string> $dataLines
     */
    protected function event(string $type, array $dataLines): string
    {
        $out = "event: {$type}\n";
        foreach ($dataLines as $line) {
            $out .= "data: {$line}\n";
        }

        return $out . "\n";
    }

    /**
     * Base response with the headers an SSE stream needs.
     *
     * @return \Cake\Http\Response
     */
    protected function sseResponse(): Response
    {
        return $this->getController()->getResponse()
            ->withType('text/event-stream')
            ->withHeader('Cache-Control', 'no-cache')
            ->withHeader('X-Accel-Buffering', 'no'); // tell nginx not to buffer
    }
}
