<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Payment Failed</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
<style>
body {
    font-family: 'Poppins', sans-serif;
    background: linear-gradient(135deg, #ff512f, #dd2476);
    height: 100vh;
    margin: 0;
    display: flex;
    justify-content: center;
    align-items: center;
    color: #fff;
    flex-direction: column;
}
.container {
    background: rgba(255, 255, 255, 0.1);
    padding: 30px 50px;
    border-radius: 20px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.2);
    text-align: center;
    max-width: 400px;
}
.icon {
    font-size: 70px;
    color: #fff;
    margin-bottom: 15px;
}
h1 {
    font-size: 2rem;
    margin: 0;
}
p {
    font-size: 1rem;
    opacity: 0.9;
    margin: 10px 0 20px;
}
.btn {
    background: #fff;
    color: #dd2476;
    text-decoration: none;
    padding: 12px 25px;
    border-radius: 30px;
    font-weight: 600;
    transition: 0.3s ease;
}
.btn:hover {
    background: #f2f2f2;
}
.footer {
    margin-top: 20px;
    font-size: 0.8rem;
    opacity: 0.7;
}
</style>
</head>
<body>

<div class="container">
    <div class="icon">⚠️</div>
    <h1>Payment Failed</h1>
    <p>We couldn’t verify your payment. Please try again or contact support.</p>
    <a href="index.php" class="btn">Try Again</a>
    <div class="footer">Powered by UpTech WiFi</div>
</div>

</body>
</html>
