const WebSocket = require('ws');
const wss = new WebSocket.Server({ port: 8080 });

console.log("🚀 WebSocket server running on ws://localhost:8080");

wss.on('connection', function connection(ws) {
    console.log("✅ Client connected");

    ws.on('message', function incoming(message) {
        console.log('📩 Received: %s', message);
    });

    // كل 15 ثانية أرسل طلب وهمي جديد
    setInterval(() => {
        ws.send(JSON.stringify({
            type: "new_ride",
            ride: {
                user_name: "عميل جديد",
                distance: 5.5,
                fare: 30,
                status: "requested"
            }
        }));
    }, 15000);
});
