<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
define('RAIDER2_STOP_DIR', __DIR__ . '/tmp_raider2_stop');
if (!file_exists(RAIDER2_STOP_DIR)) {
    @mkdir(RAIDER2_STOP_DIR, 0777, true);
}
function raider2_stop_file($processId) {
    return RAIDER2_STOP_DIR . '/stop_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $processId);
}
function raider2_is_stopped($processId) {
    return !empty($processId) && file_exists(raider2_stop_file($processId));
}

function raider2_clear_stop($processId) {
    $file = raider2_stop_file($processId);
    if (file_exists($file)) {
        @unlink($file);
    }
}
function raider2_check_stop($processId) {
    if (!empty($processId) && raider2_is_stopped($processId)) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'stopped' => true,
            'message' => 'とめちゃったよ',
            'processId' => $processId
        ]);
        exit;
    }
}
function raider2_handle_id($ch) {
    return is_object($ch) ? spl_object_id($ch) : (int) $ch;
}
function raider2_get($url, $headers, $timeout = 20) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING       => '',
        CURLOPT_TIMEOUT        => $timeout,
    ]);
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$code, $body];
}
function raider2_browser_headers($token, $channelId = '') {
    return [
        'Accept: */*',
        'Accept-Language: ja,en-US;q=0.9,en;q=0.8',
        'Authorization: ' . $token,
        'cache-control: no-cache',
        'Content-Type: application/json',
        'Origin: https://discord.com',
        'pragma: no-cache',
        'priority: u=1, i',
        'Referer: https://discord.com/channels/@me/' . $channelId,
        'sec-ch-ua: "Not.A/Brand";v="24", "Chromium";v="158"',
        'sec-ch-ua-mobile: ?0',
        'sec-ch-ua-platform: "Windows"',
        'sec-fetch-dest: empty',
        'sec-fetch-mode: cors',
        'sec-fetch-site: same-origin',
        'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36',
        'x-context-properties: eyJsb2NhdGlvbiI6ImNoYXRfaW5wdXQifQ==',
        'x-debug-options: bugReporterEnabled',
        'x-discord-locale: ja',
        'x-discord-timezone: Asia/Tokyo',
        'x-installation-id: 1570005445744140340.ccupBzpuhYvWy1GReHuFCOtPosQ',
        'x-super-properties: eyJvcyI6IldpbmRvd3MiLCJicm93c2VyIjoiQ2hyb21lIiwiZGV2aWNlIjoiIiwiZGV2aWNlX21vZGVsX25hbWUiOiIiLCJzeXN0ZW1fbG9jYWxlIjoiamEiLCJoYXNfY2xpZW50X21vZHMiOmZhbHNlLCJicm93c2VyX3VzZXJfYWdlbnQiOiJNb3ppbGxhLzUuMCAoV2luZG93cyBOVCAxMC4wOyBXaW42NDsgeDY0KSBBcHBsZVdlYktpdC81MzcuMzYgKEtIVE1MLCBsaWtlIEdlY2tvKSBDaHJvbWUvMTU4LjAuMC4wIFNhZmFyaS81MzcuMzYiLCJicm93c2VyX3ZlcnNpb24iOiIxNTguMC4wLjAiLCJvc192ZXJzaW9uIjoiMTAiLCJyZWZlcnJlciI6Imh0dHBzOi8vZGlzY29yZC5jb20vP2Rpc2NvcmR0b2tlbj1NVEF6TnpReU16UTJOall3TnpBeU5qRTNOZy5HQmMzdWMuSWlhV2EzRWtKMWM4OFBfSUIxeFBYNHphSkpWR2RjNDVnTkRESHMiLCJyZWZlcnJpbmdfZG9tYWluIjoiZGlzY29yZC5jb20iLCJyZWZlcnJpbmdfZG9tYWluX2N1cnJlbnQiOiIiLCJyZWxlYXNlX2NoYW5uZWwiOiJzdGFibGUiLCJjbGllbnRfYnVpbGRfbnVtYmVyIjo2ODE3MDksImNsaWVudF9ldmVudF9zb3VyY2UiOm51bGwsImNsaWVudF9sYXVuY2hfaWQiOiI1MTViODAwYi0xMzBkLTQ5NWItOTI0YS1mNTI5MTc1YjQzOGIiLCJsYXVuY2hfc2lnbmF0dXJlIjoiODc2ZWE4MmYtZTdlZi00MTkwLTg1MGUtMTE4NTNlNDNkNzVmIiwiY2xpZW50X2hlYXJ0YmVhdF9zZXNzaW9uX2lkIjoiYjdhMDc4ODAtNTY4NC00OTZiLTk2MTAtNWRlZjU1ZTk0MDEyIiwiY2xpZW50X2FwcF9zdGF0ZSI6ImZvY3VzZWQifQ==',
    ];
}
// メンバー取得
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    $processId = isset($_POST['processId']) ? trim($_POST['processId']) : '';
    if ($action === 'stop') {
        header('Content-Type: application/json');
        if (empty($processId)) {
            echo json_encode(['success' => false, 'error' => 'processIdが必要です']);
            exit;
        }
        if (file_put_contents(raider2_stop_file($processId), 'stop') === false) {
            echo json_encode(['success' => false, 'error' => '停止失敗']);
            exit;
        }
        echo json_encode(['success' => true, 'message' => '停止しろｗ', 'processId' => $processId]);
        exit;
    }
    if ($action === 'getMembers') {
        header('Content-Type: application/json');
        $tokens = preg_split('/[\s,]+/', trim($_POST['token']));
        $tokens = array_filter(array_map('trim', $tokens));
        if (empty($tokens)) {
            echo json_encode(['success' => false, 'error' => 'トークンなし']);
            exit;
        }
        $token = reset($tokens);
        $guildId = trim($_POST['guildId']);
        $delay = isset($_POST['delay']) ? floatval($_POST['delay']) : 0.5;
        $usleepTime = intval($delay * 1000000);

        if (empty($token) || empty($guildId)) {
            echo json_encode(['success' => false, 'error' => 'トークンとサーバーIDを入力してください']);
            exit;
        }
        if (!preg_match('/^\d{17,20}$/', $guildId)) {
            echo json_encode(['success' => false, 'error' => 'サーバーIDが無効']);
            exit;
        }

        $hdr = ['Authorization: ' . $token, 'Content-Type: application/json'];

        list($c, $b) = raider2_get('https://discord.com/api/v10/users/@me', $hdr);
        if ($c !== 200) {
            echo json_encode(['success' => false, 'error' => 'トークンが無効: ' . $c, 'raw_response' => substr($b, 0, 300)]);
            exit;
        }

        list($c, $b) = raider2_get("https://discord.com/api/v10/guilds/$guildId", $hdr);
        if ($c !== 200) {
            list(, $in) = raider2_get('https://discord.com/api/v10/users/@me/guilds', $hdr);
            $hit = false;
            foreach (json_decode($in, true) ?: [] as $g) {
                if (($g['id'] ?? '') === $guildId) { $hit = true; break; }
            }
            echo json_encode([
                'success' => false,
                'error' => '鯖にアクセスできない (' . $c . ')。' . ($hit
                    ? '一覧には居るのでルリカー（ルール未同意）か権限不足'
                    : 'その鯖のメンバーじゃない。IDがチャンネルIDの可能性あり'),
                'raw_response' => substr($b, 0, 300),
            ]);
            exit;
        }

        $memberIds = [];
        $after = null;
        $blocked = false;

        while (true) {
            $url = "https://discord.com/api/v10/guilds/$guildId/members?limit=1000";
            if ($after) $url .= "&after=$after";

            list($httpCode, $result) = raider2_get($url, $hdr, 30);

            if ($httpCode === 429) { usleep($usleepTime); continue; }
            if ($httpCode !== 200) { $blocked = true; break; }

            $members = json_decode($result, true);
            if (!is_array($members) || !$members) break;

            foreach ($members as $m) {
                $id = $m['user']['id'] ?? null;
                if ($id && !in_array($id, $memberIds)) $memberIds[] = $id;
            }
            if (count($members) < 1000) break;
            $after = end($members)['user']['id'];
            usleep($usleepTime);
        }

        if ($blocked) {
            list($c, $b) = raider2_get("https://discord.com/api/v10/guilds/$guildId/channels", $hdr);
            $channels = json_decode($b, true);
            if ($c !== 200 || !is_array($channels)) {
                echo json_encode([
                    'success' => false,
                    'error' => 'メンバー一覧もチャンネルも403。鯖ID違い/未参加/ルリカーのどれか',
                    'raw_response' => substr($b, 0, 300),
                ]);
                exit;
            }

            foreach ($channels as $channel) {
                if (($channel['type'] ?? -1) !== 0 || empty($channel['id'])) continue;
                $channelId = $channel['id'];
                $before = null;
                $count = 0;

                while ($count < 1000) {
                    $msgUrl = "https://discord.com/api/v10/channels/$channelId/messages?limit=100";
                    if ($before) $msgUrl .= "&before=$before";

                    list($mc, $mb) = raider2_get($msgUrl, raider2_browser_headers($token, $channelId), 10);
                    if ($mc !== 200) break;

                    $messages = json_decode($mb, true);
                    if (!is_array($messages) || !$messages) break;

                    foreach ($messages as $message) {
                        $aid = $message['author']['id'] ?? null;
                        if ($aid && !in_array($aid, $memberIds)) $memberIds[] = $aid;
                        foreach (($message['mentions'] ?? []) as $mention) {
                            if (isset($mention['id']) && !in_array($mention['id'], $memberIds)) $memberIds[] = $mention['id'];
                        }
                        $rid = $message['referenced_message']['author']['id'] ?? null;
                        if ($rid && !in_array($rid, $memberIds)) $memberIds[] = $rid;
                    }

                    $count += count($messages);
                    if (count($messages) < 100) break;
                    $before = end($messages)['id'];
                    usleep($usleepTime);
                }
                raider2_check_stop($processId);
            }
        }

        $memberIds = array_values(array_unique($memberIds));
        if (empty($memberIds)) {
            echo json_encode(['success' => false, 'error' => 'メンバー0件。発言も無い鯖か、チャンネルが読めない']);
            exit;
        }

        echo json_encode([
            'success' => true,
            'memberIds' => $memberIds,
            'count' => count($memberIds),
            'note' => $blocked ? '一覧403のため発言者から取得' : '一覧から取得',
        ]);
        exit;
    }
    $tokens = preg_split('/[\s,]+/', trim($_POST['token']));
    $tokens = array_filter(array_map('trim', $tokens));
    $kazu = intval($_POST['kazu']);
    $guildIds = explode(',', $_POST['chi']); 
    $message = $_POST['msg'];
    $delay = isset($_POST['delay']) ? floatval($_POST['delay']) : 0.5;
    $usleepTime = intval($delay * 1000000);
    $delaySec = max(0.0, $delay);
    $channelIds = array();
    if (isset($_POST['channelIds']) && !empty($_POST['channelIds'])) {
        $channelIds = array_filter(array_map('trim', explode(',', $_POST['channelIds'])));
    }
    $str = '1234567890abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $memberIdsArray = array();
    if (isset($_POST['memberIds']) && !empty($_POST['memberIds'])) {
        $memberIdsArray = array_filter(array_map('trim', explode(',', $_POST['memberIds'])));
    }
    $channelCache = array();
    $channelRequests = array();
    $channelRequestMap = array(); 
     // リクエスト処理とメッセージ形成の部分
    if (empty($channelIds)) {
        raider2_check_stop($processId);
        foreach ($tokens as $token) {
            $token = trim($token); 
            if (empty($token)) continue;
            foreach ($guildIds as $guildId) {
                $guildId = trim($guildId);
                if (empty($guildId)) continue;
                
                $cacheKey = $token . '|' . $guildId;
                if (!isset($channelCache[$cacheKey])) {
                    $url = "https://discord.com/api/v10/guilds/$guildId/channels";
                    $channelRequests[] = array(
                        'url' => $url,
                        'token' => $token,
                        'cacheKey' => $cacheKey
                    );
                    $channelRequestMap[count($channelRequests) - 1] = array('token' => $token, 'guildId' => $guildId);
                }
            }
        }
        if (count($channelRequests) > 0) {
            $channelMultiHandle = curl_multi_init();
            $channelCurlHandles = array();
            $channelHandleReq = array();
            $maxConcurrentChannels = 10; //お好み
            $channelRequestIndex = 0;
            $totalChannelRequests = count($channelRequests);
            while ($channelRequestIndex < $totalChannelRequests && count($channelCurlHandles) < $maxConcurrentChannels) {
                $req = $channelRequests[$channelRequestIndex];
                $ch = curl_init($req['url']);
                curl_setopt($ch, CURLOPT_HTTPHEADER, array(
                    'Authorization: ' . $req['token'],
                    'Content-Type: application/json'
                ));
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_TIMEOUT, 10);
                curl_setopt($ch, CURLOPT_ENCODING, '');
                
             $hid = raider2_handle_id($ch);
                curl_multi_add_handle($channelMultiHandle, $ch);
                $channelCurlHandles[$hid] = $ch;
                $channelHandleReq[$hid] = $channelRequestIndex;
                $channelRequestIndex++;
            }
            do {
                raider2_check_stop($processId);
                $mrc = curl_multi_exec($channelMultiHandle, $running);
                curl_multi_select($channelMultiHandle, 0.1);
                
                while ($info = curl_multi_info_read($channelMultiHandle)) {
                    if ($info['msg'] == CURLMSG_DONE) {
                        $handle = $info['handle'];
                      $key = raider2_handle_id($handle);
                        
                        if (isset($channelCurlHandles[$key])) {
                            $req = $channelRequests[$channelHandleReq[$key]];
                            $result = curl_multi_getcontent($handle);
                            $channels = json_decode($result, true);
                            
                            if (is_array($channels)) {
                                $channelCache[$req['cacheKey']] = $channels;
                            }
                            
                            curl_multi_remove_handle($channelMultiHandle, $handle);
                            curl_close($handle);
                          unset($channelCurlHandles[$key], $channelHandleReq[$key]);
                            if ($channelRequestIndex < $totalChannelRequests) {
                                $req = $channelRequests[$channelRequestIndex];
                                $ch = curl_init($req['url']);
                                curl_setopt($ch, CURLOPT_HTTPHEADER, array(
                                    'Authorization: ' . $req['token'],
                                    'Content-Type: application/json'
                                ));
                                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                                curl_setopt($ch, CURLOPT_TIMEOUT, 10);
                                curl_setopt($ch, CURLOPT_ENCODING, '');
                                
                               $hid2 = raider2_handle_id($ch);
                                curl_multi_add_handle($channelMultiHandle, $ch);
                                $channelCurlHandles[$hid2] = $ch;
                                $channelHandleReq[$hid2] = $channelRequestIndex;
                                $channelRequestIndex++;
                            }
                        }
                    }
                }
            } while ($running > 0 || $channelRequestIndex < $totalChannelRequests);
            foreach ($channelCurlHandles as $handle) {
                curl_multi_remove_handle($channelMultiHandle, $handle);
                curl_close($handle);
            }
            curl_multi_close($channelMultiHandle);
        }
    }
    $requests = array();
    $mentionIndex = 0;
    $totalMembers = count($memberIdsArray);
    $membersPerMention = intval($_POST['menmen']); 
    for ($i = 0; $i < $kazu; $i++) {
        raider2_check_stop($processId);
        if (!empty($channelIds)) {
            foreach ($tokens as $token) {
                $token = trim($token); 
                if (empty($token)) continue;
                foreach ($channelIds as $channelId) {
                    $channelId = trim($channelId);
                    if (empty($channelId)) continue;
                    
                    $be = substr(str_shuffle($str), 0, 10);
                    $mentions = '';
                    if ($totalMembers > 0) {
                        $mentionCount = min($membersPerMention, $totalMembers);
                        $selectedMembers = array();
                        
                        for ($j = 0; $j < $mentionCount; $j++) {
                            $currentIndex = ($mentionIndex + $j) % $totalMembers;
                            $selectedMembers[] = $memberIdsArray[$currentIndex];
                        }
                        $mentionIndex = ($mentionIndex + $mentionCount) % $totalMembers;
                        foreach ($selectedMembers as $memberId) {
                            $mentions .= '<@' . $memberId . '> ';
                        }
                        $message2 =  $message . " " . $mentions . " " . $be;
                    } else {
                        $message2 = $message . " " . $be;
                    }
                    $url2 = "https://discord.com/api/v10/channels/$channelId/messages";
                    $requests[] = array(
                        'url' => $url2,
                        'token' => $token,
                        'channelId' => $channelId,
                        'data' => array('content' => $message2)
                    );
                }
            }
        } else {
            foreach ($tokens as $token) {
                $token = trim($token); 
                if (empty($token)) continue;
                foreach ($guildIds as $guildId) {
                    $guildId = trim($guildId);
                    if (empty($guildId)) continue;
                    
                    $cacheKey = $token . '|' . $guildId;
                    if (!isset($channelCache[$cacheKey])) continue;
                    
                    $channels = $channelCache[$cacheKey];
                    if (!is_array($channels)) continue;

                    foreach ($channels as $channel) {
                 
                        if (!is_array($channel)) continue;
                        if (!isset($channel['type']) || !isset($channel['id'])) continue;
           
                        if ($channel['type'] != 0) continue;
                        $channelId = $channel['id'];
                        $be = substr(str_shuffle($str), 0, 10);
                        $mentions = '';
                        if ($totalMembers > 0) {
                            $mentionCount = min($membersPerMention, $totalMembers);
                            $selectedMembers = array();
                            
                            for ($j = 0; $j < $mentionCount; $j++) {
                                $currentIndex = ($mentionIndex + $j) % $totalMembers;
                                $selectedMembers[] = $memberIdsArray[$currentIndex];
                            }
                            
                            $mentionIndex = ($mentionIndex + $mentionCount) % $totalMembers;
                            
                            foreach ($selectedMembers as $memberId) {
                                $mentions .= '<@' . $memberId . '> ';
                            }
                            $message2 =  $message . " " . $mentions . " " . $be;
                        } else {
                            $message2 = $message . " " . $be;
                        }
                        $url2 = "https://discord.com/api/v10/channels/$channelId/messages";
                        
               
                        $requests[] = array(
                            'url' => $url2,
                            'token' => $token,
                            'channelId' => $channelId,
                            'data' => array('content' => $message2)
                        );
                    }
                }
            }
        }
    }
   //並列処理
    $multiHandle = curl_multi_init();
    $curlHandles = array();
    $handleTokens = array();
    $nextAt = array();
    $maxConcurrent = 10; 
    $requestIndex = 0;
    $totalRequests = count($requests);

    $buildHandle = function ($request) {
        $ch = curl_init($request['url']);
        curl_setopt_array($ch, array(
            CURLOPT_HTTPHEADER     => raider2_browser_headers($request['token'], $request['channelId']),
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($request['data']),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING       => '',
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_2_0,
        ));
        return $ch;
    };

    while ($requestIndex < $totalRequests || count($curlHandles) > 0) {
        raider2_check_stop($processId);

        // トークンごとの間隔が空いてる分だけ積む（1周で1トークン1通まで）
        $now = microtime(true);
        while ($requestIndex < $totalRequests && count($curlHandles) < $maxConcurrent) {
            $tk = $requests[$requestIndex]['token'];
            if (isset($nextAt[$tk]) && $now < $nextAt[$tk]) break;

            $ch = $buildHandle($requests[$requestIndex]);
            $hid = raider2_handle_id($ch);
            curl_multi_add_handle($multiHandle, $ch);
            $curlHandles[$hid] = $ch;
            $handleTokens[$hid] = $tk;
            $nextAt[$tk] = $now + $delaySec;
            $requestIndex++;
        }

        $mrc = curl_multi_exec($multiHandle, $running);

        while ($info = curl_multi_info_read($multiHandle)) {
            if ($info['msg'] == CURLMSG_DONE) {
                $handle = $info['handle'];
                $hid = raider2_handle_id($handle);
                if (isset($curlHandles[$hid])) {
                    curl_multi_remove_handle($multiHandle, $handle);
                    curl_close($handle);
                    unset($curlHandles[$hid], $handleTokens[$hid]);
                }
            }
        }

        if ($running > 0) {
            curl_multi_select($multiHandle, 0.05);
        } else {
            usleep(20000);
        }
    }
    foreach ($curlHandles as $handle) {
        curl_multi_remove_handle($multiHandle, $handle);
        curl_close($handle);
    }
    
    curl_multi_close($multiHandle);
    echo json_encode([
        'success' => true,
        'message' => '処理を完了しました',
        'processId' => $processId,
        'sent' => $totalRequests
    ]);
    exit;
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="content-type" charset="UTF-8"> 
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<meta name="keywords" content="にゃんこraider" />
<meta name="description" content="webランダムメンション" />
    <title>おにゃんこ</title>
    <script src="https://cdn.tailwindcss.com"></script>
 <link rel="stylesheet" href="data/fl.css">
</head>
<body class="relative pt-5 bg-[url(data/haikei.png)]  overflow-x-hidden">
  <div class="absolute inset-0 bg-[url('data/haikei.png')] bg-[length:100%_100%] bg-no-repeat z-0">
    <div class="stars"></div>
  </div>
<div id="obj" class="absolute left-0 top-0 pointer-events-none">
  <img src="http://localhost/nyanko/raid/data/ww.png"
       class="w-[900px] drop-shadow-[0_0_40px_cyan]" />
</div>
<!-- 背景のロケット-->
<script>
const obj = document.getElementById("obj");
let x = window.innerWidth / 2;
let y = window.innerHeight / 2;
let mouseX = x;
let mouseY = y;
let angle = 0;
window.addEventListener("mousemove", (e) => {
  mouseX = e.clientX;
  mouseY = e.clientY;
});
function animate() {
  const moveSpeed = 0.01; 
  x += (mouseX - x) * moveSpeed;
  y += (mouseY - y) * moveSpeed;
  const targetAngle = Math.atan2(mouseY - y, mouseX - x) * (180 / Math.PI);
  const angleSpeed = 0.04; 
  angle += (targetAngle - angle) * angleSpeed;
  obj.style.transform = `
    translate(${x}px, ${y}px)
    rotate(${angle}deg)
  `;
  requestAnimationFrame(animate);
}
animate();
</script>
    <img class="manzdev" src="https://pbs.twimg.com/media/HHmQ_lVagAArLOV?format=png&name=small" alt="ManzDev">
    <img src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQdLQOXiC87IOL1wgR-rsGWEgfJKivI3N_5wg&s" alt="tailwind" class="tailwind">
    <img src="https://cdn.creazilla.com/icons/3254431/tailwindcss-icon-icon-size_512.png" alt="css" class="css">
   <div class="mx-auto max-w-screen-2xl px-4 md:px-8 relative z-20">
            <a href="" class="inline-flex items-center gap-2.5 text-2xl font-bold text-red-500 md:text-3xl" aria-label="logo">
                <img class="animate-spin h-10 w-10 text-indigo-500" fill="currentColor" src="https://explore-feed.github.com/topics/3ds-homebrew/3ds-homebrew.png" style="border-radius:50%;">
                BOOT NTR
            </a>
            <div class="text-center">
                <p class="mb-4 text-2xl font-bold text-white md:mb-6 lg:text-3xl  ">BOOT NTR CFW</p>
                <a href="https://www.youtube.com/watch?v=r7Z0HgfIbHg&lc=UgxXE-c4ep18zvHjNIl4AaABAg"class="font-bold text-red-500">詳しい使い方はここを押せ</a>
            </div>
            <form id="botForm" method="post">
                <input type="hidden" id="action" name="action" value="send" />
                <input type="hidden" id="processId" name="processId" value="" />
                <div class="sm:col-span-2">
                    <label for="token" class="mb-2 inline-block text-sm text-white sm:text-base">
    token
</label>
<textarea id="token" name="token" value="" class="w-full rounded border bg-gray-50 px-3 py-2 text-gray-800 outline-none ring-indigo-300 transition duration-100 focus:ring"></textarea>
                </div>
                <div class="sm:col-span-2">
                    <label for="chi" class="mb-2 inline-block text-sm text-white sm:text-base">
    サーバーID
</label>
<input type="text" value="" id="chi" name="chi" class="w-full rounded border bg-gray-50 px-3 py-2 text-gray-800 outline-none ring-indigo-300 transition duration-100 focus:ring" />
                </div>
                <div class="sm:col-span-2">
                    <label for="delay" class="mb-2 inline-block text-sm text-white sm:text-base">
    遅延時間
</label>
<input type="text" value="0.5" id="delay" name="delay" class="w-full rounded border bg-gray-50 px-3 py-2 text-gray-800 outline-none ring-indigo-300 transition duration-100 focus:ring" />
                </div>
                <div class="sm:col-span-2">
                    <label for="channelIds" class="mb-2 inline-block text-sm text-white sm:text-base">
    チャンネルID優先
</label>
<input type="text" value="" id="channelIds" name="channelIds" class="w-full rounded border bg-gray-50 px-3 py-2 text-gray-800 outline-none ring-indigo-300 transition duration-100 focus:ring" />
                </div>
                                <div class="sm:col-span-2">
                    <label for="channelIds" class="mb-2 inline-block text-sm text-white sm:text-base">
    メンション数
</label>
<input type="number" value="" id="menmen" name="menmen" class="w-full rounded border bg-gray-50 px-3 py-2 text-gray-800 outline-none ring-indigo-300 transition duration-100 focus:ring" />
                </div>
                
                <div class="sm:col-span-2">
                    <label for="msg" class="mb-2 inline-block text-sm text-white sm:text-base">めせじ</label>
                    <textarea name="msg" value=""class="h-64 w-full rounded border bg-gray-50 px-3 py-2 text-gray-800 outline-none ring-indigo-300 transition duration-100 focus:ring"></textarea>
                </div>
         
				<div class="sm:col-span-2">
                    <label for="chi" class="mb-4 inline-block text-sm text-white sm:text-base">送信数</label>
                    <input type="text" value="100"id="kazu" name="kazu" class="mb-4 w-full rounded border bg-gray-50 px-3 py-3 text-gray-800 outline-none ring-indigo-300 transition duration-100 focus:ring" />
                </div>
                <div class="flex items-center sm:col-span-2 mb-4 gap-2">
                    <button type="submit" id="startBtn" class="inline-block rounded-lg bg-red-500 px-8 py-3 text-center text-sm font-semibold text-white outline-none ring-red-300 transition duration-100 hover:bg-red-600 focus-visible:ring active:bg-red-700 logo-glow" style="filter: drop-shadow(0 0 4px rgb(204, 87, 87)) ">FIREEEEEEEEEEEEEEEEEEEEEEEEEEEEEEE</button>
                    <button type="button" id="stopBtn" disabled class="inline-block rounded-lg bg-gray-500 px-8 py-3 text-center text-sm font-semibold text-white outline-none ring-gray-300 transition duration-100 hover:bg-gray-600 focus-visible:ring active:bg-gray-700 logo-glow" style="filter: drop-shadow(0 0 4px rgb(66, 66, 66)) drop-shadow(0 0 1px rgb(97, 97, 97));">停止</button>
                </div>
                
                <div class="sm:col-span-2 mb-4">
                    <button type="button" id="getMembersBtn" class="inline-block rounded-lg bg-blue-500 px-8 py-3 text-center text-sm font-semibold text-white outline-none ring-blue-300 transition duration-100 hover:bg-blue-600 focus-visible:ring active:bg-blue-700 md:text-base logo-glow" style="filter: drop-shadow(0 0 4px rgb(47, 118, 165)) ">Random mentionぽちっとなｗ</button>
                </div>
                
                <div class="sm:col-span-2 mb-4">
                    <label for="memberResult" class="mb-2 inline-block text-sm text-white sm:text-base">取得したメンバーUID</label>
                    <textarea id="memberResult" readonly class="h-64 w-full rounded border bg-gray-50 px-3 py-2 text-gray-800 outline-none ring-indigo-300 transition duration-100 focus:ring" placeholder="ここにメンバーUIDが表示されます..."></textarea>
                    <div id="memberStatus" class="mt-2 text-sm text-gray-600"></div>
                    <input type="hidden" id="memberIds" name="memberIds" value="" />
                </div>

<div class="flex divide-x rounded-lg border bg-gray-50">
      <div class="flex items-center p-2 text-indigo-500 md:p-4">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 md:h-8 md:w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
        </svg>
      </div>

   <div class="p-4 md:p-6">
        <h3 class="mb-2 text-lg font-semibold md:text-xl">SIMPLE AND NYANKO&#128574;</h3>
        <p class="text-gray-500">ついにおにゃんこパワーを解き放つ時がきたニャ 質問とか喧嘩売りたい人はdiscord @eg43もしくわ、、、、twitter @ctkp44rr</p>
</div>
            </form>
        </div>

</body>
</html>
<script>
    //phpで停止ができないからjs使用
document.addEventListener('DOMContentLoaded', function() {
    const getMembersBtn = document.getElementById('getMembersBtn');
    const memberResult = document.getElementById('memberResult');
    const memberStatus = document.getElementById('memberStatus');
    const tokenInput = document.getElementById('token');
    const guildIdInput = document.getElementById('chi');
    const botForm = document.getElementById('botForm');
    const actionInput = document.getElementById('action');
    const processIdInput = document.getElementById('processId');
    const stopBtn = document.getElementById('stopBtn');
    const startBtn = document.getElementById('startBtn');
    let currentProcessId = '';
    let isRunning = false;
    function setStatus(message, colorClass) {
        memberStatus.textContent = message;
        memberStatus.className = 'mt-2 text-sm ' + colorClass;
    }
    async function sendRequest(formData) {
        const response = await fetch('', {
            method: 'POST',
            body: formData
        });
        return response.json();
    }
    botForm.addEventListener('submit', async function(event) {
        event.preventDefault();
        if (isRunning) {
            return;
        }

        currentProcessId = 'raider_' + Date.now() + '_' + Math.random().toString(36).slice(2);
        processIdInput.value = currentProcessId;
        actionInput.value = 'send';
        stopBtn.disabled = false;
        startBtn.disabled = true;
        isRunning = true;
        setStatus('successssssssssssssssssssssssssssssss', 'text-blue-600');

        const formData = new FormData(botForm);
        try {
            const data = await sendRequest(formData);
            if (data.success) {
                setStatus('successssssssssssssss', 'text-green-600');
            } else if (data.stopped) {
                setStatus('stop successful', 'text-yellow-600');
            } else {
                setStatus('エラー: ' + (data.error || 'ガチエラー'), 'text-red-600');
                console.error('Error details:', data);
            }
        } catch (error) {
            setStatus('エラー: ' + error.message, 'text-red-600');
            console.error('Error:', error);
        } finally {
            stopBtn.disabled = true;
            startBtn.disabled = false;
            isRunning = false;
            currentProcessId = '';
            processIdInput.value = '';
        }
    });

    stopBtn.addEventListener('click', async function() {
        if (!currentProcessId || !isRunning) {
            return;
        }
        stopBtn.disabled = true;
        setStatus('停止', 'text-yellow-600');

        const formData = new FormData();
        formData.append('action', 'stop');
        formData.append('processId', currentProcessId);

        try {
            const data = await sendRequest(formData);
            if (data.success) {
                setStatus('停止', 'text-yellow-600');
            } else {
                setStatus('停止エラー: ' + (data.error || 'ガチエラー'), 'text-red-600');
                console.error('Stop error details:', data);
                stopBtn.disabled = false;
            }
        } catch (error) {
            setStatus('停止エラー: ' + error.message, 'text-red-600');
            console.error('Stop request error:', error);
            stopBtn.disabled = false;
        }
    });

    getMembersBtn.addEventListener('click', async function() {
        const token = tokenInput.value.trim();
        const guildId = guildIdInput.value.trim();

        if (!token || !guildId) {
            setStatus('エラー: トークンとサーバーIDを入力してください', 'text-red-600');
            return;
        }

        const firstToken = token.split(',')[0].trim();

        setStatus('危ないメンバーを取得中...（時間がかかる場合があります）', 'text-blue-600');
        memberResult.value = '';
        getMembersBtn.disabled = true;

        try {
            const formData = new FormData();
            formData.append('action', 'getMembers');
            formData.append('token', firstToken);
            formData.append('guildId', guildId);
            formData.append('delay', document.getElementById('delay').value);

            const data = await sendRequest(formData);

            if (data.success) {
                if (data.memberIds && data.memberIds.length > 0) {
                    memberResult.value = data.memberIds.join('\n');
                    document.getElementById('memberIds').value = data.memberIds.join(',');
                    setStatus(`成功: ${data.count}人の危ないメンバーUIDを取得したおにゃんこだっちゃｗ`, 'text-green-600');
                } else {
                    setStatus('危ないメンバーいないにゃんこ', 'text-yellow-600');
                }
            } else {
                let errorMsg = 'ガチエラー: ' + (data.error || 'ガチエラー');
                if (data.raw_response) {
                    errorMsg += '\n詳細: ' + data.raw_response.substring(0, 200);
                }
                memberStatus.innerHTML = errorMsg.replace(/\n/g, '<br>');
                memberStatus.className = 'mt-2 text-sm text-red-600 whitespace-pre-wrap';
                console.error('Error details:', data);
            }
        } catch (error) {
            setStatus('ガチエラー: ' + error.message, 'text-red-600');
            console.error('Error:', error);
        } finally {
            getMembersBtn.disabled = false;
        }
    });
});
</script>
