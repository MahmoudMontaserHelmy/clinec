<?php

namespace App\Console\Commands;

use App\Services\NotificationService;
use App\Services\RealtimeBroadcaster;
use Illuminate\Console\Command;
use Ratchet\ConnectionInterface;
use Ratchet\Http\HttpServer;
use Ratchet\MessageComponentInterface;
use Ratchet\Server\IoServer;
use Ratchet\WebSocket\WsServer;
use React\EventLoop\Factory as LoopFactory;
use React\Socket\SocketServer;

/**
 * Pure-PHP Ratchet + ReactPHP WebSocket server with Room routing, internal /emit HTTP endpoint, and escalation timer.
 */
class ClinicWebSocketServer extends Command
{
    protected $signature = 'clinic:ws-serve';
    protected $description = 'Start the Clinic real-time WebSocket server and nurse escalation timer';

    public function handle(NotificationService $notificationService)
    {
        $host = config('clinic.ws.host', '127.0.0.1');
        $wsPort = (int) config('clinic.ws.port', 8080);
        $internalPort = (int) config('clinic.ws.internal_port', 8081);
        $secret = (string) config('clinic.ws.internal_secret', '');

        $loop = LoopFactory::create();
        $hub = new ClinicRoomHub();

        $wsSocket = new SocketServer("0.0.0.0:{$wsPort}", [], $loop);
        new IoServer(
            new HttpServer(new WsServer($hub)),
            $wsSocket,
            $loop
        );

        // Internal HTTP listener for Laravel to emit events into WebSocket rooms.
        $internalSocket = new SocketServer("{$host}:{$internalPort}", [], $loop);
        $internalSocket->on('connection', function ($conn) use ($hub, $secret) {
            $buffer = '';
            $conn->on('data', function ($chunk) use (&$buffer, $conn, $hub, $secret) {
                $buffer .= $chunk;
                if (strpos($buffer, "\r\n\r\n") === false) {
                    return;
                }

                [$rawHeaders, $body] = explode("\r\n\r\n", $buffer, 2);
                $contentLength = 0;
                $providedSecret = '';

                foreach (explode("\r\n", $rawHeaders) as $line) {
                    if (stripos($line, 'Content-Length:') === 0) {
                        $contentLength = (int) trim(substr($line, 15));
                    } elseif (stripos($line, 'X-WS-Secret:') === 0) {
                        $providedSecret = trim(substr($line, 12));
                    }
                }

                if (strlen($body) < $contentLength) {
                    return;
                }

                if (!hash_equals($secret, $providedSecret)) {
                    $conn->end("HTTP/1.1 403 Forbidden\r\nContent-Length: 9\r\n\r\nForbidden");
                    return;
                }

                $decoded = json_decode(substr($body, 0, $contentLength), true);
                if (is_array($decoded) && !empty($decoded['rooms']) && !empty($decoded['event'])) {
                    $hub->broadcastToRooms(
                        $decoded['rooms'],
                        $decoded['event'],
                        $decoded['payload'] ?? []
                    );
                }

                $conn->end("HTTP/1.1 200 OK\r\nContent-Length: 2\r\n\r\nOK");
            });
        });

        // Check pending nurse escalations every 5 seconds automatically.
        $loop->addPeriodicTimer(5, function () use ($notificationService) {
            try {
                $notificationService->processPendingEscalations();
            } catch (\Throwable $e) {
                $this->error('Escalation check error: ' . $e->getMessage());
            }
        });

        $this->info("Clinic WebSocket Server listening on ws://0.0.0.0:{$wsPort}");
        $this->info("Internal emit listener on http://{$host}:{$internalPort}/emit");
        $this->info('Nurse escalation timer active (every 5s)');

        $loop->run();

        return 0;
    }
}

class ClinicRoomHub implements MessageComponentInterface
{
    /** @var \SplObjectStorage */
    private $clients;

    /** @var array<string, array<int, ConnectionInterface>> */
    private $rooms = [];

    public function __construct()
    {
        $this->clients = new \SplObjectStorage();
    }

    public function onOpen(ConnectionInterface $conn)
    {
        $query = $conn->httpRequest->getUri()->getQuery();
        parse_str($query, $params);
        $claims = isset($params['token']) ? RealtimeBroadcaster::verifyClientToken((string) $params['token']) : null;

        if (!$claims) {
            $conn->send(json_encode(['event' => 'auth.failed', 'payload' => ['message' => 'Unauthorized']]));
            $conn->close();
            return;
        }

        $this->clients->attach($conn, $claims);
        foreach ($claims['rooms'] as $room) {
            $this->rooms[$room][$conn->resourceId] = $conn;
        }

        $conn->send(json_encode([
            'event' => 'connected',
            'payload' => ['rooms' => $claims['rooms']],
        ], JSON_UNESCAPED_UNICODE));
    }

    public function onMessage(ConnectionInterface $from, $msg)
    {
        $data = json_decode($msg, true);
        if (is_array($data) && ($data['event'] ?? '') === 'ping') {
            $from->send(json_encode(['event' => 'pong']));
        }
    }

    public function onClose(ConnectionInterface $conn)
    {
        if ($this->clients->contains($conn)) {
            $claims = $this->clients[$conn];
            foreach ($claims['rooms'] ?? [] as $room) {
                unset($this->rooms[$room][$conn->resourceId]);
            }
            $this->clients->detach($conn);
        }
    }

    public function onError(ConnectionInterface $conn, \Exception $e)
    {
        $conn->close();
    }

    public function broadcastToRooms(array $targetRooms, string $event, array $payload): void
    {
        $sentIds = [];
        $frame = json_encode([
            'event' => $event,
            'payload' => $payload,
        ], JSON_UNESCAPED_UNICODE);

        foreach ($targetRooms as $room) {
            if (empty($this->rooms[$room])) {
                continue;
            }
            foreach ($this->rooms[$room] as $connId => $conn) {
                if (isset($sentIds[$connId])) {
                    continue;
                }
                $sentIds[$connId] = true;
                $conn->send($frame);
            }
        }
    }
}
