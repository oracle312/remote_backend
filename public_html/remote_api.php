<?php
// remote_api.php - 원격제어 API 엔드포인트
// remote.dio-system.com 에 배치

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// 데이터베이스 연결
$db_host = 'dio-system.com';
$db_user = 'diosystem';
$db_pass = 'dio0660^^';
$db_name = 'diosystem';

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
$conn->set_charset("utf8");

if ($conn->connect_error) {
    die(json_encode(['error' => 'Database connection failed']));
}

// 라우팅
$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'create_session':
        createSession();
        break;
        
    case 'validate_auth':
        validateAuthCode();
        break;
        
    case 'get_session':
        getSessionInfo();
        break;
        
    case 'update_session':
        updateSession();
        break;
        
    case 'client_connect':
        clientConnect();
        break;
        
    case 'client_disconnect':
        clientDisconnect();
        break;
        
    case 'save_log':
        saveLog();
        break;
        
    case 'get_active_sessions':
        getActiveSessions();
        break;
        
    case 'generate_client':
        generateClientDownload();
        break;
        
    default:
        echo json_encode(['error' => 'Invalid action']);
}

/**
 * 새 세션 생성 및 인증번호 발급
 */
function createSession() {
    global $conn;
    
    $agent_id = $_POST['agent_id'] ?? '';
    $agent_name = $_POST['agent_name'] ?? '';
    
    // 6자리 인증번호 생성
    $auth_code = generateAuthCode();
    
    // 중복 체크
    while (isAuthCodeExists($auth_code)) {
        $auth_code = generateAuthCode();
    }
    
    // 세션 저장
    $stmt = $conn->prepare("INSERT INTO remote_sessions (auth_code, agent_id, agent_name, created_at, status) VALUES (?, ?, ?, NOW(), 'active')");
    $stmt->bind_param("sss", $auth_code, $agent_id, $agent_name);
    
    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'auth_code' => $auth_code,
            'session_id' => $conn->insert_id
        ]);
    } else {
        echo json_encode(['error' => 'Failed to create session']);
    }
}

/**
 * 인증번호 검증
 */
function validateAuthCode() {
    global $conn;
    
    $auth_code = $_GET['code'] ?? $_POST['code'] ?? '';
    
    $stmt = $conn->prepare("SELECT * FROM remote_sessions WHERE auth_code = ? AND status = 'active'");
    $stmt->bind_param("s", $auth_code);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $session = $result->fetch_assoc();
        echo json_encode([
            'valid' => true,
            'session' => $session
        ]);
    } else {
        echo json_encode([
            'valid' => false,
            'message' => '유효하지 않은 인증번호입니다.'
        ]);
    }
}

/**
 * 세션 정보 조회
 */
function getSessionInfo() {
    global $conn;
    
    $auth_code = $_GET['code'] ?? '';
    
    $stmt = $conn->prepare("
        SELECT s.*, 
               COUNT(c.id) as client_count,
               GROUP_CONCAT(c.client_name) as connected_clients
        FROM remote_sessions s
        LEFT JOIN remote_connections c ON s.id = c.session_id AND c.disconnected_at IS NULL
        WHERE s.auth_code = ?
        GROUP BY s.id
    ");
    $stmt->bind_param("s", $auth_code);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        echo json_encode($result->fetch_assoc());
    } else {
        echo json_encode(['error' => 'Session not found']);
    }
}

/**
 * 세션 상태 업데이트
 */
function updateSession() {
    global $conn;
    
    $auth_code = $_POST['auth_code'] ?? '';
    $status = $_POST['status'] ?? '';
    
    if ($status == 'ended') {
        $stmt = $conn->prepare("UPDATE remote_sessions SET status = 'ended', ended_at = NOW() WHERE auth_code = ?");
    } else {
        $stmt = $conn->prepare("UPDATE remote_sessions SET status = ? WHERE auth_code = ?");
        $stmt->bind_param("ss", $status, $auth_code);
        return;
    }
    
    $stmt->bind_param("s", $auth_code);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['error' => 'Failed to update session']);
    }
}

/**
 * 고객 연결
 */
function clientConnect() {
    global $conn;
    
    $auth_code = $_POST['auth_code'] ?? '';
    $client_name = $_POST['client_name'] ?? 'Unknown';
    $client_ip = $_SERVER['REMOTE_ADDR'];
    $client_info = $_POST['client_info'] ?? '';
    
    // 세션 ID 조회
    $stmt = $conn->prepare("SELECT id FROM remote_sessions WHERE auth_code = ? AND status = 'active'");
    $stmt->bind_param("s", $auth_code);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $session = $result->fetch_assoc();
        $session_id = $session['id'];
        
        // 연결 정보 저장
        $stmt = $conn->prepare("INSERT INTO remote_connections (session_id, client_name, client_ip, client_info, connected_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->bind_param("isss", $session_id, $client_name, $client_ip, $client_info);
        
        if ($stmt->execute()) {
            echo json_encode([
                'success' => true,
                'connection_id' => $conn->insert_id
            ]);
            
            // 로그 저장
            saveActionLog($session_id, 'client_connected', "고객 연결: $client_name ($client_ip)");
        } else {
            echo json_encode(['error' => 'Failed to save connection']);
        }
    } else {
        echo json_encode(['error' => 'Invalid session']);
    }
}

/**
 * 고객 연결 해제
 */
function clientDisconnect() {
    global $conn;
    
    $connection_id = $_POST['connection_id'] ?? 0;
    
    $stmt = $conn->prepare("UPDATE remote_connections SET disconnected_at = NOW() WHERE id = ?");
    $stmt->bind_param("i", $connection_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['error' => 'Failed to disconnect']);
    }
}

/**
 * 활성 세션 목록 조회
 */
function getActiveSessions() {
    global $conn;
    
    $stmt = $conn->prepare("
        SELECT s.*, COUNT(c.id) as active_clients
        FROM remote_sessions s
        LEFT JOIN remote_connections c ON s.id = c.session_id AND c.disconnected_at IS NULL
        WHERE s.status = 'active'
        GROUP BY s.id
        ORDER BY s.created_at DESC
    ");
    $stmt->execute();
    $result = $stmt->get_result();
    
    $sessions = [];
    while ($row = $result->fetch_assoc()) {
        $sessions[] = $row;
    }
    
    echo json_encode($sessions);
}

/**
 * 로그 저장
 */
function saveLog() {
    global $conn;
    
    $session_id = $_POST['session_id'] ?? 0;
    $action = $_POST['action'] ?? '';
    $details = $_POST['details'] ?? '';
    
    saveActionLog($session_id, $action, $details);
}

/**
 * 액션 로그 저장 헬퍼 함수
 */
function saveActionLog($session_id, $action, $details) {
    global $conn;
    
    $stmt = $conn->prepare("INSERT INTO remote_logs (session_id, action, details, created_at) VALUES (?, ?, ?, NOW())");
    $stmt->bind_param("iss", $session_id, $action, $details);
    $stmt->execute();
}

/**
 * 6자리 인증번호 생성
 */
function generateAuthCode() {
    return str_pad(mt_rand(0, 999999), 6, '0', STR_PAD_LEFT);
}

/**
 * 인증번호 중복 체크
 */
function isAuthCodeExists($code) {
    global $conn;
    
    $stmt = $conn->prepare("SELECT id FROM remote_sessions WHERE auth_code = ? AND status = 'active'");
    $stmt->bind_param("s", $code);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->num_rows > 0;
}

/**
 * 맞춤형 클라이언트 다운로드 생성
 */
function generateClientDownload() {
    $auth_code = $_GET['code'] ?? '';
    
    if (!$auth_code) {
        die('Invalid auth code');
    }
    
    // 인증번호 검증
    global $conn;
    $stmt = $conn->prepare("SELECT * FROM remote_sessions WHERE auth_code = ? AND status = 'active'");
    $stmt->bind_param("s", $auth_code);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 0) {
        die('Invalid or expired auth code');
    }
    
    // 클라이언트 설정 파일 생성
    $config = [
        'auth_code' => $auth_code,
        'server_url' => 'wss://remote.dio-system.com/ws',
        'api_url' => 'https://remote.dio-system.com/api/',
        'created_at' => date('Y-m-d H:i:s')
    ];
    
    $config_json = json_encode($config, JSON_PRETTY_PRINT);
    
    // 클라이언트 실행 파일 경로
    $template_file = __DIR__ . '/client_template/RemoteClient.exe';
    $output_file = __DIR__ . '/temp/RemoteClient_' . $auth_code . '.exe';
    
    if (!file_exists($template_file)) {
        die('Client template not found');
    }
    
    // 임시 디렉토리 생성
    if (!is_dir(__DIR__ . '/temp')) {
        mkdir(__DIR__ . '/temp', 0777, true);
    }
    
    // 템플릿 복사
    copy($template_file, $output_file);
    
    // 설정 파일을 실행 파일에 임베드 (간단한 방법: 파일 끝에 추가)
    $fp = fopen($output_file, 'a');
    fwrite($fp, "\n<!--CONFIG_START-->\n");
    fwrite($fp, $config_json);
    fwrite($fp, "\n<!--CONFIG_END-->\n");
    fclose($fp);
    
    // 다운로드 헤더 설정
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="RemoteClient.exe"');
    header('Content-Length: ' . filesize($output_file));
    
    // 파일 전송
    readfile($output_file);
    
    // 임시 파일 삭제
    unlink($output_file);
    
    // 로그 저장
    $session = $result->fetch_assoc();
    saveActionLog($session['id'], 'client_downloaded', "클라이언트 다운로드: " . $_SERVER['REMOTE_ADDR']);
    
    exit;
}

$conn->close();
?>