<?php
class TelegramBot {
    private $bot_token;
    private $api_url;
    
    public function __construct($token) {
        $this->bot_token = $token;
        $this->api_url = "https://api.telegram.org/bot" . $this->bot_token . "/";
    }
    
    public function sendMessage($chat_id, $message, $parse_mode = 'HTML') {
        $url = $this->api_url . "sendMessage";
        $data = [
            'chat_id' => $chat_id,
            'text' => $message,
            'parse_mode' => $parse_mode
        ];
        
        return $this->makeRequest($url, $data);
    }
    
    public function sendDocument($chat_id, $document_path, $caption = '') {
        $url = $this->api_url . "sendDocument";
        $data = [
            'chat_id' => $chat_id,
            'document' => new CURLFile($document_path),
            'caption' => $caption
        ];
        
        return $this->makeRequest($url, $data);
    }
    
    private function makeRequest($url, $data) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5); // วินาทีที่รอการเชื่อมต่อ
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);        // วินาทีที่รอจนเสร็จสิ้น
        
        $result = curl_exec($ch);
        curl_close($ch);
        
        return json_decode($result, true);
    }
}

// การตั้งค่า Telegram Bot
define('TELEGRAM_BOT_TOKEN', '8566172707:AAHWssyN4TT4U8UazGX0bodzhA38NSlRrdQ');
define('TELEGRAM_ADMIN_CHAT_ID', 'YOUR_ADMIN_CHAT_ID_HERE');

function sendTelegramNotification($chat_id, $message) {
    if (empty(TELEGRAM_BOT_TOKEN) || TELEGRAM_BOT_TOKEN === 'YOUR_BOT_TOKEN_HERE') {
        return false;
    }
    
    $telegram = new TelegramBot(TELEGRAM_BOT_TOKEN);
    return $telegram->sendMessage($chat_id, $message);
}
?>