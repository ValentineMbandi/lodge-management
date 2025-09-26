<?php
// door-simulator.php
// Standalone keypad simulator with DB verification
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Door Code Simulator</title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background-color: #f3f2f1;
            margin: 0;
            padding: 0;
        }
        #keypadSimulator {
            max-width:350px;
            margin:50px auto;
            padding:20px;
            border-radius:12px;
            background-color:#fff8f0;
            box-shadow:0 5px 15px rgba(0,0,0,0.1);
            text-align:center;
        }
        #keypadInput {
            padding:12px;
            width:80%;
            margin-bottom:15px;
            border-radius:8px;
            border:1px solid #e0e0e0;
            font-size:18px;
            text-align:center;
        }
        #keypadButtons {
            display:grid;
            grid-template-columns: repeat(3, 1fr);
            gap:10px;
            margin-bottom:15px;
        }
        #keypadButtons button {
            padding:15px;
            font-size:18px;
            border:none;
            border-radius:8px;
            cursor:pointer;
        }
        #clearKey {
            background-color:#e57373; color:#fff;
        }
        #enterKey {
            background-color:#4caf50; color:#fff;
        }
        #keypadMessage {
            font-weight:bold;
            margin-top:10px;
        }
    </style>
</head>
<body>

<div id="keypadSimulator">
    <h3>Door Keypad Simulator</h3>
    <input type="password" id="keypadInput" placeholder="Enter code" readonly>
    <div id="keypadButtons">
        <button class="key">1</button>
        <button class="key">2</button>
        <button class="key">3</button>
        <button class="key">4</button>
        <button class="key">5</button>
        <button class="key">6</button>
        <button class="key">7</button>
        <button class="key">8</button>
        <button class="key">9</button>
        <button id="clearKey">C</button>
        <button class="key">0</button>
        <button id="enterKey">Enter</button>
    </div>
    <p id="keypadMessage"></p>
</div>

<script>
    const inputField = document.getElementById('keypadInput');
    const message = document.getElementById('keypadMessage');

    // Add number button functionality
    document.querySelectorAll('.key').forEach(button => {
        button.addEventListener('click', () => {
            inputField.value += button.textContent;
        });
    });

    // Clear button
    document.getElementById('clearKey').addEventListener('click', () => {
        inputField.value = '';
        message.innerText = '';
    });

    // Enter button -> send to backend verify_code.php
    document.getElementById('enterKey').addEventListener('click', () => {
        const code = inputField.value.trim();
        if (!code) {
            message.style.color = 'red';
            message.innerText = '⚠️ Please enter a code.';
            return;
        }

        // Send to backend for verification
        fetch('verify_code.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'code=' + encodeURIComponent(code)
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === "success") {
                message.style.color = 'green';
                message.innerText = data.message;
            } else {
                message.style.color = 'red';
                message.innerText = data.message;
            }
        })
        .catch(err => {
            message.style.color = 'red';
            message.innerText = '⚠️ Error connecting to server.';
        });

        inputField.value = ''; // reset input
    });
</script>

</body>
</html>
