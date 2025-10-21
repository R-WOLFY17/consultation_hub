<?php
require_once 'db_connect.php';

class WebSocketServer {
    private $clients = [];
    private $server;

    public function __construct($address = '0.0.0.0', $port = 8080) {
        $this->server = stream_socket_server("tcp://$address:$port", $errno, $errstr);
        
        if (!$this->server) {
            die("Error: $errstr ($errno)");
        }
        
        echo "WebSocket server running on $address:$port\n";
    }

    public function run() {
        $sockets = [$this->server];
        
        while (true) {
            $read = $sockets;
            $write = $except = null;
            
            if (stream_select($read, $write, $except, 0)) {
                foreach ($read as $socket) {
                    if ($socket === $this->server) {
                        $this->acceptConnection($socket, $sockets);
                    } else {
                        $this->handleMessage($socket, $sockets);
                    }
                }
            }
        }
    }

    private function acceptConnection($server, &$sockets) {
        $client = stream_socket_accept($server);
        $sockets[] = $client;
        
        // Perform WebSocket handshake
        $headers = fread($client, 1024);
        if (preg_match('/Sec-WebSocket-Key: (.*)\r\n/', $headers, $matches)) {
            $key = base64_encode(pack('H*', sha1($matches[1] . '258EAFA5-E914-47DA-95CA-C5AB0DC85B11')));
            $response = "HTTP/1.1 101 Switching Protocols\r\n";
            $response .= "Upgrade: websocket\r\n";
            $response .= "Connection: Upgrade\r\n";
            $response .= "Sec-WebSocket-Accept: $key\r\n\r\n";
            fwrite($client, $response);
        }
        
        $this->clients[(int)$client] = [
            'socket' => $client,
            'user_id' => null,
            'role' => null
        ];
    }

    private function handleMessage($client, &$sockets) {
        $data = fread($client, 1024);
        
        if ($data === false || feof($client)) {
            $this->disconnectClient($client, $sockets);
            return;
        }
        
        $decoded = $this->decodeWebSocket($data);
        if ($decoded) {
            $message = json_decode($decoded, true);
            if ($message) {
                $this->processMessage($client, $message);
            }
        }
    }

    private function processMessage($client, $message) {
        global $pdo;
        
        switch ($message['type']) {
            case 'auth':
                $this->clients[(int)$client]['user_id'] = $message['user_id'];
                $this->clients[(int)$client]['role'] = $message['role'];
                break;
                
            case 'chat_message':
                $this->handleChatMessage($client, $message);
                break;
                
            case 'consultation_status':
                $this->broadcastConsultationStatus($message);
                break;
                
            case 'new_material':
                $this->notifyNewMaterial($message);
                break;
        }
    }

    private function handleChatMessage($client, $message) {
        global $pdo;
        
        // Save message to database
        $stmt = $pdo->prepare("
            INSERT INTO messages (conversation_id, sender_id, message) 
            VALUES (?, ?, ?)
        ");
        $stmt->execute([
            $message['conversation_id'],
            $message['sender_id'],
            $message['message']
        ]);
        
        // Update conversation last message
        $stmt = $pdo->prepare("
            UPDATE conversations 
            SET last_message = ?, last_message_at = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$message['message'], $message['conversation_id']]);
        
        // Get conversation details
        $stmt = $pdo->prepare("
            SELECT c.student_id, c.lecturer_id 
            FROM conversations c 
            WHERE c.id = ?
        ");
        $stmt->execute([$message['conversation_id']]);
        $conversation = $stmt->fetch();
        
        // Broadcast to both users
        $recipient_id = ($message['sender_role'] === 'student') ? 
            $conversation['lecturer_id'] : $conversation['student_id'];
        
        $this->sendToUser($recipient_id, [
            'type' => 'chat_message',
            'conversation_id' => $message['conversation_id'],
            'message' => $message['message'],
            'sender_id' => $message['sender_id'],
            'sender_role' => $message['sender_role']
        ]);
    }

    private function broadcastConsultationStatus($message) {
        $this->broadcastToRole('student', [
            'type' => 'consultation_status',
            'lecturer_id' => $message['lecturer_id'],
            'status' => $message['status']
        ]);
    }

    private function notifyNewMaterial($message) {
        $this->broadcastToRole('student', [
            'type' => 'new_material',
            'material' => $message['material'],
            'lecturer_name' => $message['lecturer_name']
        ]);
    }

    private function sendToUser($user_id, $data) {
        foreach ($this->clients as $client) {
            if ($client['user_id'] == $user_id) {
                $this->send($client['socket'], $data);
            }
        }
    }

    private function broadcastToRole($role, $data) {
        foreach ($this->clients as $client) {
            if ($client['role'] === $role) {
                $this->send($client['socket'], $data);
            }
        }
    }

    private function send($client, $data) {
        $encoded = $this->encodeWebSocket(json_encode($data));
        fwrite($client, $encoded);
    }

    private function decodeWebSocket($data) {
        $length = ord($data[1]) & 127;
        $mask = null;
        $payload = null;
        
        if ($length === 126) {
            $mask = substr($data, 4, 4);
            $payload = substr($data, 8);
        } elseif ($length === 127) {
            $mask = substr($data, 10, 4);
            $payload = substr($data, 14);
        } else {
            $mask = substr($data, 2, 4);
            $payload = substr($data, 6);
        }
        
        $decoded = '';
        for ($i = 0; $i < strlen($payload); $i++) {
            $decoded .= $payload[$i] ^ $mask[$i % 4];
        }
        
        return $decoded;
    }

    private function encodeWebSocket($data) {
        $b1 = 0x80 | (0x1 & 0x0f);
        $length = strlen($data);
        
        if ($length <= 125) {
            $header = pack('CC', $b1, $length);
        } elseif ($length <= 65535) {
            $header = pack('CCn', $b1, 126, $length);
        } else {
            $header = pack('CCNN', $b1, 127, 0, $length);
        }
        
        return $header . $data;
    }

    private function disconnectClient($client, &$sockets) {
        $key = array_search($client, $sockets);
        if ($key !== false) {
            unset($sockets[$key]);
        }
        unset($this->clients[(int)$client]);
        fclose($client);
    }
}

// Start server
$server = new WebSocketServer('localhost', 8080);
$server->run();
?>