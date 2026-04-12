<?php
// about.php
session_start();
$isLoggedIn = isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tuburan 360 · About Us</title>
    <link rel="icon" type="img/logo.png" href="img/logo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Montserrat', sans-serif;
            color: #2c3e50;
            overflow-x: hidden;
            background: #f5f0e8;
            scroll-behavior: smooth;
        }

        /* Toast Notifications */
        .toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            display: flex;
            flex-direction: column;
            gap: 10px;
            max-width: 350px;
            width: 100%;
            pointer-events: none;
        }

        .toast {
            background: white;
            border-radius: 12px;
            padding: 1rem 1.2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
            display: flex;
            align-items: center;
            gap: 12px;
            animation: toastSlideIn 0.3s ease forwards;
            position: relative;
            overflow: hidden;
            border-left: 4px solid;
            pointer-events: auto;
            width: 100%;
            transition: transform 0.3s, opacity 0.3s;
        }

        .toast.hiding {
            animation: toastSlideOut 0.3s ease forwards;
        }

        .toast-success {
            border-left-color: #4CAF50;
        }

        .toast-success .toast-icon {
            background: rgba(76, 175, 80, 0.1);
            color: #4CAF50;
        }

        .toast-error {
            border-left-color: #f44336;
        }

        .toast-error .toast-icon {
            background: rgba(244, 67, 54, 0.1);
            color: #f44336;
        }

        .toast-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            flex-shrink: 0;
        }

        .toast-content {
            flex: 1;
        }

        .toast-title {
            font-weight: 600;
            color: #5D4A36;
            margin-bottom: 0.2rem;
            font-size: 0.95rem;
        }

        .toast-message {
            color: #7F8C8D;
            font-size: 0.85rem;
            line-height: 1.4;
        }

        .toast-close {
            background: none;
            border: none;
            color: #7F8C8D;
            cursor: pointer;
            font-size: 1.1rem;
            padding: 0.3rem;
            transition: color 0.3s;
            opacity: 0.6;
            flex-shrink: 0;
        }

        .toast-close:hover {
            opacity: 1;
            color: #5D4A36;
        }

        .toast-progress {
            position: absolute;
            bottom: 0;
            left: 0;
            height: 3px;
            background: linear-gradient(90deg, #C4A27A, #8B6B4D);
            animation: toastProgress 5s linear forwards;
        }

        @keyframes toastSlideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        @keyframes toastSlideOut {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }

        @keyframes toastProgress {
            from {
                width: 100%;
            }
            to {
                width: 0%;
            }
        }

        /* Header with Logo */
        .hotel-header {
            background: white;
            padding: 0.8rem 2rem;
            box-shadow: 0 2px 20px rgba(0,0,0,0.05);
            position: relative;
        }

        .hotel-nav {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo-area {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .logo-image {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #C4A27A;
            box-shadow: 0 4px 10px rgba(139, 107, 77, 0.2);
            transition: all 0.3s ease;
        }

        .logo-image:hover {
            transform: scale(1.05);
            border-color: #8B6B4D;
            box-shadow: 0 6px 15px rgba(139, 107, 77, 0.3);
        }

        .logo-text {
            display: flex;
            flex-direction: column;
        }

        .hotel-logo {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            font-weight: 700;
            color: #8B6B4D;
            letter-spacing: 1px;
            line-height: 1.2;
        }

        .hotel-logo span {
            color: #C4A27A;
            font-size: 0.8rem;
            display: block;
            font-family: 'Montserrat', sans-serif;
            letter-spacing: 1px;
            font-weight: 400;
        }

        .nav-links {
            display: flex;
            gap: 2rem;
            align-items: center;
        }

        .nav-links a {
            text-decoration: none;
            color: #5D4A36;
            font-weight: 500;
            font-size: 0.9rem;
            letter-spacing: 0.5px;
            transition: color 0.3s;
        }

        .nav-links a:hover {
            color: #8B6B4D;
        }

        .nav-links a.active {
            color: #8B6B4D;
            font-weight: 600;
            position: relative;
        }

        .nav-links a.active::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 100%;
            height: 2px;
            background: #C4A27A;
        }

        .book-now-btn {
            background: #8B6B4D;
            color: white !important;
            padding: 0.8rem 2rem;
            border-radius: 30px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: all 0.3s;
        }

        .book-now-btn:hover {
            background: #6B4F37;
            transform: translateY(-2px);
        }

        .logout-btn {
            background: #8B6B4D;
            color: white !important;
            padding: 0.6rem 1.8rem;
            border-radius: 30px;
            font-weight: 600;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s;
        }

        .logout-btn:hover {
            background: #6B4F37;
            color: white !important;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(139, 107, 77, 0.3);
        }

        /* Page Header */
        .page-header {
            background: linear-gradient(rgba(0,0,0,0.4), rgba(0,0,0,0.4)), url('img/bg-1.jpg') no-repeat center center/cover;
            background-size: cover;
            background-position: center;
            height: 300px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            position: relative;
            margin: 2rem 2rem 0 2rem;
            border-radius: 30px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }

        .page-header-content {
            color: white;
        }

        .page-header-content h1 {
            font-family: 'Playfair Display', serif;
            font-size: 4rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .page-header-content .breadcrumb {
            font-size: 1rem;
            letter-spacing: 2px;
            font-weight: 300;
            background: rgba(255,255,255,0.2);
            padding: 0.5rem 2rem;
            display: inline-block;
            border-radius: 50px;
            backdrop-filter: blur(5px);
        }

        /* Main Container */
        .about-container {
            max-width: 1200px;
            margin: 3rem auto;
            padding: 0 2rem;
        }

        /* Story Section */
        .story-section {
            background: white;
            border-radius: 30px;
            padding: 3rem;
            margin-bottom: 3rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            border: 1px solid rgba(196, 162, 122, 0.2);
        }

        .story-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3rem;
            align-items: center;
        }

        .story-content h2 {
            font-family: 'Playfair Display', serif;
            font-size: 2.5rem;
            color: #5D4A36;
            margin-bottom: 1.5rem;
            position: relative;
            padding-bottom: 1rem;
        }

        .story-content h2::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 80px;
            height: 3px;
            background: #C4A27A;
        }

        .story-content p {
            color: #7F8C8D;
            line-height: 1.8;
            margin-bottom: 1.5rem;
            font-size: 1.1rem;
        }

        .story-content .quote {
            font-style: italic;
            font-size: 1.2rem;
            color: #8B6B4D;
            border-left: 4px solid #C4A27A;
            padding-left: 1.5rem;
            margin: 2rem 0;
            font-family: 'Playfair Display', serif;
        }

        .story-image {
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }

        .story-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .story-image:hover img {
            transform: scale(1.05);
        }

        /* Mission & Vision */
        .mission-vision {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 2rem;
            margin-bottom: 3rem;
        }

        .mission-card, .vision-card {
            background: white;
            border-radius: 30px;
            padding: 2.5rem;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            border: 1px solid rgba(196, 162, 122, 0.2);
            transition: all 0.3s ease;
        }

        .mission-card:hover, .vision-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(139, 107, 77, 0.1);
            border-color: rgba(196, 162, 122, 0.4);
        }

        .card-icon {
            width: 80px;
            height: 80px;
            background: #F8F3EE;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            border: 1px solid #C4A27A30;
        }

        .card-icon i {
            font-size: 2.5rem;
            color: #8B6B4D;
        }

        .mission-card h3, .vision-card h3 {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            color: #5D4A36;
            margin-bottom: 1rem;
        }

        .mission-card p, .vision-card p {
            color: #7F8C8D;
            line-height: 1.8;
            font-size: 1rem;
        }

        /* Facilities Grid */
        .facilities-section {
            background: white;
            border-radius: 30px;
            padding: 3rem;
            margin-bottom: 3rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            border: 1px solid rgba(196, 162, 122, 0.2);
        }

        .facilities-section h2 {
            font-family: 'Playfair Display', serif;
            font-size: 2.5rem;
            color: #5D4A36;
            text-align: center;
            margin-bottom: 3rem;
            position: relative;
            padding-bottom: 1rem;
        }

        .facilities-section h2::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 3px;
            background: #C4A27A;
        }

        .facilities-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 2rem;
        }

        .facility-item {
            text-align: center;
            padding: 1.5rem;
            background: #F8F3EE;
            border-radius: 20px;
            transition: all 0.3s ease;
            border: 1px solid transparent;
        }

        .facility-item:hover {
            transform: translateY(-5px);
            border-color: #C4A27A40;
            box-shadow: 0 10px 25px rgba(139, 107, 77, 0.1);
        }

        .facility-icon {
            width: 70px;
            height: 70px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            border: 1px solid #C4A27A30;
        }

        .facility-icon i {
            font-size: 2rem;
            color: #8B6B4D;
        }

        .facility-item h4 {
            font-family: 'Playfair Display', serif;
            color: #5D4A36;
            margin-bottom: 0.5rem;
            font-size: 1.1rem;
        }

        .facility-item p {
            color: #7F8C8D;
            font-size: 0.9rem;
            line-height: 1.5;
        }

        /* Team Section */
        .team-section {
            background: white;
            border-radius: 30px;
            padding: 3rem;
            margin-bottom: 3rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            border: 1px solid rgba(196, 162, 122, 0.2);
        }

        .team-section h2 {
            font-family: 'Playfair Display', serif;
            font-size: 2.5rem;
            color: #5D4A36;
            text-align: center;
            margin-bottom: 1rem;
        }

        .team-section .subtitle {
            text-align: center;
            color: #C4A27A;
            margin-bottom: 3rem;
            font-size: 1.1rem;
        }

        .team-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 2rem;
        }

        .team-card {
            text-align: center;
            padding: 2rem;
            background: #F8F3EE;
            border-radius: 20px;
            transition: all 0.3s ease;
            border: 1px solid transparent;
        }

        .team-card:hover {
            transform: translateY(-5px);
            border-color: #C4A27A40;
            box-shadow: 0 10px 25px rgba(139, 107, 77, 0.1);
        }

        .team-avatar {
            width: 120px;
            height: 120px;
            margin: 0 auto 1.5rem;
            background: #8B6B4D;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 3px solid #C4A27A;
        }

        .team-avatar i {
            font-size: 3.5rem;
            color: white;
        }

        .team-card h4 {
            font-family: 'Playfair Display', serif;
            color: #5D4A36;
            font-size: 1.3rem;
            margin-bottom: 0.3rem;
        }

        .team-card .position {
            color: #C4A27A;
            font-weight: 600;
            font-size: 0.9rem;
            margin-bottom: 1rem;
        }

        .team-card p {
            color: #7F8C8D;
            font-size: 0.9rem;
            line-height: 1.6;
        }

        /* Location Section */
        .location-detail {
            background: white;
            border-radius: 30px;
            padding: 3rem;
            margin-bottom: 3rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            border: 1px solid rgba(196, 162, 122, 0.2);
        }

        .location-detail h2 {
            font-family: 'Playfair Display', serif;
            font-size: 2.5rem;
            color: #5D4A36;
            text-align: center;
            margin-bottom: 3rem;
            position: relative;
            padding-bottom: 1rem;
        }

        .location-detail h2::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 3px;
            background: #C4A27A;
        }

        .location-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3rem;
        }

        .location-info {
            padding: 2rem;
            background: #F8F3EE;
            border-radius: 20px;
        }

        .info-item {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .info-item i {
            width: 40px;
            height: 40px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #8B6B4D;
            font-size: 1.2rem;
        }

        .info-item .info-content h4 {
            font-family: 'Playfair Display', serif;
            color: #5D4A36;
            margin-bottom: 0.3rem;
        }

        .info-item .info-content p {
            color: #7F8C8D;
            line-height: 1.6;
        }

        .map-placeholder {
            background: #F8F3EE;
            border-radius: 20px;
            overflow: hidden;
            height: 300px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid #C4A27A30;
        }

        .map-placeholder img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* CTA Section */
        .cta-section {
            background: linear-gradient(135deg, #8B6B4D, #5D4A36);
            border-radius: 30px;
            padding: 4rem;
            text-align: center;
            color: white;
            margin-bottom: 3rem;
        }

        .cta-section h2 {
            font-family: 'Playfair Display', serif;
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }

        .cta-section p {
            font-size: 1.1rem;
            margin-bottom: 2rem;
            opacity: 0.9;
        }

        .cta-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
        }

        .cta-primary {
            background: #C4A27A;
            color: white;
            border: none;
            padding: 1rem 2.5rem;
            border-radius: 50px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }

        .cta-primary:hover {
            background: #8B6B4D;
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        }

        .cta-secondary {
            background: transparent;
            color: white;
            border: 2px solid white;
            padding: 1rem 2.5rem;
            border-radius: 50px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }

        .cta-secondary:hover {
            background: white;
            color: #5D4A36;
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        }

        /* Footer */
        .footer {
            background: #5D4A36;
            color: white;
            padding: 3rem 2rem;
            margin-top: 3rem;
            border-radius: 30px 30px 0 0;
        }

        .footer-content {
            max-width: 1400px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 2rem;
        }

        .footer-section h3 {
            font-family: 'Playfair Display', serif;
            margin-bottom: 1.5rem;
            color: #C4A27A;
        }

        .footer-section p {
            line-height: 1.8;
            opacity: 0.8;
            font-size: 0.95rem;
        }

        .footer-section .social-links {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
        }

        .footer-section .social-links a {
            color: white;
            width: 40px;
            height: 40px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
            text-decoration: none;
        }

        .footer-section .social-links a:hover {
            background: #C4A27A;
            transform: translateY(-3px);
        }

        .footer-section ul {
            list-style: none;
        }

        .footer-section ul li {
            margin-bottom: 0.8rem;
        }

        .footer-section ul li a {
            color: white;
            text-decoration: none;
            opacity: 0.8;
            transition: opacity 0.3s;
        }

        .footer-section ul li a:hover {
            opacity: 1;
            color: #C4A27A;
        }

        .copyright {
            text-align: center;
            padding-top: 2rem;
            margin-top: 2rem;
            border-top: 1px solid rgba(255,255,255,0.1);
            opacity: 0.6;
            font-size: 0.9rem;
        }

        /* Back to Top Button */
        .back-to-top {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 50px;
            height: 50px;
            background: #C4A27A;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            cursor: pointer;
            border: none;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            transition: all 0.3s ease;
            z-index: 99;
            opacity: 0;
            visibility: hidden;
            transform: translateY(20px);
        }

        .back-to-top.show {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .back-to-top:hover {
            background: #8B6B4D;
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(139, 107, 77, 0.4);
        }

        .back-to-top i {
            transition: transform 0.3s ease;
        }

        .back-to-top:hover i {
            transform: translateY(-3px);
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(5px);
            z-index: 1000;
            justify-content: center;
            align-items: center;
            animation: fadeIn 0.3s ease;
        }

        .modal.show {
            display: flex;
        }

        .modal-content {
            background: white;
            border-radius: 30px;
            width: 90%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 30px 60px rgba(0,0,0,0.3);
            animation: slideUp 0.3s ease;
            position: relative;
        }

        .modal-header {
            padding: 2rem 2rem 1rem;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h2 {
            font-family: 'Playfair Display', serif;
            color: #5D4A36;
            font-size: 1.8rem;
        }

        .close-modal {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #C4A27A;
            transition: all 0.3s;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .close-modal:hover {
            background: #f8f3ee;
            color: #8B6B4D;
        }

        .modal-body {
            padding: 2rem;
        }

        .form-tabs {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            background: #f8f3ee;
            padding: 0.5rem;
            border-radius: 60px;
        }

        .tab-btn {
            flex: 1;
            padding: 0.9rem 0;
            border: none;
            background: transparent;
            border-radius: 40px;
            font-weight: 600;
            font-size: 1rem;
            color: #b7a483;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .tab-btn.active {
            background: white;
            color: #8B6B4D;
            box-shadow: 0 6px 16px rgba(170, 200, 150, 0.2);
        }

        .auth-form {
            display: none;
        }

        .auth-form.active {
            display: block;
        }

        .input-group {
            margin-bottom: 1.5rem;
        }

        .input-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: #5D4A36;
        }

        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-wrapper i:first-child {
            position: absolute;
            left: 15px;
            color: #C4A27A;
            z-index: 2;
        }

        .input-wrapper input {
            width: 100%;
            padding: 1rem 1rem 1rem 3rem;
            border: 2px solid #f0e8dd;
            border-radius: 15px;
            font-size: 1rem;
            background: white;
            transition: all 0.3s ease;
            color: #2c3e50;
        }

        .input-wrapper input:focus {
            outline: none;
            border-color: #C4A27A;
            box-shadow: 0 8px 18px -12px #8B6B4D;
        }

        .toggle-password {
            position: absolute;
            right: 15px;
            cursor: pointer;
            color: #C4A27A;
            z-index: 2;
        }

        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 1.5rem 0 2rem;
        }

        .remember-me {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #5D4A36;
            cursor: pointer;
        }

        .remember-me input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: #8B6B4D;
        }

        .forgot-link {
            color: #C4A27A;
            text-decoration: none;
            font-weight: 500;
        }

        .auth-btn {
            width: 100%;
            padding: 1.2rem;
            background: #8B6B4D;
            border: none;
            border-radius: 15px;
            color: white;
            font-weight: 700;
            font-size: 1.1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            position: relative;
        }

        .auth-btn:hover {
            background: #6B4F37;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(139, 107, 77, 0.3);
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes slideUp {
            from {
                transform: translateY(50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .facilities-grid {
                grid-template-columns: repeat(3, 1fr);
            }
            
            .team-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .page-header-content h1 {
                font-size: 2.5rem;
            }

            .story-grid {
                grid-template-columns: 1fr;
            }

            .mission-vision {
                grid-template-columns: 1fr;
            }

            .facilities-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .team-grid {
                grid-template-columns: 1fr;
            }

            .location-grid {
                grid-template-columns: 1fr;
            }

            .footer-content {
                grid-template-columns: 1fr;
                text-align: center;
            }

            .footer-section .social-links {
                justify-content: center;
            }

            .cta-buttons {
                flex-direction: column;
            }

            .hotel-nav {
                flex-direction: column;
                gap: 1rem;
            }

            .nav-links {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .back-to-top {
                bottom: 20px;
                right: 20px;
                width: 40px;
                height: 40px;
                font-size: 1.2rem;
            }
            
            .toast-container {
                max-width: 300px;
                right: 10px;
                top: 10px;
            }
        }

        @media (max-width: 480px) {
            .facilities-grid {
                grid-template-columns: 1fr;
            }

            .story-section, .facilities-section, .team-section, .location-detail, .cta-section {
                padding: 2rem;
            }

            .page-header {
                margin: 1rem 1rem 0 1rem;
                height: 250px;
            }
            
            .back-to-top {
                bottom: 15px;
                right: 15px;
                width: 35px;
                height: 35px;
                font-size: 1rem;
            }
            
            .toast-container {
                max-width: 280px;
            }
        }
    </style>
</head>
<body>
    <!-- Toast Notification Container -->
    <div id="toastContainer" class="toast-container"></div>

    <!-- Header -->
    <header class="hotel-header">
        <div class="hotel-nav">
            <div class="logo-area">
                <img src="img/logo.png" alt="Tuburan 360 Logo" class="logo-image" onerror="this.style.display='none'">
                <div class="logo-text">
                    <div class="hotel-logo">
                        TUBURAN 360
                        <span>RESTAURANT & SUNSET VIEWDECK</span>
                    </div>
                </div>
            </div>
            <div class="nav-links">
                <a href="index.php">HOME</a>
                <a href="about.php" class="active">ABOUT</a>
                <a href="gallery.php">GALLERY</a>
                <a href="contact.php">CONTACT</a>
                <button class="book-now-btn" id="bookNowBtn"><i class="fas fa-user"></i> SIGN IN</button>
            </div>
        </div>
    </header>

    <!-- Page Header -->
    <div class="page-header">
        <div class="page-header-content">
            <h1>ABOUT TUBURAN 360</h1>
            <div class="breadcrumb">
                <span>HOME</span> <i class="fas fa-chevron-right" style="font-size: 0.8rem; margin: 0 0.5rem;"></i> 
                <span>ABOUT US</span>
            </div>
        </div>
    </div>

    <!-- Main Container -->
    <div class="about-container">
        <!-- Story Section -->
        <div class="story-section">
            <div class="story-grid">
                <div class="story-content">
                    <h2>Our Story</h2>
                    <p>Nestled in the heart of Barangay Kabangkalan, Tuburan, Cebu, Tuburan 360 was born from a vision to share the breathtaking beauty of our mountains with the world. What started as a dream to create a peaceful mountain retreat has blossomed into one of Cebu's most beloved destinations.</p>
                    <p>Owned and developed by Hon. Mayor Democrito "Aljun" Diamante, Tuburan 360 opened its doors in 2023 with a simple mission: to offer visitors a place where they can escape the hustle and bustle of city life and reconnect with nature. The name "360" comes from the panoramic 360-degree views that greet every visitor – lush mountains stretching to the horizon, with glimpses of the coastline and even Negros Island on clear days.</p>
                    <div class="quote">
                        "We wanted to create a place where families, friends, and travelers can come together to experience the true beauty of Tuburan – our mountains, our coffee, and our hospitality."
                    </div>
                    <p>Today, Tuburan 360 has grown into a complete mountain destination featuring a restaurant serving delicious Filipino cuisine, cozy rooms for overnight stays, a cafe serving homegrown Tuburan coffee, and various activities for all ages. With Phase 1 complete and Phase 2 (featuring villas and camping areas) underway, we continue to grow while staying true to our roots.</p>
                </div>
                <div class="story-image">
                    <img src="img/about-story.jpg" alt="Tuburan 360 Mountain View" onerror="this.src='https://via.placeholder.com/600x400?text=Tuburan+360'">
                </div>
            </div>
        </div>

        <!-- Mission & Vision -->
        <div class="mission-vision">
            <div class="mission-card">
                <div class="card-icon">
                    <i class="fas fa-bullseye"></i>
                </div>
                <h3>Our Mission</h3>
                <p>To provide an unforgettable mountain experience that showcases the natural beauty of Tuburan, promotes local culture and products, and creates lasting memories for every visitor while supporting the local community and preserving our environment.</p>
            </div>
            <div class="vision-card">
                <div class="card-icon">
                    <i class="fas fa-eye"></i>
                </div>
                <h3>Our Vision</h3>
                <p>To become the premier mountain destination in Cebu, known for exceptional hospitality, sustainable tourism practices, and a complete mountain experience that includes dining, accommodation, and adventure activities for all ages.</p>
            </div>
        </div>

        <!-- Facilities/Activities -->
        <div class="facilities-section">
            <h2>What We Offer</h2>
            <div class="facilities-grid">
                <div class="facility-item">
                    <div class="facility-icon">
                        <i class="fas fa-bed"></i>
                    </div>
                    <h4>Rooms</h4>
                    <p>Cozy accommodations with panoramic 360° views</p>
                </div>
                <div class="facility-item">
                    <div class="facility-icon">
                        <i class="fas fa-utensils"></i>
                    </div>
                    <h4>Restaurant</h4>
                    <p>Delicious Filipino cuisine with breathtaking mountain views</p>
                </div>
                <div class="facility-item">
                    <div class="facility-icon">
                        <i class="fas fa-coffee"></i>
                    </div>
                    <h4>Cafe</h4>
                    <p>Homegrown Tuburan coffee and fresh pastries</p>
                </div>
                <div class="facility-item">
                    <div class="facility-icon">
                        <i class="fas fa-fish"></i>
                    </div>
                    <h4>FishPond</h4>
                    <p>Relaxing fish pond and catch-and-release fishing</p>
                </div>
                <div class="facility-item">
                    <div class="facility-icon">
                        <i class="fas fa-tree"></i>
                    </div>
                    <h4>Bamboo Kingdom</h4>
                    <p>Walk through beautiful bamboo groves and gardens</p>
                </div>
                <div class="facility-item">
                    <div class="facility-icon">
                        <i class="fas fa-seedling"></i>
                    </div>
                    <h4>Coffee Farm</h4>
                    <p>Tour our coffee plantation and learn about processing</p>
                </div>
                <div class="facility-item">
                    <div class="facility-icon">
                        <i class="fas fa-gift"></i>
                    </div>
                    <h4>Souvenir Shop</h4>
                    <p>Local crafts, coffee beans, and memorabilia</p>
                </div>
                <div class="facility-item">
                    <div class="facility-icon">
                        <i class="fas fa-fire"></i>
                    </div>
                    <h4>Bonfire</h4>
                    <p>Evening bonfire sessions with stories and music</p>
                </div>
                <div class="facility-item">
                    <div class="facility-icon">
                        <i class="fas fa-motorcycle"></i>
                    </div>
                    <h4>ATV Rides</h4>
                    <p>Adventure trails through mountain terrain</p>
                </div>
                <div class="facility-item">
                    <div class="facility-icon">
                        <i class="fas fa-hiking"></i>
                    </div>
                    <h4>Hiking</h4>
                    <p>Guided hikes to nearby peaks and waterfalls</p>
                </div>
                <div class="facility-item">
                    <div class="facility-icon">
                        <i class="fas fa-campground"></i>
                    </div>
                    <h4>Camping</h4>
                    <p>Overnight camping under the stars</p>
                </div>
                <div class="facility-item">
                    <div class="facility-icon">
                        <i class="fas fa-mountain"></i>
                    </div>
                    <h4>360° Viewdeck</h4>
                    <p>Breathtaking panoramic mountain and coastline views</p>
                </div>
            </div>
        </div>

        <!-- Location Details -->
        <div class="location-detail">
            <h2>Location & Directions</h2>
            <div class="location-grid">
                <div class="location-info">
                    <div class="info-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <div class="info-content">
                            <h4>Address</h4>
                            <p>Sitio Labangon, Kabangkalan, Tuburan, Cebu, Philippines 6043</p>
                        </div>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-road"></i>
                        <div class="info-content">
                            <h4>Distance</h4>
                            <p>9.2 km from Tuburan Municipal Hall • Approximately 20-25 minute drive</p>
                        </div>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-car"></i>
                        <div class="info-content">
                            <h4>Getting There</h4>
                            <p>From Cebu City, take a bus to Tuburan (approximately 2.5-3 hours). From Tuburan town proper, take a habal-habal or tricycle to Barangay Kabangkalan.</p>
                        </div>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-clock"></i>
                        <div class="info-content">
                            <h4>Operating Hours</h4>
                            <p>Daily: 9:00 AM - 8:00 PM</p>
                        </div>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-phone-alt"></i>
                        <div class="info-content">
                            <h4>Contact</h4>
                            <p>+63 (19) 371-7254<br>tuburan360@gmail.com</p>
                        </div>
                    </div>
                </div>
                <div class="map-placeholder">
                    <iframe 
                        src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3925.123456789!2d123.8765432!3d10.3456789!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x0!2zMTDCsDIwJzQ0LjUiTiAxMjPCsDUyJzM2LjgiRQ!5e0!3m2!1sen!2sph!4v1234567890"
                        width="100%" 
                        height="100%" 
                        style="border:0;" 
                        allowfullscreen="" 
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade">
                    </iframe>
                </div>
            </div>
        </div>

        <!-- CTA Section -->
        <div class="cta-section">
            <h2>Ready to Experience Tuburan 360?</h2>
            <p>Come and witness the breathtaking views, savor our homegrown coffee, and create unforgettable memories.</p>
            <div class="cta-buttons">
                <?php if ($isLoggedIn): ?>
                    <a href="dashboard.php" class="cta-primary"><i class="fas fa-calendar-check"></i> Book Your Visit</a>
                <?php else: ?>
                    <button class="cta-primary" id="ctaBookBtn"><i class="fas fa-calendar-check"></i> Book Your Visit</button>
                <?php endif; ?>
                <a href="gallery.php" class="cta-secondary"><i class="fas fa-images"></i> View Gallery</a>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-content">
            <div class="footer-section">
                <h3>TUBURAN 360</h3>
                <p>Where mountains meet the sky. Experience breathtaking 360-degree views, homegrown coffee, and unforgettable mountain adventures.</p>
                <div class="social-links">
                    <a href="https://www.facebook.com/tuburan360"><i class="fab fa-facebook-f"></i></a>
                    <a href="https://www.instagram.com/tuburan360cebu?utm_source=ig_web_button_share_sheet&igsh=ZDNlZDc0MzIxNw=="><i class="fab fa-instagram"></i></a>
                    <a href="https://www.tiktok.com/@tuburan.360?_r=1&_t=ZS-94jLegx37TO"><i class="fab fa-tiktok"></i></a>
                </div>
            </div>
            <div class="footer-section">
                <h3>Quick Links</h3>
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="about.php">About Us</a></li>
                    <li><a href="gallery.php">Gallery</a></li>
                    <li><a href="contact.php">Contact</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h3>Contact Info</h3>
                <ul>
                    <li><i class="fas fa-map-marker-alt"></i> Brgy. Kabangkalan, Tuburan, Cebu</li>
                    <li><i class="fas fa-phone-alt"></i> +63 (19) 317-7254</li>
                    <li><i class="fas fa-envelope"></i> tuburan360@gmail.com</li>
                    <li><i class="fas fa-clock"></i> Daily: 9AM - 8PM</li>
                </ul>
            </div>
        </div>
        <div class="copyright">
            &copy; 2026 Tuburan 360. All rights reserved. | Restaurant & Sunset Viewdeck
        </div>
    </footer>

    <!-- Back to Top Button -->
    <button class="back-to-top" id="backToTopBtn" aria-label="Back to Top">
        <i class="fas fa-arrow-up"></i>
    </button>

    <!-- Login/Register Modal -->
    <div class="modal" id="authModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Welcome to Tuburan 360</h2>
                <button class="close-modal" id="closeModalBtn"><i class="fas fa-times"></i></button>
            </div>
            <div class="modal-body">
                <div class="form-tabs">
                    <button class="tab-btn active" id="loginTab"><i class="fas fa-sign-in-alt"></i> Log In</button>
                    <button class="tab-btn" id="registerTab"><i class="fas fa-user-plus"></i> Register</button>
                </div>

                <div id="messageContainer"></div>

                <!-- Login Form -->
                <div id="loginForm" class="auth-form active">
                    <form id="loginFormElement">
                        <div class="input-group">
                            <label>Email Address</label>
                            <div class="input-wrapper">
                                <i class="far fa-envelope"></i>
                                <input type="email" id="loginEmail" name="email" placeholder="your@email.com" required>
                            </div>
                        </div>

                        <div class="input-group">
                            <label>Password</label>
                            <div class="input-wrapper">
                                <i class="fas fa-lock"></i>
                                <input type="password" id="loginPassword" name="password" placeholder="••••••••" required>
                                <i class="fas fa-eye toggle-password" data-target="loginPassword"></i>
                            </div>
                        </div>

                        <div class="form-options">
                            <label class="remember-me">
                                <input type="checkbox" name="remember" checked> Remember me
                            </label>
                            <a href="#" class="forgot-link" id="forgotPassword">Forgot password?</a>
                        </div>

                        <button type="submit" class="auth-btn" id="loginBtn">
                            <span>Log In</span>
                            <div class="btn-loader"></div>
                        </button>
                    </form>
                </div>

                <!-- Register Form -->
                <div id="registerForm" class="auth-form">
                    <form id="registerFormElement">
                        <div class="input-group">
                            <label>Full Name</label>
                            <div class="input-wrapper">
                                <i class="far fa-user"></i>
                                <input type="text" id="regName" name="full_name" placeholder="John Doe" required>
                            </div>
                        </div>

                        <div class="input-group">
                            <label>Email Address</label>
                            <div class="input-wrapper">
                                <i class="far fa-envelope"></i>
                                <input type="email" id="regEmail" name="email" placeholder="your@email.com" required>
                            </div>
                        </div>

                        <div class="input-group">
                            <label>Phone Number</label>
                            <div class="input-wrapper">
                                <i class="fas fa-phone"></i>
                                <input type="tel" id="regPhone" name="phone" placeholder="+63 XXX XXX XXXX">
                            </div>
                        </div>

                        <div class="input-group">
                            <label>Password</label>
                            <div class="input-wrapper">
                                <i class="fas fa-lock"></i>
                                <input type="password" id="regPassword" name="password" placeholder="Create a password" required>
                                <i class="fas fa-eye toggle-password" data-target="regPassword"></i>
                            </div>
                        </div>

                        <div class="input-group">
                            <label>Confirm Password</label>
                            <div class="input-wrapper">
                                <i class="fas fa-check-circle"></i>
                                <input type="password" id="regConfirmPassword" name="confirm_password" placeholder="Re-enter password" required>
                                <i class="fas fa-eye toggle-password" data-target="regConfirmPassword"></i>
                            </div>
                        </div>

                        <div class="form-options">
                            <label class="remember-me">
                                <input type="checkbox" id="termsCheckbox" name="terms" required> I accept the <a href="#">Terms</a> and <a href="#">Privacy</a>
                            </label>
                        </div>

                        <button type="submit" class="auth-btn" id="registerBtn">
                            <span>Create Account</span>
                            <div class="btn-loader"></div>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
    // Toast notification system
    function showToast(message, type = 'info', duration = 5000) {
        const container = document.getElementById('toastContainer');
        
        const icons = {
            success: 'fa-check-circle',
            error: 'fa-exclamation-circle'
        };
        
        const titles = {
            success: 'Success',
            error: 'Error'
        };
        
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.innerHTML = `
            <div class="toast-icon">
                <i class="fas ${icons[type] || 'fa-info-circle'}"></i>
            </div>
            <div class="toast-content">
                <div class="toast-title">${titles[type] || 'Notification'}</div>
                <div class="toast-message">${message}</div>
            </div>
            <button class="toast-close" onclick="this.parentElement.remove()">
                <i class="fas fa-times"></i>
            </button>
            <div class="toast-progress"></div>
        `;
        
        container.appendChild(toast);
        
        setTimeout(() => {
            if (toast.parentNode) {
                toast.classList.add('hiding');
                setTimeout(() => {
                    if (toast.parentNode) {
                        toast.remove();
                    }
                }, 300);
            }
        }, duration);
    }

    // Back to Top Button Functionality
    const backToTopBtn = document.getElementById('backToTopBtn');

    window.addEventListener('scroll', function() {
        if (window.pageYOffset > 300) {
            backToTopBtn.classList.add('show');
        } else {
            backToTopBtn.classList.remove('show');
        }
    });

    backToTopBtn.addEventListener('click', function() {
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    });

    document.addEventListener('DOMContentLoaded', function() {
        // Modal elements
        const modal = document.getElementById('authModal');
        const bookNowBtn = document.getElementById('bookNowBtn');
        const ctaBookBtn = document.getElementById('ctaBookBtn');
        const closeModalBtn = document.getElementById('closeModalBtn');
        const messageContainer = document.getElementById('messageContainer');
        
        // Form elements
        const loginTab = document.getElementById('loginTab');
        const registerTab = document.getElementById('registerTab');
        const loginForm = document.getElementById('loginForm');
        const registerForm = document.getElementById('registerForm');
        
        // Open modal
        function openModal() {
            if (!modal) return;
            modal.classList.add('show');
            document.body.style.overflow = 'hidden';
        }
        
        // Close modal
        function closeModal() {
            if (!modal) return;
            modal.classList.remove('show');
            document.body.style.overflow = 'auto';
            clearMessages();
        }
        
        if (bookNowBtn) bookNowBtn.addEventListener('click', openModal);
        if (ctaBookBtn) ctaBookBtn.addEventListener('click', openModal);
        if (closeModalBtn) closeModalBtn.addEventListener('click', closeModal);
        
        // Close modal when clicking outside
        window.addEventListener('click', function(e) {
            if (e.target === modal) {
                closeModal();
            }
        });
        
        // Tab switching
        if (loginTab && registerTab) {
            loginTab.addEventListener('click', function() {
                loginTab.classList.add('active');
                registerTab.classList.remove('active');
                loginForm.classList.add('active');
                registerForm.classList.remove('active');
                clearMessages();
            });
            
            registerTab.addEventListener('click', function() {
                registerTab.classList.add('active');
                loginTab.classList.remove('active');
                registerForm.classList.add('active');
                loginForm.classList.remove('active');
                clearMessages();
            });
        }
        
        // Toggle password visibility
        document.querySelectorAll('.toggle-password').forEach(icon => {
            icon.addEventListener('click', function() {
                const targetId = this.getAttribute('data-target');
                const input = document.getElementById(targetId);
                if (input) {
                    input.type = input.type === 'password' ? 'text' : 'password';
                    this.classList.toggle('fa-eye');
                    this.classList.toggle('fa-eye-slash');
                }
            });
        });
        
        function showMessage(type, text) {
            // Use toast notifications instead of inline alerts
            showToast(text, type);
        }
        
        function clearMessages() {
            if (messageContainer) messageContainer.innerHTML = '';
        }
        
        function setButtonLoading(btn, loading) {
            if (!btn) return;
            if (loading) {
                btn.classList.add('loading');
                btn.disabled = true;
                const loader = btn.querySelector('.btn-loader') || document.createElement('div');
                loader.className = 'btn-loader';
                btn.appendChild(loader);
            } else {
                btn.classList.remove('loading');
                btn.disabled = false;
                const loader = btn.querySelector('.btn-loader');
                if (loader) loader.remove();
            }
        }
        
        // Register form submission
        const registerFormElement = document.getElementById('registerFormElement');
        if (registerFormElement) {
            registerFormElement.addEventListener('submit', async function(e) {
                e.preventDefault();
                
                const formData = new FormData(this);
                const registerBtn = document.getElementById('registerBtn');
                const regPassword = document.getElementById('regPassword');
                const regConfirmPassword = document.getElementById('regConfirmPassword');
                const termsCheckbox = document.getElementById('termsCheckbox');
                
                // Validation
                if (regPassword.value !== regConfirmPassword.value) {
                    showMessage('error', 'Passwords do not match!');
                    return;
                }
                
                if (regPassword.value.length < 6) {
                    showMessage('error', 'Password must be at least 6 characters!');
                    return;
                }
                
                if (!termsCheckbox.checked) {
                    showMessage('error', 'You must accept the Terms & Conditions!');
                    return;
                }
                
                setButtonLoading(registerBtn, true);
                clearMessages();
                
                try {
                    const response = await fetch('register.php', {
                        method: 'POST',
                        body: formData
                    });
                    
                    const data = await response.json();
                    
                    if (data.success) {
                        showMessage('success', data.message);
                        this.reset();
                        setTimeout(() => {
                            loginTab.click();
                            document.getElementById('loginEmail').value = document.getElementById('regEmail').value;
                        }, 2000);
                    } else {
                        showMessage('error', data.message);
                    }
                } catch (error) {
                    showMessage('error', 'Connection error. Please try again.');
                } finally {
                    setButtonLoading(registerBtn, false);
                }
            });
        }
        
        // Login form submission
        const loginFormElement = document.getElementById('loginFormElement');
        if (loginFormElement) {
            loginFormElement.addEventListener('submit', async function(e) {
                e.preventDefault();
                
                const formData = new FormData(this);
                const loginBtn = document.getElementById('loginBtn');
                
                setButtonLoading(loginBtn, true);
                clearMessages();
                
                try {
                    const response = await fetch('login.php', {
                        method: 'POST',
                        body: formData
                    });
                    
                    const data = await response.json();
                    
                    if (data.success) {
                        showMessage('success', data.message);
                        if (data.redirect) {
                            setTimeout(() => {
                                window.location.href = data.redirect;
                            }, 1500);
                        }
                    } else {
                        showMessage('error', data.message);
                    }
                } catch (error) {
                    showMessage('error', 'Connection error. Please try again.');
                } finally {
                    setButtonLoading(loginBtn, false);
                }
            });
        }
        
        // Forgot password
        const forgotLink = document.getElementById('forgotPassword');
        if (forgotLink) {
            forgotLink.addEventListener('click', function(e) {
                e.preventDefault();
                const email = document.getElementById('loginEmail').value;
                if (email) {
                    showMessage('success', `Password reset link sent to ${email}`);
                } else {
                    showMessage('error', 'Please enter your email address first');
                }
            });
        }

        // Logo error fallback
        const logoImage = document.querySelector('.logo-image');
        if (logoImage) {
            logoImage.addEventListener('error', function() {
                this.style.display = 'none';
            });
        }
    });
    </script>
</body>
</html>