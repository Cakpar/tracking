<?php
session_start();

function callApi($url, $method = 'GET', $data = null) {
    $ch = curl_init($url);

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Accept: application/json'
    ]);

    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        if ($data) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        }
    }

    $response = curl_exec($ch);

    if ($response === false) {
        echo 'CURL ERROR: ' . curl_error($ch);
        exit;
    }

    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return [
        'code' => $httpCode,
        'response' => json_decode($response, true)
    ];
}


$error = '';

if (isset($_POST['login'])) {

    // SESUAI WEB LAMA
    $username = $_POST['txtUserName'] ?? '';
    $password = $_POST['txtPassword'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi';
    } else {

        $apiBaseUrl = "http://192.168.10.161:2025/api";

        $loginResponse = callApi($apiBaseUrl . '/login', 'POST', [
            'username' => $username,
            'password' => $password
        ]);

//echo "<pre>";
//print_r($loginResponse);
//exit;



        if (
            $loginResponse['code'] != 200 ||
            !isset($loginResponse['response']['token'])
        ) {
            $error = 'Login gagal';
        } else {

            // SIMPAN TOKEN
            $_SESSION['api_token'] = $loginResponse['response']['token'];
            $_SESSION['api_username'] = $username;
            $_SESSION['api_token_expire'] = time() + 3600;

            header("Location: dashboard.php");
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Login API</title>
</head>
<body>

<h3>Login</h3>

<?php if ($error) echo "<p style='color:red'>$error</p>"; ?>

<form method="post">
    <!-- NAMA FIELD HARUS SAMA -->
    <input type="text" name="txtUserName" placeholder="Username"><br><br>
    <input type="password" name="txtPassword" placeholder="Password"><br><br>
    <button type="submit" name="login">Login</button>
</form>

</body>
</html>
