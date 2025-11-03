<?php
include 'includes/db_connect.php';

$sql = "SELECT * FROM popups WHERE is_active = 1 ORDER BY created_at DESC LIMIT 1";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    $popup = $result->fetch_assoc();
?>
    <div id="popup" class="popup-overlay">
        <div class="popup-content">
            <span class="close-popup">&times;</span>
            <?php if ($popup['image_url']): ?>
                <img src="<?php echo htmlspecialchars($popup['image_url']); ?>" alt="Popup Image">
            <?php endif; ?>
            <h2><?php echo htmlspecialchars($popup['title']); ?></h2>
            <p><?php echo htmlspecialchars($popup['description']); ?></p>
            <?php if ($popup['link']): ?>
                <a href="<?php echo htmlspecialchars($popup['link']); ?>" class="popup-button">Daha Fazla</a>
            <?php endif; ?>
        </div>
    </div>

    <style>
    .popup-overlay {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0,0,0,0.7);
        z-index: 1000;
        backdrop-filter: blur(5px);
    }

    .popup-content {
        position: relative;
        background: linear-gradient(135deg, #ffffff, #f5f7fa);
        max-width: 500px;
        margin: 150px auto;
        padding: 30px;
        border-radius: 15px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        text-align: center;
        transform: translateY(20px);
        animation: popup-fade 0.4s ease-out forwards;
    }

    @keyframes popup-fade {
        0% { opacity: 0; transform: translateY(40px); }
        100% { opacity: 1; transform: translateY(0); }
    }

    .close-popup {
        position: absolute;
        right: 15px;
        top: 15px;
        font-size: 28px;
        cursor: pointer;
        color: #555;
        transition: color 0.3s, transform 0.3s;
        width: 30px;
        height: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
    }

    .close-popup:hover {
        color: #e74c3c;
        transform: scale(1.1);
    }

    .popup-content img {
        max-width: 100%;
        height: auto;
        margin: 0 auto 20px;
        border-radius: 10px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        display: block;
    }

    .popup-content h2 {
        margin-bottom: 15px;
        color: #2c3e50;
        font-size: 28px;
        font-weight: 700;
        text-align: center;
    }

    .popup-content p {
        margin-bottom: 25px;
        color: #546378;
        font-size: 16px;
        line-height: 1.6;
        text-align: center;
    }

    .popup-button {
        display: inline-block;
        padding: 12px 30px;
        background: linear-gradient(135deg, #3498db, #2980b9);
        color: #fff;
        text-decoration: none;
        border-radius: 50px;
        font-weight: 600;
        letter-spacing: 0.5px;
        transition: all 0.3s;
        box-shadow: 0 4px 10px rgba(52, 152, 219, 0.3);
        margin-top: 10px;
    }

    .popup-button:hover {
        background: linear-gradient(135deg, #2980b9, #1c6ea4);
        transform: translateY(-3px);
        box-shadow: 0 7px 15px rgba(52, 152, 219, 0.4);
    }
    </style>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        var popup = document.getElementById('popup');
        var closeButton = document.querySelector('.close-popup');
        
        // Show popup when page loads with a slight delay
        setTimeout(function() {
            popup.style.display = 'block';
        }, 1500);

        // Close popup when clicking close button
        closeButton.addEventListener('click', function() {
            popup.style.display = 'none';
        });

        // Close popup when clicking outside
        window.addEventListener('click', function(event) {
            if (event.target == popup) {
                popup.style.display = 'none';
            }
        });
    });
    </script>
<?php
}
?>