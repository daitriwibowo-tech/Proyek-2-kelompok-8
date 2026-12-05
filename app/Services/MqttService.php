<?php

namespace App\Services;

use PhpMqtt\Client\MqttClient;
use PhpMqtt\Client\ConnectionSettings;
use Illuminate\Support\Facades\Log;

class MqttService
{
    protected $client;
    protected $broker;
    protected $port;
    protected $clientId;
    protected $isSubscriberMode = false;
    
    public function __construct()
    {
        $this->broker = env('MQTT_BROKER', 'broker.hivemq.com');
        $this->port = env('MQTT_PORT', 1883);
        $this->clientId = env('MQTT_CLIENT_ID', 'laravel_' . uniqid());
    }
    
    /**
     * Resolve broker hostname to IPv4 to avoid broken IPv6 routes on Windows.
     */
    protected function resolveBrokerHost(): string
    {
        if (filter_var($this->broker, FILTER_VALIDATE_IP)) {
            return $this->broker;
        }

        $ipv4 = gethostbyname($this->broker);
        return $ipv4 ?: $this->broker;
    }

    /**
     * Create new connection for publishing (short-lived)
     */
    protected function connectForPublish()
    {
        try {
            $host = $this->resolveBrokerHost();
            $client = new MqttClient($host, $this->port, $this->clientId . '_pub_' . uniqid(), MqttClient::MQTT_3_1_1);
            $connectionSettings = (new ConnectionSettings())
                ->setConnectTimeout(60)
                ->setUseTls(false)
                ->setKeepAliveInterval(10); // Short keep alive for publish
            $client->connect($connectionSettings, true);
            Log::debug('MQTT Publish connection established');
            return $client;
        } catch (\Exception $e) {
            Log::error('MQTT Publish connection failed: ' . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Output a message to the CLI terminal when running in console mode.
     */
    protected function writeCli(string $message, bool $isError = false): void
    {
        if (PHP_SAPI !== 'cli') {
            return;
        }

        $stream = $isError ? STDERR : STDOUT;
        fwrite($stream, '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL);
    }

    /**
     * Create connection for subscribing (long-lived)
     */
    protected function connectForSubscribe(bool $forceReconnect = false)
    {
        try {
            if ($forceReconnect && $this->client) {
                try {
                    $this->client->disconnect();
                } catch (\Throwable $e) {
                    // Ignore disconnect error on broken socket
                }
                $this->client = null;
            }

            if ($this->client && $this->client->isConnected()) {
                return $this->client;
            }
            
            $host = $this->resolveBrokerHost();
            $subClientId = $this->clientId . '_sub_' . substr(uniqid(), -6);
            $this->client = new MqttClient($host, $this->port, $subClientId, MqttClient::MQTT_3_1_1);
            $connectionSettings = (new ConnectionSettings())
                ->setConnectTimeout(60)
                ->setUseTls(false)
                ->setKeepAliveInterval(60); // Longer keep alive for subscriber
            $this->client->connect($connectionSettings, true);
            Log::info('MQTT Subscriber connection established');
            $this->writeCli("MQTT connected to {$this->broker} ({$host}):{$this->port}");
            return $this->client;
        } catch (\Exception $e) {
            $this->client = null;
            $prev = $e->getPrevious() ? ' | Cause: ' . $e->getPrevious()->getMessage() : '';
            $errorMessage = "MQTT Subscriber connection failed ({$this->broker}:{$this->port}): " . $e->getMessage() . $prev;
            Log::error($errorMessage);
            $this->writeCli($errorMessage, true);
            return null;
        }
    }

    /**
     * Keep retrying MQTT subscriber connection until it succeeds.
     */
    protected function connectForSubscribeWithRetry(int $retryDelaySeconds = 5, bool $forceReconnect = false)
    {
        while (true) {
            $client = $this->connectForSubscribe($forceReconnect);
            if ($client) {
                return $client;
            }

            $this->writeCli("Retrying MQTT connection to {$this->broker}:{$this->port} in {$retryDelaySeconds}s...", true);
            sleep($retryDelaySeconds);
        }
    }
    
    /**
     * Publish message (uses separate connection)
     */
    public function publish($topic, $message, $qos = 0, $retain = false)
    {
        $client = null;
        try {
            // Create new connection for publishing
            $client = $this->connectForPublish();
            
            if (!$client) {
                Log::error('Cannot publish: MQTT connection failed');
                return false;
            }
            
            $payload = is_array($message) ? json_encode($message) : $message;
            $client->publish($topic, $payload, $qos, $retain);
            Log::info("MQTT Published to {$topic} (retain: " . ($retain ? 'true' : 'false') . ")");
            
            // Disconnect after publish
            $client->disconnect();
            return true;
            
        } catch (\Exception $e) {
            Log::error('MQTT Publish error: ' . $e->getMessage());
            return false;
        } finally {
            if ($client && $client->isConnected()) {
                $client->disconnect();
            }
        }
    }

    /**
     * Clear retained message from a topic by publishing an empty payload with retain=true
     */
    public function clearRetainedMessage($topic)
    {
        return $this->publish($topic, '', 0, true);
    }
    
    /**
     * Perform garbage collection, flush query log, and check memory/runtime thresholds.
     */
    protected function performLoopMaintenance(int $startTime, int $maxRuntimeSeconds = 3600, int $maxMemoryMb = 128): void
    {
        if (class_exists(\Illuminate\Support\Facades\DB::class)) {
            try {
                \Illuminate\Support\Facades\DB::flushQueryLog();
            } catch (\Throwable $e) {
                // Ignore DB error during maintenance check
            }
        }

        gc_collect_cycles();

        $elapsed = time() - $startTime;
        $memoryUsed = memory_get_usage(true);

        if ($elapsed >= $maxRuntimeSeconds || $memoryUsed >= ($maxMemoryMb * 1024 * 1024)) {
            Log::info("MQTT listener reached runtime/memory threshold. Auto-restarting gracefully...", [
                'elapsed_seconds' => $elapsed,
                'max_runtime' => $maxRuntimeSeconds,
                'memory_used_mb' => round($memoryUsed / 1024 / 1024, 2),
                'max_memory_mb' => $maxMemoryMb,
            ]);

            $this->disconnect();
            exit(0);
        }
    }

    /**
     * Subscribe to topics (long-lived connection)
     */
    public function subscribe($topic, $callback)
    {
        $client = $this->connectForSubscribeWithRetry();
        
        $startTime = time();

        try {
            $client->subscribe($topic, $callback, 0);
            Log::info("MQTT Subscribed to topic: {$topic}");
            
            while (true) {
                $client->loop(true);
                $this->performLoopMaintenance($startTime);
                usleep(100000);
                
                // Check connection status
                if (!$client->isConnected()) {
                    Log::warning('MQTT connection lost, reconnecting...');
                    $this->writeCli('MQTT connection lost, reconnecting...', true);
                    $client = $this->connectForSubscribeWithRetry(5, true);
                    $client->subscribe($topic, $callback, 0);
                }
            }
        } catch (\Exception $e) {
            Log::error('MQTT Subscribe error: ' . $e->getMessage());
            $this->writeCli('MQTT Subscribe error: ' . $e->getMessage(), true);
        }
    }
    
    /**
     * Subscribe to multiple topics with different handlers
     */
    public function subscribeMultipleWithHandlers(array $topics, array $handlers)
    {
        $client = $this->connectForSubscribeWithRetry();
        
        $startTime = time();

        try {
            // Subscribe to all topics with their respective handlers
            foreach ($topics as $topic => $handlerKey) {
                $handler = $handlers[$handlerKey] ?? null;
                
                if (!$handler) {
                    Log::warning("No handler found for topic: {$topic}");
                    continue;
                }
                
                $client->subscribe($topic, function ($topic, $message) use ($handler) {
                    $handler($topic, $message);
                }, 0);
                
                Log::info("MQTT Subscribed to topic: {$topic}");
            }
            
            // Keep connection alive with reconnection logic
            while (true) {
                try {
                    $client->loop(true);
                    $this->performLoopMaintenance($startTime);
                    
                    usleep(100000);
                    
                    // Check connection status
                    if (!$client->isConnected()) {
                        Log::warning('MQTT connection lost, reconnecting...');
                        throw new \Exception('Connection lost');
                    }
                    
                } catch (\Exception $e) {
                    Log::warning('MQTT connection issue: ' . $e->getMessage());
                    $this->writeCli('MQTT connection issue: ' . $e->getMessage(), true);
                    // Reconnect
                    sleep(2);
                    $client = $this->connectForSubscribeWithRetry(5, true);
                    // Re-subscribe
                    foreach ($topics as $topic => $handlerKey) {
                        $handler = $handlers[$handlerKey] ?? null;
                        if ($handler) {
                            $client->subscribe($topic, function ($topic, $message) use ($handler) {
                                $handler($topic, $message);
                            }, 0);
                            Log::info("MQTT Re-subscribed to topic: {$topic}");
                        }
                    }
                }
            }
        } catch (\Exception $e) {
            Log::error('MQTT Subscribe error: ' . $e->getMessage());
            $this->writeCli('MQTT Subscribe error: ' . $e->getMessage(), true);
        }
    }
    
    /**
     * Subscribe to multiple topics dynamically using a topic generator callback
     */
    public function subscribeDynamicWithHandlers(callable $topicsGenerator, array $handlers, int $checkIntervalSeconds = 5)
    {
        $client = $this->connectForSubscribeWithRetry();
        
        $subscribedTopics = [];
        $startTime = time();

        try {
            $lastDbCheck = 0;
            
            while (true) {
                try {
                    $this->performLoopMaintenance($startTime);

                    // Periodically check and update subscriptions
                    if (time() - $lastDbCheck >= $checkIntervalSeconds) {
                        $lastDbCheck = time();
                        
                        $targetTopics = $topicsGenerator();
                        
                        // 1. Unsubscribe from topics that are no longer needed
                        foreach ($subscribedTopics as $topic => $handlerKey) {
                            if (!isset($targetTopics[$topic])) {
                                try {
                                    $client->unsubscribe($topic);
                                    Log::info("MQTT Unsubscribed from topic: {$topic}");
                                } catch (\Exception $ue) {
                                    Log::warning("Failed to unsubscribe from topic {$topic}: " . $ue->getMessage());
                                }
                                unset($subscribedTopics[$topic]);
                            }
                        }
                        
                        // 2. Subscribe to new topics
                        foreach ($targetTopics as $topic => $handlerKey) {
                            if (!isset($subscribedTopics[$topic])) {
                                $handler = $handlers[$handlerKey] ?? null;
                                if ($handler) {
                                    $client->subscribe($topic, function ($topic, $message) use ($handler) {
                                        $handler($topic, $message);
                                    }, 0);
                                    $subscribedTopics[$topic] = $handlerKey;
                                    Log::info("MQTT Subscribed to topic: {$topic}");
                                } else {
                                    Log::warning("No handler found for topic: {$topic}");
                                }
                            }
                        }
                    }
                    
                    $client->loopOnce(0.05, false);
                    
                    usleep(100000);
                    
                    // Check connection status
                    if (!$client->isConnected()) {
                        Log::warning('MQTT connection lost, reconnecting...');
                        throw new \Exception('Connection lost');
                    }
                    
                } catch (\Exception $e) {
                    Log::warning('MQTT connection issue: ' . $e->getMessage());
                    $this->writeCli('MQTT connection issue: ' . $e->getMessage(), true);
                    sleep(2);
                    $client = $this->connectForSubscribeWithRetry(5, true);
                    $subscribedTopics = [];
                    $lastDbCheck = 0;
                }
            }
        } catch (\Exception $e) {
            Log::error('MQTT Dynamic Subscribe error: ' . $e->getMessage());
            $this->writeCli('MQTT Dynamic Subscribe error: ' . $e->getMessage(), true);
        }
    }
    
    /**
     * Alias for publish (kept for backward compatibility)
     */
    public function publishKeepAlive($topic, $message, $qos = 0)
    {
        // Just use regular publish since we create new connection each time
        return $this->publish($topic, $message, $qos);
    }
    
    public function disconnect()
    {
        if ($this->client && $this->client->isConnected()) {
            $this->client->disconnect();
            Log::info('MQTT Disconnected');
        }
    }
    
    public function __destruct()
    {
        $this->disconnect();
    }
}