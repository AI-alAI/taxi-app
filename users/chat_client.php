<?php
session_start();
require_once "../confing.php";

$ride_id = isset($_GET['ride_id']) ? intval($_GET['ride_id']) : 0;
$client_id = $_SESSION['user_id'] ?? 0;

if (!$ride_id || !$client_id) {
    die("خطأ: رقم الرحلة مفقود أو المستخدم غير مسجل الدخول.");
}

$stmt = $conn->prepare("SELECT * FROM messages WHERE ride_id = ? ORDER BY timestamp ASC");
$stmt->execute([$ride_id]);
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8" />
<title>محادثة العميل - رحلة رقم <?= htmlspecialchars($ride_id) ?></title>
<script src="https://cdn.socket.io/4.6.1/socket.io.min.js"></script>
<style>
  body { 
    font-family: Arial, sans-serif; 
    max-width: 600px; 
    margin: 20px auto; 
    background-color: #f5f5f5;
  }
  #chat-box { 
    border: 1px solid #ddd; 
    height: 400px; 
    overflow-y: auto; 
    padding: 15px; 
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
  }
  .message { 
    margin-bottom: 15px;
    direction: rtl;
  }
  .client { 
    text-align: right; 
    margin-left: 30%;
  }
  .driver { 
    text-align: left; 
    margin-right: 30%;
  }
  .text {
    display: inline-block;
    padding: 10px 15px;
    border-radius: 20px;
    max-width: 70%;
    font-size: 14px;
    line-height: 1.4;
  }
  .client .text { 
    background: #dcf8c6;
    border-bottom-right-radius: 5px;
  }
  .driver .text { 
    background: #e8e8e8;
    border-bottom-left-radius: 5px;
  }
  small {
    display: block;
    color: #666;
    font-size: 0.8em;
    margin-top: 5px;
  }
  .input-container {
    display: flex;
    gap: 10px;
    margin-top: 15px;
  }
  #message-input { 
    flex: 1;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 25px;
    font-size: 14px;
    direction: rtl;
  }
  #send-btn {
    padding: 12px 25px;
    background: #007bff;
    color: white;
    border: none;
    border-radius: 25px;
    cursor: pointer;
    transition: background 0.3s;
  }
  #send-btn:hover {
    background: #0056b3;
  }
  h2 {
    color: #333;
    text-align: center;
    margin-bottom: 20px;
  }
</style>
</head>
<body>

<h2>محادثة العميل - رحلة رقم <?= htmlspecialchars($ride_id) ?></h2>

<div id="chat-box">
  <?php foreach ($messages as $msg): ?>
    <div class="message <?= ($msg['sender_type'] === 'client') ? 'client' : 'driver' ?>">
      <div class="text"><?= htmlspecialchars($msg['message']) ?></div>
      <small><?= htmlspecialchars($msg['timestamp']) ?></small>
    </div>
  <?php endforeach; ?>
</div>

<div class="input-container">
  <input type="text" id="message-input" placeholder="اكتب رسالتك..." autocomplete="off" />
  <button id="send-btn">إرسال</button>
</div>

<script>
  const socket = io("http://localhost:3000");
  const rideId = <?= json_encode($ride_id) ?>;
  const senderId = <?= json_encode($client_id) ?>;
  const senderType = 'client';

  const chatBox = document.getElementById('chat-box');
  const messageInput = document.getElementById('message-input');
  const sendBtn = document.getElementById('send-btn');

  socket.emit('joinRoom', { ride_id: rideId });

  sendBtn.addEventListener('click', sendMessage);
  messageInput.addEventListener('keypress', (e) => {
    if (e.key === 'Enter') {
      e.preventDefault();
      sendMessage();
    }
  });

  function sendMessage() {
    const msg = messageInput.value.trim();
    if (!msg) return;

    const messageData = {
      ride_id: rideId,
      sender_id: senderId,
      sender_type: senderType,
      message: msg
    };

    socket.emit('sendMessage', messageData);
    appendMessage(messageData);
    messageInput.value = '';
  }

  function appendMessage(data) {
    const div = document.createElement('div');
    div.classList.add('message', data.sender_type);
    div.innerHTML = `
      <div class="text">${escapeHtml(data.message)}</div>
      <small>الآن</small>
    `;
    chatBox.appendChild(div);
    chatBox.scrollTop = chatBox.scrollHeight;
  }

  socket.on('receiveMessage', (data) => {
    if (data.sender_id === senderId && data.sender_type === senderType) return;
    appendMessage(data);
  });

  function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
  }
</script>

</body>
</html>