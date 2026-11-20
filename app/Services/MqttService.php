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
     * Create new connection for publishing (short-lived)
     */
    protected function connectForPublish()
    {
        try {
            $client = new MqttClient($this->broker, $this->port, $this->clientId . '_pub_' . uniqid());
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
     * Create connection for subscribing (long-lived)
     */
    protected function connectForSubscribe()
    {
        try {
            if ($this->client && $this->client->isConnected()) {
                return $this->client;
            }
            
            $this->client = new MqttClient($this->broker, $this->port, $this->clientId . '_sub');
            $connectionSettings = (new ConnectionSettings())
                ->setConnectTimeout(60)
                ->setUseTls(false)
                ->setKeepAliveInterval(60); // Longer keep alive for subscriber
            $this->client->connect($connectionSettings, true);
            Log::info('MQTT Subscriber connection established');
            return $this->client;
        } catch (\Exception $e) {
            Log::error('MQTT Subscriber connection failed: ' . $e->getMessage());
            return null;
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
        $client = $this->connectForSubscribe();
        
        if (!$client) {
            Log::error('Cannot subscribe: MQTT connection failed');
            return;
        }
        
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
                    $client = $this->connectForSubscribe();
                    if ($client) {
                        $client->subscribe($topic, $callback, 0);
                    }
                }
            }
        } catch (\Exception $e) {
            Log::error('MQTT Subscribe error: ' . $e->getMessage());
        }
    }
    
    /**
     * Subscribe to multiple topics with different handlers
     */
    public function subscribeMultipleWithHandlers(array $topics, array $handlers)
    {
        $client = $this->connectForSubscribe();
        
        if (!$client) {
            Log::error('Cannot subscribe: MQTT connection failed');
            return;
        }
        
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
                    // Reconnect
                    sleep(2);
                    $client = $this->connectForSubscribe();
                    if ($client) {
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
                        $lastPing = time();
                    } else {
                        sleep(5);
                    }
                }
            }
        } catch (\Exception $e) {
            Log::error('MQTT Subscribe error: ' . $e->getMessage());
        }
    }
    
    /**
     * Subscribe to multiple topics dynamically using a topic generator callback
     */
    public function subscribeDynamicWithHandlers(callable $topicsGenerator, array $handlers, int $checkIntervalSeconds = 5)
    {
        $client = $this->connectForSubscribe();
        
        if (!$client) {
            Log::error('Cannot subscribe: MQTT connection failed');
            return;
        }
        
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
                    sleep(2);
                    $client = $this->connectForSubscribe();
                    if ($client) {
                        $subscribedTopics = [];
                        $lastDbCheck = 0;
                    } else {
                        sleep(5);
                    }
                }
            }
        } catch (\Exception $e) {
            Log::error('MQTT Dynamic Subscribe error: ' . $e->getMessage());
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