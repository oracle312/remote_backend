<?php
// websocket_server.php - WebSocket 서버
// SSH로 서버에 접속해서 실행: php websocket_server.php

require __DIR__ . '/vendor/autoload.php';

use Ratchet\Server\IoServer;
use Ratchet\Http\HttpServer;
use Ratchet\WebSocket\WsServer;
use Ratchet\MessageComponentInterface;
use Ratchet\ConnectionInterface;

class RemoteControlServer implements MessageComponentInterface {
    protected $clients;
    protected $sessions;
    protected $connections;
    private $db;
    
    public function __construct() {
        $this->clients = new \SplObjectStorage;
        $this->sessions = [];
        $this->connections = [];
        
        // 데이터베이스 연결
        $this->db = new mysqli('dio-system.com', 'diosystem', 'dio0660^^', 'diosystem');
        $this->db->set_charset("utf8");
        
        if ($this->db->connect_error) {
            echo "DB 연결 실패: {$this->db->connect_error}\n";
        } else {
            echo "DB 연결 성공\n";
        }
    }
    
    public function onOpen(ConnectionInterface $conn) {
        $this->clients->attach($conn);
        $conn->resourceId = uniqid();
        
        echo "새 연결: {$conn->resourceId}\n";
        
        // 연결 확인 메시지
        $conn->send(json_encode([
            'type' => 'connected',
            'id' => $conn->resourceId,
            'message' => '원격제어 서버에 연결되었습니다.'
        ]));
    }
    
    public function onMessage(ConnectionInterface $from, $msg) {
        $data = json_decode($msg, true);
        
        if (!$data || !isset($data['type'])) {
            return;
        }
        
        echo "메시지 수신 [{$from->resourceId}]: {$data['type']}\n";
        
        switch ($data['type']) {
            case 'register_agent':
                $this->registerAgent($from, $data);
                break;
                
            case 'register_client':  // ← Client가 보내는 메시지
            case 'connect_client':   // ← 둘 다 처리!
                $this->connectClient($from, $data);
                break;
                
            case 'screen_data':
                $this->relayScreenData($from, $data);
                break;
                
            case 'mouse_event':
                $this->relayMouseEvent($from, $data);
                break;
                
            case 'keyboard_event':
                $this->relayKeyboardEvent($from, $data);
                break;
                
            case 'chat_message':
                $this->relayChatMessage($from, $data);
                break;
                
            case 'file_transfer':
                $this->handleFileTransfer($from, $data);
                break;
                
            case 'system_command':
                $this->relaySystemCommand($from, $data);
                break;
                
            case 'disconnect':
                $this->handleDisconnect($from, $data);
                break;
                
            case 'heartbeat':
                $this->handleHeartbeat($from);
                break;
                
            default:
                echo "알 수 없는 메시지 타입: {$data['type']}\n";
        }
    }
    
    public function onClose(ConnectionInterface $conn) {
        echo "연결 종료: {$conn->resourceId}\n";
        
        // 세션 정리
        foreach ($this->sessions as $authCode => $session) {
            if ($session['agent_conn'] === $conn) {
                // 상담원이 종료됨
                $this->endSession($authCode);
                
                // 연결된 모든 고객에게 알림
                foreach ($session['clients'] as $clientConn) {
                    $clientConn->send(json_encode([
                        'type' => 'agent_disconnected',
                        'message' => '상담원과의 연결이 종료되었습니다.'
                    ]));
                }
                
                unset($this->sessions[$authCode]);
            } else {
                // 고객이 종료됨
                foreach ($session['clients'] as $key => $clientConn) {
                    if ($clientConn === $conn) {
                        unset($this->sessions[$authCode]['clients'][$key]);
                        
                        // 상담원에게 알림
                        $session['agent_conn']->send(json_encode([
                            'type' => 'client_disconnected',
                            'client_id' => $conn->resourceId
                        ]));
                        
                        // DB 업데이트
                        $this->updateClientDisconnect($conn->resourceId);
                    }
                }
            }
        }
        
        $this->clients->detach($conn);
    }
    
    public function onError(ConnectionInterface $conn, \Exception $e) {
        echo "에러 발생: {$e->getMessage()}\n";
        $conn->close();
    }
    
    /**
     * 상담원 등록
     */
    private function registerAgent($conn, $data) {
        $agentName = $data['agent_name'] ?? 'Unknown';
        $agentId = $data['agent_id'] ?? uniqid();
        
        echo "상담원 등록 시작: {$agentName}\n";
        
        // 6자리 인증번호 생성
        $authCode = $this->generateAuthCode();
        
        echo "인증번호 생성: {$authCode}\n";
        
        // 세션 생성
        $this->sessions[$authCode] = [
            'auth_code' => $authCode,
            'agent_id' => $agentId,
            'agent_name' => $agentName,
            'agent_conn' => $conn,
            'clients' => [],
            'created_at' => time()
        ];
        
        // DB에 저장
        try {
            $stmt = $this->db->prepare("INSERT INTO remote_sessions (auth_code, agent_id, agent_name, created_at, status) VALUES (?, ?, ?, NOW(), 'active')");
            $stmt->bind_param("sss", $authCode, $agentId, $agentName);
            $stmt->execute();
            $sessionId = $this->db->insert_id;
            
            $this->sessions[$authCode]['session_id'] = $sessionId;
            echo "DB 저장 완료: session_id={$sessionId}\n";
        } catch (Exception $e) {
            echo "DB 저장 오류 (무시): {$e->getMessage()}\n";
            $this->sessions[$authCode]['session_id'] = time();
        }
        
        $sessionId = $this->sessions[$authCode]['session_id'];
        
        // 상담원에게 인증번호 전송
        $conn->send(json_encode([
            'type' => 'auth_code',
            'auth_code' => $authCode,
            'session_id' => $sessionId
        ]));
        
        echo "✅ 상담원 등록 완료: {$agentName} - 인증번호: {$authCode}\n";
    }
    
    /**
     * 고객 연결
     */
    private function connectClient($conn, $data) {
        $authCode = $data['auth_code'] ?? '';
        $clientName = $data['client_name'] ?? 'Unknown';
        $clientInfo = $data['client_info'] ?? '';
        
        echo "클라이언트 연결 시도: {$clientName} (인증번호: {$authCode})\n";
        
        if (!isset($this->sessions[$authCode])) {
            echo "❌ 잘못된 인증번호: {$authCode}\n";
            $conn->send(json_encode([
                'type' => 'error',
                'message' => '유효하지 않은 인증번호입니다.'
            ]));
            return;
        }
        
        $session = &$this->sessions[$authCode];
        
        // 최대 연결 수 체크 (3명)
        if (count($session['clients']) >= 3) {
            echo "❌ 최대 연결 수 초과\n";
            $conn->send(json_encode([
                'type' => 'error',
                'message' => '최대 연결 수를 초과했습니다.'
            ]));
            return;
        }
        
        // 고객 추가
        $clientId = $conn->resourceId;
        $session['clients'][$clientId] = $conn;
        
        echo "✅ 클라이언트 추가: {$clientName} → 세션 {$authCode}\n";
        
        // DB에 연결 정보 저장
        try {
            $stmt = $this->db->prepare("INSERT INTO remote_connections (session_id, client_name, client_ip, client_info, connected_at) VALUES (?, ?, ?, ?, NOW())");
            $clientIp = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
            $stmt->bind_param("isss", $session['session_id'], $clientName, $clientIp, $clientInfo);
            $stmt->execute();
            $connectionId = $this->db->insert_id;
            
            $this->connections[$conn->resourceId] = $connectionId;
            echo "DB 저장 완료: connection_id={$connectionId}\n";
        } catch (Exception $e) {
            echo "DB 저장 오류 (무시): {$e->getMessage()}\n";
        }
        
        // 고객에게 연결 성공 알림
        $conn->send(json_encode([
            'type' => 'client_registered',  // Client가 기대하는 메시지
            'client_id' => $clientId,
            'auth_code' => $authCode,
            'agent_name' => $session['agent_name']
        ]));
        
        echo "클라이언트에게 등록 확인 전송\n";
        
        // 상담원에게 고객 연결 알림
        $session['agent_conn']->send(json_encode([
            'type' => 'client_connected',
            'client' => [
                'id' => $clientId,
                'name' => $clientName,
                'info' => $clientInfo,
                'connected_at' => date('Y-m-d H:i:s')
            ]
        ]));
        
        echo "✅ Agent에게 클라이언트 연결 알림 전송\n";
    }
    
    /**
     * 화면 데이터 중계
     */
    private function relayScreenData($from, $data) {
        $targetId = $data['target_id'] ?? null;
        $screenData = $data['screen_data'] ?? '';
        
        // 세션 찾기
        foreach ($this->sessions as $session) {
            // 고객 -> 상담원
            if (isset($session['clients'][$from->resourceId])) {
                $session['agent_conn']->send(json_encode([
                    'type' => 'screen_data',
                    'client_id' => $from->resourceId,
                    'data' => $screenData,
                    'timestamp' => time()
                ]));
                break;
            }
            // 상담원 -> 고객 (화면 공유)
            if ($session['agent_conn'] === $from && $targetId) {
                if (isset($session['clients'][$targetId])) {
                    $session['clients'][$targetId]->send(json_encode([
                        'type' => 'screen_data',
                        'data' => $screenData
                    ]));
                }
            }
        }
    }
    
    /**
     * 마우스 이벤트 중계
     */
    private function relayMouseEvent($from, $data) {
        $targetId = $data['target_id'] ?? null;
        
        foreach ($this->sessions as $session) {
            if ($session['agent_conn'] === $from && $targetId) {
                if (isset($session['clients'][$targetId])) {
                    $session['clients'][$targetId]->send(json_encode([
                        'type' => 'mouse_event',
                        'event' => $data['event']
                    ]));
                }
                break;
            }
        }
    }
    
    /**
     * 키보드 이벤트 중계
     */
    private function relayKeyboardEvent($from, $data) {
        $targetId = $data['target_id'] ?? null;
        
        foreach ($this->sessions as $session) {
            if ($session['agent_conn'] === $from && $targetId) {
                if (isset($session['clients'][$targetId])) {
                    $session['clients'][$targetId]->send(json_encode([
                        'type' => 'keyboard_event',
                        'event' => $data['event']
                    ]));
                }
                break;
            }
        }
    }
    
    /**
     * 채팅 메시지 중계
     */
    private function relayChatMessage($from, $data) {
        $targetId = $data['target_id'] ?? null;
        $message = $data['message'] ?? '';
        $sender = $data['sender'] ?? 'Unknown';
        
        foreach ($this->sessions as $session) {
            // 상담원 -> 고객
            if ($session['agent_conn'] === $from && $targetId) {
                if (isset($session['clients'][$targetId])) {
                    $session['clients'][$targetId]->send(json_encode([
                        'type' => 'chat_message',
                        'message' => $message,
                        'sender' => $sender,
                        'timestamp' => time()
                    ]));
                }
            }
            // 고객 -> 상담원
            else if (isset($session['clients'][$from->resourceId])) {
                $session['agent_conn']->send(json_encode([
                    'type' => 'chat_message',
                    'client_id' => $from->resourceId,
                    'message' => $message,
                    'sender' => $sender,
                    'timestamp' => time()
                ]));
            }
        }
    }
    
    /**
     * 파일 전송 처리
     */
    private function handleFileTransfer($from, $data) {
        $targetId = $data['target_id'] ?? null;
        $action = $data['action'] ?? '';
        
        foreach ($this->sessions as $session) {
            if ($action == 'init') {
                // 파일 전송 시작
                $fileInfo = [
                    'name' => $data['file_name'],
                    'size' => $data['file_size'],
                    'type' => $data['file_type']
                ];
                
                if ($session['agent_conn'] === $from && $targetId) {
                    if (isset($session['clients'][$targetId])) {
                        $session['clients'][$targetId]->send(json_encode([
                            'type' => 'file_transfer_init',
                            'file_info' => $fileInfo
                        ]));
                    }
                }
            } else if ($action == 'chunk') {
                // 파일 청크 전송
                if ($session['agent_conn'] === $from && $targetId) {
                    if (isset($session['clients'][$targetId])) {
                        $session['clients'][$targetId]->send(json_encode([
                            'type' => 'file_chunk',
                            'chunk' => $data['chunk'],
                            'index' => $data['index'],
                            'total' => $data['total']
                        ]));
                    }
                }
            }
        }
    }
    
    /**
     * 시스템 명령 중계
     */
    private function relaySystemCommand($from, $data) {
        $targetId = $data['target_id'] ?? null;
        $command = $data['command'] ?? '';
        
        foreach ($this->sessions as $session) {
            if ($session['agent_conn'] === $from && $targetId) {
                if (isset($session['clients'][$targetId])) {
                    $session['clients'][$targetId]->send(json_encode([
                        'type' => 'system_command',
                        'command' => $command,
                        'params' => $data['params'] ?? []
                    ]));
                    
                    // 로그 저장
                    $this->saveLog($session['session_id'], 'system_command', "명령 실행: {$command}");
                }
                break;
            }
        }
    }
    
    /**
     * Heartbeat 처리
     */
    private function handleHeartbeat($from) {
        $from->send(json_encode([
            'type' => 'heartbeat_ack',
            'timestamp' => time()
        ]));
    }
    
    /**
     * 연결 종료 처리
     */
    private function handleDisconnect($from, $data) {
        // 정리 작업
        $this->onClose($from);
    }
    
    /**
     * 세션 종료
     */
    private function endSession($authCode) {
        if (isset($this->sessions[$authCode])) {
            $sessionId = $this->sessions[$authCode]['session_id'];
            
            try {
                $stmt = $this->db->prepare("UPDATE remote_sessions SET status = 'ended', ended_at = NOW() WHERE id = ?");
                $stmt->bind_param("i", $sessionId);
                $stmt->execute();
                
                $this->saveLog($sessionId, 'session_ended', '세션 종료');
            } catch (Exception $e) {
                echo "세션 종료 DB 업데이트 오류: {$e->getMessage()}\n";
            }
        }
    }
    
    /**
     * 고객 연결 종료 업데이트
     */
    private function updateClientDisconnect($resourceId) {
        if (isset($this->connections[$resourceId])) {
            $connectionId = $this->connections[$resourceId];
            
            try {
                $stmt = $this->db->prepare("UPDATE remote_connections SET disconnected_at = NOW() WHERE id = ?");
                $stmt->bind_param("i", $connectionId);
                $stmt->execute();
            } catch (Exception $e) {
                echo "연결 종료 DB 업데이트 오류: {$e->getMessage()}\n";
            }
            
            unset($this->connections[$resourceId]);
        }
    }
    
    /**
     * 로그 저장
     */
    private function saveLog($sessionId, $action, $details) {
        try {
            $stmt = $this->db->prepare("INSERT INTO remote_logs (session_id, action, details, created_at) VALUES (?, ?, ?, NOW())");
            $stmt->bind_param("iss", $sessionId, $action, $details);
            $stmt->execute();
        } catch (Exception $e) {
            echo "로그 저장 오류: {$e->getMessage()}\n";
        }
    }
    
    /**
     * 6자리 인증번호 생성
     */
    private function generateAuthCode() {
        do {
            $code = str_pad(mt_rand(0, 999999), 6, '0', STR_PAD_LEFT);
        } while (isset($this->sessions[$code]));
        
        return $code;
    }
}

// WebSocket 서버 시작
echo "========================================\n";
echo "  DIO-SYSTEM Remote Control\n";
echo "  WebSocket Server\n";
echo "========================================\n";
echo "Starting WebSocket server...\n";
echo "Server will run on port 8080\n";
echo "Press Ctrl+C to stop the server\n";
echo "========================================\n";

$server = IoServer::factory(
    new HttpServer(
        new WsServer(
            new RemoteControlServer()
        )
    ),
    8080  // WebSocket 포트
);

echo "WebSocket 서버가 포트 8080에서 시작되었습니다.\n";
echo "remote.dio-system.com:8080 으로 접속 가능합니다.\n";

$server->run();