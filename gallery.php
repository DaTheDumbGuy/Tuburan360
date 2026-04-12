<?php
// gallery.php
session_start();
$isLoggedIn = isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;

// F&B Menu Photos - Separate section with single card carousel
$fb_menu_photos = [
    'img/menu-1.jpg',
    'img/menu-2.jpg',
    'img/menu-3.jpg',
    'img/menu-4.jpg',
    'img/menu-5.jpg',
    'img/menu-6.jpg',
    'img/menu-7.jpg',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tuburan 360 · Gallery</title>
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
        .gallery-container {
            max-width: 1400px;
            margin: 3rem auto;
            padding: 0 2rem;
        }

        /* Gallery Filter */
        .gallery-filter {
            display: flex;
            justify-content: center;
            gap: 1rem;
            margin-bottom: 3rem;
            flex-wrap: wrap;
        }

        .filter-btn {
            background: white;
            border: 1px solid #C4A27A40;
            padding: 0.8rem 2rem;
            border-radius: 40px;
            font-weight: 500;
            color: #5D4A36;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 0.95rem;
        }

        .filter-btn:hover {
            background: #8B6B4D;
            color: white;
            border-color: #8B6B4D;
            transform: translateY(-2px);
        }

        .filter-btn.active {
            background: #8B6B4D;
            color: white;
            border-color: #8B6B4D;
        }

        /* Gallery Grid */
        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.5rem;
            margin-bottom: 3rem;
        }

        .gallery-item {
            position: relative;
            border-radius: 20px;
            overflow: hidden;
            cursor: pointer;
            box-shadow: 0 10px 20px rgba(0,0,0,0.05);
            transition: all 0.3s;
            aspect-ratio: 1 / 1;
        }

        .gallery-item:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(139, 107, 77, 0.2);
        }

        .gallery-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s;
        }

        .gallery-item:hover img {
            transform: scale(1.1);
        }

        .gallery-overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: linear-gradient(to top, rgba(0,0,0,0.8), transparent);
            color: white;
            padding: 1.5rem 1rem 1rem;
            transform: translateY(100%);
            transition: transform 0.3s;
        }

        .gallery-item:hover .gallery-overlay {
            transform: translateY(0);
        }

        .gallery-overlay h3 {
            font-family: 'Playfair Display', serif;
            font-size: 1.2rem;
            margin-bottom: 0.3rem;
        }

        .gallery-overlay p {
            font-size: 0.85rem;
            opacity: 0.8;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .gallery-overlay i {
            color: #C4A27A;
        }

        /* ===== F&B MENU SECTION - SMALLER CARD CAROUSEL ===== */
        .menu-section {
            margin: 3rem 0;
            background: white;
            border-radius: 25px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            border: 1px solid rgba(196, 162, 122, 0.2);
        }

        .menu-section h2 {
            font-family: 'Playfair Display', serif;
            font-size: 2rem;
            color: #5D4A36;
            text-align: center;
            margin-bottom: 1.5rem;
            position: relative;
            padding-bottom: 0.8rem;
        }

        .menu-section h2::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: linear-gradient(135deg, #8B6B4D, #C4A27A);
            border-radius: 2px;
        }

        .menu-carousel {
            max-width: 350px;
            margin: 0 auto;
            position: relative;
        }

        .menu-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
            border: 1px solid rgba(196, 162, 122, 0.2);
            transition: all 0.3s;
            cursor: pointer;
        }

        .menu-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 30px rgba(139, 107, 77, 0.15);
        }

        .menu-card-image {
            aspect-ratio: 1 / 1;
            width: 100%;
            overflow: hidden;
        }

        .menu-card-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.4s;
        }

        .menu-card:hover .menu-card-image img {
            transform: scale(1.03);
        }

        .menu-card-content {
            padding: 1rem;
            text-align: center;
            border-top: 1px solid rgba(196, 162, 122, 0.2);
        }

        .menu-card-content h3 {
            font-family: 'Playfair Display', serif;
            color: #5D4A36;
            font-size: 1rem;
            margin-bottom: 0.2rem;
        }

        .menu-card-content p {
            color: #7F8C8D;
            font-size: 0.8rem;
        }

        .menu-counter {
            text-align: center;
            margin-top: 0.8rem;
            color: #7F8C8D;
            font-size: 0.85rem;
        }

        .menu-counter span {
            font-weight: 600;
            color: #8B6B4D;
        }

        .menu-nav {
            display: flex;
            justify-content: center;
            gap: 0.8rem;
            margin-top: 1rem;
        }

        .menu-nav-btn {
            background: white;
            border: 1px solid rgba(196, 162, 122, 0.3);
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s;
            color: #8B6B4D;
            font-size: 0.95rem;
            box-shadow: 0 3px 8px rgba(0,0,0,0.05);
        }

        .menu-nav-btn:hover {
            background: linear-gradient(135deg, #8B6B4D, #C4A27A);
            color: white;
            transform: scale(1.05);
        }

        .menu-dots {
            display: flex;
            justify-content: center;
            gap: 0.4rem;
            margin-top: 0.8rem;
        }

        .menu-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #F0E6DD;
            cursor: pointer;
            transition: all 0.3s;
        }

        .menu-dot.active {
            background: #8B6B4D;
            transform: scale(1.2);
        }

        .menu-dot:hover {
            background: #C4A27A;
        }

        /* Menu Lightbox */
        .menu-lightbox {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.95);
            z-index: 3000;
            justify-content: center;
            align-items: center;
            backdrop-filter: blur(10px);
        }

        .menu-lightbox.show {
            display: flex;
        }

        .menu-lightbox-content {
            position: relative;
            max-width: 80%;
            max-height: 80vh;
            animation: zoomIn 0.3s ease;
        }

        .menu-lightbox-content img {
            max-width: 100%;
            max-height: 70vh;
            border-radius: 8px;
            box-shadow: 0 15px 30px rgba(0,0,0,0.4);
        }

        .menu-lightbox-close {
            position: absolute;
            top: -40px;
            right: -40px;
            background: white;
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            font-size: 1.3rem;
            cursor: pointer;
            color: #8B6B4D;
            transition: all 0.3s;
            z-index: 3001;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 3px 10px rgba(0,0,0,0.2);
        }

        .menu-lightbox-close:hover {
            background: #8B6B4D;
            color: white;
            transform: rotate(90deg);
        }

        .menu-lightbox-nav {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(255,255,255,0.2);
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            font-size: 1.3rem;
            cursor: pointer;
            color: white;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(5px);
            z-index: 3001;
        }

        .menu-lightbox-nav:hover {
            background: #C4A27A;
            color: white;
        }

        .menu-lightbox-nav.prev {
            left: 10px;
        }

        .menu-lightbox-nav.next {
            right: 10px;
        }

        /* Lightbox Modal */
        .lightbox {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.95);
            z-index: 2000;
            justify-content: center;
            align-items: center;
            backdrop-filter: blur(10px);
        }

        .lightbox.show {
            display: flex;
        }

        .lightbox-content {
            position: relative;
            max-width: 80%;
            max-height: 80vh;
            animation: zoomIn 0.3s ease;
        }

        .lightbox-content img {
            max-width: 100%;
            max-height: 70vh;
            object-fit: contain;
            border-radius: 10px;
            box-shadow: 0 15px 30px rgba(0,0,0,0.4);
        }

        .lightbox-close {
            position: absolute;
            top: -40px;
            right: -40px;
            background: white;
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            font-size: 1.2rem;
            cursor: pointer;
            color: #8B6B4D;
            transition: all 0.3s;
            z-index: 2001;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 3px 10px rgba(0,0,0,0.2);
        }

        .lightbox-close:hover {
            background: #8B6B4D;
            color: white;
            transform: rotate(90deg);
        }

        .lightbox-nav {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(255,255,255,0.2);
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            font-size: 1.2rem;
            cursor: pointer;
            color: white;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(5px);
            z-index: 2001;
        }

        .lightbox-nav:hover {
            background: #C4A27A;
            color: white;
        }

        .lightbox-nav.prev {
            left: 10px;
        }

        .lightbox-nav.next {
            right: 10px;
        }

        .lightbox-caption {
            position: absolute;
            bottom: -50px;
            left: 0;
            right: 0;
            text-align: center;
            color: white;
            font-size: 1rem;
            background: rgba(0,0,0,0.5);
            padding: 0.8rem;
            border-radius: 30px;
            max-width: 80%;
            margin: 0 auto;
            backdrop-filter: blur(5px);
        }

        .lightbox-caption h3 {
            font-family: 'Playfair Display', serif;
            color: #C4A27A;
            margin-bottom: 0.3rem;
        }

        .lightbox-caption p {
            opacity: 0.8;
        }

        /* Video Section - With Actual Image Thumbnail */
        .video-section {
            background: white;
            border-radius: 25px;
            padding: 2rem;
            margin: 3rem 0;
            border: 1px solid rgba(196, 162, 122, 0.2);
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        }

        .video-section h2 {
            font-family: 'Playfair Display', serif;
            font-size: 2rem;
            color: #5D4A36;
            text-align: center;
            margin-bottom: 0.5rem;
        }

        .video-section .subtitle {
            text-align: center;
            color: #7F8C8D;
            margin-bottom: 2rem;
            font-size: 1rem;
        }

        .video-wrapper {
            display: flex;
            justify-content: center;
            align-items: center;
            max-width: 500px;
            margin: 0 auto;
        }

        .video-card {
            background: #F8F3EE;
            border-radius: 16px;
            overflow: hidden;
            transition: all 0.3s;
            width: 100%;
            max-width: 450px;
            box-shadow: 0 10px 20px rgba(139, 107, 77, 0.1);
        }

        .video-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(139, 107, 77, 0.15);
        }

        .video-thumbnail {
            position: relative;
            aspect-ratio: 16 / 9;
            overflow: hidden;
            cursor: pointer;
        }

        .video-thumbnail img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.4s;
        }

        .video-thumbnail:hover img {
            transform: scale(1.05);
        }

        .play-button {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 50px;
            height: 50px;
            background: rgba(196, 162, 122, 0.9);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.3rem;
            transition: all 0.3s;
            box-shadow: 0 3px 15px rgba(0,0,0,0.2);
        }

        .video-thumbnail:hover .play-button {
            background: #8B6B4D;
            transform: translate(-50%, -50%) scale(1.05);
            box-shadow: 0 5px 20px rgba(139, 107, 77, 0.3);
        }

        .video-info {
            padding: 1.2rem;
            text-align: center;
        }

        .video-info h3 {
            font-family: 'Playfair Display', serif;
            color: #5D4A36;
            margin-bottom: 0.3rem;
            font-size: 1.1rem;
        }

        .video-info p {
            color: #7F8C8D;
            font-size: 0.85rem;
            line-height: 1.5;
        }

        /* CTA Section */
        .cta-section {
            background: linear-gradient(135deg, #8B6B4D, #5D4A36);
            border-radius: 30px;
            padding: 3rem;
            text-align: center;
            color: white;
            margin-bottom: 3rem;
        }

        .cta-section h2 {
            font-family: 'Playfair Display', serif;
            font-size: 2rem;
            margin-bottom: 0.8rem;
        }

        .cta-section p {
            font-size: 1rem;
            margin-bottom: 1.5rem;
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
            padding: 0.8rem 2rem;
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
            padding: 0.8rem 2rem;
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

        @keyframes zoomIn {
            from {
                transform: scale(0.5);
                opacity: 0;
            }
            to {
                transform: scale(1);
                opacity: 1;
            }
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .gallery-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        @media (max-width: 1024px) {
            .lightbox-close,
            .menu-lightbox-close {
                top: -30px;
                right: 10px;
            }
            
            .lightbox-nav,
            .menu-lightbox-nav {
                width: 35px;
                height: 35px;
                font-size: 1rem;
            }
            
            .lightbox-content,
            .menu-lightbox-content {
                max-width: 85%;
            }
            
            .lightbox-caption {
                bottom: -60px;
                max-width: 90%;
            }
        }

        @media (max-width: 768px) {
            .page-header-content h1 {
                font-size: 2.5rem;
            }

            .gallery-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .lightbox-nav,
            .menu-lightbox-nav {
                width: 35px;
                height: 35px;
                font-size: 1rem;
            }
            
            .lightbox-close,
            .menu-lightbox-close {
                top: 10px;
                right: 10px;
                width: 35px;
                height: 35px;
                font-size: 1rem;
            }
            
            .lightbox-content,
            .menu-lightbox-content {
                max-width: 90%;
            }
            
            .lightbox-caption {
                bottom: -70px;
                max-width: 95%;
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

            .footer-content {
                grid-template-columns: 1fr;
                text-align: center;
            }

            .footer-section .social-links {
                justify-content: center;
            }

            .menu-section {
                padding: 1.5rem;
            }

            .menu-section h2 {
                font-size: 1.5rem;
            }

            .video-section {
                padding: 1.5rem;
            }

            .video-section h2 {
                font-size: 1.5rem;
            }
            
            .video-wrapper {
                max-width: 100%;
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
            .gallery-grid {
                grid-template-columns: 1fr;
            }

            .page-header {
                margin: 1rem 1rem 0 1rem;
                height: 250px;
            }

            .gallery-filter {
                flex-direction: column;
                padding: 0 2rem;
            }

            .filter-btn {
                width: 100%;
            }

            .play-button {
                width: 40px;
                height: 40px;
                font-size: 1rem;
            }
            
            .menu-carousel {
                max-width: 280px;
            }
            
            .back-to-top {
                bottom: 15px;
                right: 15px;
                width: 35px;
                height: 35px;
                font-size: 1rem;
            }
            
            .lightbox-nav,
            .menu-lightbox-nav {
                width: 30px;
                height: 30px;
                font-size: 0.9rem;
            }
            
            .lightbox-close,
            .menu-lightbox-close {
                top: 5px;
                right: 5px;
                width: 30px;
                height: 30px;
                font-size: 0.9rem;
            }
            
            .lightbox-caption {
                bottom: -80px;
                padding: 0.5rem;
                font-size: 0.85rem;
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
                <a href="about.php">ABOUT</a>
                <a href="gallery.php" class="active">GALLERY</a>
                <a href="contact.php">CONTACT</a>
                <button class="book-now-btn" id="bookNowBtn"><i class="fas fa-user"></i> SIGN IN</button>
            </div>
        </div>
    </header>

    <!-- Page Header -->
    <div class="page-header">
        <div class="page-header-content">
            <h1>OUR GALLERY</h1>
            <div class="breadcrumb">
                <span>HOME</span> <i class="fas fa-chevron-right" style="font-size: 0.8rem; margin: 0 0.5rem;"></i> 
                <span>GALLERY</span>
            </div>
        </div>
    </div>

    <!-- Main Container -->
    <div class="gallery-container">
        <!-- Gallery Filter - Rooms first -->
        <div class="gallery-filter">
            <button class="filter-btn active" data-filter="all">All Photos</button>
            <button class="filter-btn" data-filter="rooms">Rooms</button>
            <button class="filter-btn" data-filter="viewdeck">360° Viewdeck</button>
            <button class="filter-btn" data-filter="restaurant">Restaurant</button>
            <button class="filter-btn" data-filter="cafe">Cafe</button>
            <button class="filter-btn" data-filter="bamboo">Bamboo Kingdom</button>
            <button class="filter-btn" data-filter="coffee">Coffee Farm</button>
            <button class="filter-btn" data-filter="activities">Activities</button>
            <button class="filter-btn" data-filter="sunset">Sunset</button>
        </div>

        <!-- Gallery Grid - Rooms first -->
        <div class="gallery-grid" id="galleryGrid">
            <!-- Rooms -->
            <div class="gallery-item" data-category="rooms">
                <img src="img/room-1.jpg" alt="Cozy Room" onerror="this.src='https://via.placeholder.com/600x600?text=Cozy+Room'">
                <div class="gallery-overlay">
                    <h3>Mountain View Room</h3>
                    <p><i class="fas fa-bed"></i> Cozy accommodations</p>
                </div>
            </div>
            <div class="gallery-item" data-category="rooms">
                <img src="img/room-2.jpg" alt="Room Interior" onerror="this.src='https://via.placeholder.com/600x600?text=Room+Interior'">
                <div class="gallery-overlay">
                    <h3>Deluxe Room</h3>
                    <p><i class="fas fa-bed"></i> Panoramic views</p>
                </div>
            </div>
            <div class="gallery-item" data-category="rooms">
                <img src="img/room-3.jpg" alt="Room Interior" onerror="this.src='https://via.placeholder.com/600x600?text=Room+Interior'">
                <div class="gallery-overlay">
                    <h3>Family Room</h3>
                    <p><i class="fas fa-bed"></i> Spacious for families</p>
                </div>
            </div>
            <div class="gallery-item" data-category="rooms">
                <img src="img/room-4.jpg" alt="Room Interior" onerror="this.src='https://via.placeholder.com/600x600?text=Room+Interior'">
                <div class="gallery-overlay">
                    <h3>Barkada Room</h3>
                    <p><i class="fas fa-bed"></i> Perfect for groups</p>
                </div>
            </div>

            <!-- Viewdeck -->
            <div class="gallery-item" data-category="viewdeck">
                <img src="img/viewdeck-1.jpg" alt="360° Viewdeck" onerror="this.src='https://via.placeholder.com/600x600?text=360+Viewdeck'">
                <div class="gallery-overlay">
                    <h3>360° Viewdeck</h3>
                    <p><i class="fas fa-mountain"></i> Panoramic mountain views</p>
                </div>
            </div>
            <div class="gallery-item" data-category="viewdeck">
                <img src="img/viewdeck-2.jpg" alt="Viewdeck Sunset" onerror="this.src='https://via.placeholder.com/600x600?text=Sunset+View'">
                <div class="gallery-overlay">
                    <h3>Sunset View</h3>
                    <p><i class="fas fa-sun"></i> Breathtaking sunsets</p>
                </div>
            </div>
            <div class="gallery-item" data-category="viewdeck">
                <img src="img/viewdeck-3.jpg" alt="Clouds" onerror="this.src='https://via.placeholder.com/600x600?text=Clouds'">
                <div class="gallery-overlay">
                    <h3>Sea of Clouds</h3>
                    <p><i class="fas fa-cloud"></i> Morning cloudscape</p>
                </div>
            </div>

            <!-- Restaurant -->
            <div class="gallery-item" data-category="restaurant">
                <img src="img/restaurant-1.jpg" alt="Restaurant Interior" onerror="this.src='https://via.placeholder.com/600x600?text=Restaurant'">
                <div class="gallery-overlay">
                    <h3>Main Restaurant</h3>
                    <p><i class="fas fa-utensils"></i> Dining with a view</p>
                </div>
            </div>
            <div class="gallery-item" data-category="restaurant">
                <img src="img/restaurant-2.jpg" alt="Filipino Cuisine" onerror="this.src='https://via.placeholder.com/600x600?text=Filipino+Cuisine'">
                <div class="gallery-overlay">
                    <h3>Filipino Cuisine</h3>
                    <p><i class="fas fa-drumstick-bite"></i> Local flavors</p>
                </div>
            </div>
            <div class="gallery-item" data-category="restaurant">
                <img src="img/restaurant-3.jpg" alt="Dining Area" onerror="this.src='https://via.placeholder.com/600x600?text=Dining+Area'">
                <div class="gallery-overlay">
                    <h3>Al Fresco Dining</h3>
                    <p><i class="fas fa-tree"></i> Outdoor seating</p>
                </div>
            </div>

            <!-- Cafe -->
            <div class="gallery-item" data-category="cafe">
                <img src="img/cafe-1.jpg" alt="Coffee" onerror="this.src='https://via.placeholder.com/600x600?text=Homegrown+Coffee'">
                <div class="gallery-overlay">
                    <h3>Homegrown Coffee</h3>
                    <p><i class="fas fa-coffee"></i> Tuburan coffee</p>
                </div>
            </div>
            <div class="gallery-item" data-category="cafe">
                <img src="img/cafe-2.jpg" alt="Cafe Interior" onerror="this.src='https://via.placeholder.com/600x600?text=Cafe+Interior'">
                <div class="gallery-overlay">
                    <h3>Cafe</h3>
                    <p><i class="fas fa-coffee"></i> Relaxing ambiance</p>
                </div>
            </div>

            <!-- Bamboo Kingdom -->
            <div class="gallery-item" data-category="bamboo">
                <img src="img/bamboo-1.jpg" alt="Bamboo Kingdom" onerror="this.src='https://via.placeholder.com/600x600?text=Bamboo+Kingdom'">
                <div class="gallery-overlay">
                    <h3>Bamboo Kingdom</h3>
                    <p><i class="fas fa-tree"></i> Bamboo groves</p>
                </div>
            </div>
            <div class="gallery-item" data-category="bamboo">
                <img src="img/bamboo-2.jpg" alt="Bamboo Walk" onerror="this.src='https://via.placeholder.com/600x600?text=Bamboo+Walk'">
                <div class="gallery-overlay">
                    <h3>Bamboo Walk</h3>
                    <p><i class="fas fa-tree"></i> Nature path</p>
                </div>
            </div>

            <!-- Coffee Farm -->
            <div class="gallery-item" data-category="coffee">
                <img src="img/coffee-1.jpg" alt="Coffee Farm" onerror="this.src='https://via.placeholder.com/600x600?text=Coffee+Farm'">
                <div class="gallery-overlay">
                    <h3>Coffee Farm</h3>
                    <p><i class="fas fa-seedling"></i> Tuburan coffee</p>
                </div>
            </div>
            <div class="gallery-item" data-category="coffee">
                <img src="img/coffee-2.jpg" alt="Coffee Beans" onerror="this.src='https://via.placeholder.com/600x600?text=Coffee+Beans'">
                <div class="gallery-overlay">
                    <h3>Coffee Beans</h3>
                    <p><i class="fas fa-seedling"></i> Homegrown harvest</p>
                </div>
            </div>

            <!-- Activities -->
            <div class="gallery-item" data-category="activities">
                <img src="img/atv-1.jpg" alt="ATV Rides" onerror="this.src='https://via.placeholder.com/600x600?text=ATV+Rides'">
                <div class="gallery-overlay">
                    <h3>ATV Adventure</h3>
                    <p><i class="fas fa-motorcycle"></i> Mountain trails</p>
                </div>
            </div>
            <div class="gallery-item" data-category="activities">
                <img src="img/hiking-1.jpg" alt="Hiking" onerror="this.src='https://via.placeholder.com/600x600?text=Hiking'">
                <div class="gallery-overlay">
                    <h3>Mountain Hiking</h3>
                    <p><i class="fas fa-hiking"></i> Guided tours</p>
                </div>
            </div>
            <div class="gallery-item" data-category="activities">
                <img src="img/camping-1.jpg" alt="Camping" onerror="this.src='https://via.placeholder.com/600x600?text=Camping'">
                <div class="gallery-overlay">
                    <h3>Camping Tents</h3>
                    <p><i class="fas fa-campground"></i> Relaxing</p>
                </div>
            </div>
             <div class="gallery-item" data-category="activities">
                <img src="img/camping-2.jpg" alt="Camping" onerror="this.src='https://via.placeholder.com/600x600?text=Camping'">
                <div class="gallery-overlay">
                    <h3>Camping Van</h3>
                    <p><i class="fas fa-campground"></i> Relaxing</p>
                </div>
            </div>
            <div class="gallery-item" data-category="activities">
                <img src="img/bonfire-1.jpg" alt="Bonfire" onerror="this.src='https://via.placeholder.com/600x600?text=Bonfire'">
                <div class="gallery-overlay">
                    <h3>Bonfire Night</h3>
                    <p><i class="fas fa-fire"></i> Evening stories</p>
                </div>
            </div>

            <!-- Sunset -->
            <div class="gallery-item" data-category="sunset">
                <img src="img/sunset-1.jpg" alt="Sunset" onerror="this.src='https://via.placeholder.com/600x600?text=Sunset'">
                <div class="gallery-overlay">
                    <h3>Golden Hour</h3>
                    <p><i class="fas fa-sun"></i> Breathtaking sunset</p>
                </div>
            </div>
            <div class="gallery-item" data-category="sunset">
                <img src="img/sunset-2.jpg" alt="Sunset View" onerror="this.src='https://via.placeholder.com/600x600?text=Sunset+View'">
                <div class="gallery-overlay">
                    <h3>Sunset Panorama</h3>
                    <p><i class="fas fa-sun"></i> Colors of dusk</p>
                </div>
            </div>
            <div class="gallery-item" data-category="sunset">
                <img src="img/stars-1.jpg" alt="Stargazing" onerror="this.src='https://via.placeholder.com/600x600?text=Stargazing'">
                <div class="gallery-overlay">
                    <h3>Stargazing</h3>
                    <p><i class="fas fa-star"></i> Night sky</p>
                </div>
            </div>
        </div>

        <!-- F&B Menu Section - Smaller Card Carousel -->
        <div class="menu-section">
            <h2>Food & Beverage Menu</h2>
            
            <div class="menu-carousel">
                <div class="menu-card" id="menuCard">
                    <div class="menu-card-image">
                        <img src="<?php echo $fb_menu_photos[0]; ?>" alt="Menu Item 1" id="menuImage" onerror="this.src='https://via.placeholder.com/350x350?text=Menu'">
                    </div>
                    <div class="menu-card-content">
                        <h3>Menu Item <span id="menuNumber">1</span></h3>
                        <p>Click to view full size</p>
                    </div>
                </div>

                <div class="menu-counter">
                    <span id="currentMenu">1</span> / <span id="totalMenu"><?php echo count($fb_menu_photos); ?></span>
                </div>

                <div class="menu-nav">
                    <button class="menu-nav-btn" onclick="changeMenu(-1)"><i class="fas fa-chevron-left"></i></button>
                    <button class="menu-nav-btn" onclick="changeMenu(1)"><i class="fas fa-chevron-right"></i></button>
                </div>

                <div class="menu-dots" id="menuDots">
                    <?php for ($i = 0; $i < count($fb_menu_photos); $i++): ?>
                    <div class="menu-dot <?php echo $i === 0 ? 'active' : ''; ?>" onclick="goToMenu(<?php echo $i; ?>)"></div>
                    <?php endfor; ?>
                </div>
            </div>
        </div>

        <!-- Video Section - With Actual Image Thumbnail -->
        <div class="video-section">
            <h2>Experience Tuburan 360</h2>
            <div class="subtitle">Watch our story unfold</div>
            <div class="video-wrapper">
                <div class="video-card">
                    <div class="video-thumbnail" onclick="openVideo('https://www.youtube.com/embed/eWTdyTy5LTM')">
                        <!-- Actual image as thumbnail -->
                        <img src="img/thumbnail.jpg" alt="Tuburan 360 Video Thumbnail" onerror="this.src='https://via.placeholder.com/640x360?text=Video+Thumbnail'">
                        <div class="play-button">
                            <i class="fas fa-play"></i>
                        </div>
                    </div>
                    <div class="video-info">
                        <h3>Aerial Tour of Tuburan 360</h3>
                        <p>Experience the breathtaking 360-degree views from above</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- CTA Section -->
        <div class="cta-section">
            <h2>Ready to Create Your Own Memories?</h2>
            <p>Come and experience the beauty of Tuburan 360 for yourself.</p>
            <div class="cta-buttons">
                <?php if ($isLoggedIn): ?>
                    <a href="dashboard.php" class="cta-primary"><i class="fas fa-calendar-check"></i> Book Your Visit</a>
                <?php else: ?>
                    <button class="cta-primary" id="ctaBookBtn"><i class="fas fa-calendar-check"></i> Book Your Visit</button>
                <?php endif; ?>
                <a href="about.php" class="cta-secondary"><i class="fas fa-info-circle"></i> Learn More</a>
            </div>
        </div>
    </div>

    <!-- Lightbox for Gallery Images -->
    <div class="lightbox" id="lightbox" onclick="closeLightbox()">
        <button class="lightbox-close" onclick="event.stopPropagation(); closeLightbox()"><i class="fas fa-times"></i></button>
        <button class="lightbox-nav prev" onclick="event.stopPropagation(); changeImage(-1)"><i class="fas fa-chevron-left"></i></button>
        <button class="lightbox-nav next" onclick="event.stopPropagation(); changeImage(1)"><i class="fas fa-chevron-right"></i></button>
        <div class="lightbox-content" onclick="event.stopPropagation()">
            <img src="" alt="" id="lightboxImg">
        </div>
        <div class="lightbox-caption" id="lightboxCaption">
            <h3></h3>
            <p></p>
        </div>
    </div>

    <!-- Lightbox for Menu Photos -->
    <div class="menu-lightbox" id="menuLightbox" onclick="closeMenuLightbox()">
        <button class="menu-lightbox-close" onclick="event.stopPropagation(); closeMenuLightbox()"><i class="fas fa-times"></i></button>
        <button class="menu-lightbox-nav prev" onclick="event.stopPropagation(); changeMenuImage(-1)"><i class="fas fa-chevron-left"></i></button>
        <button class="menu-lightbox-nav next" onclick="event.stopPropagation(); changeMenuImage(1)"><i class="fas fa-chevron-right"></i></button>
        <div class="menu-lightbox-content" onclick="event.stopPropagation()">
            <img src="" alt="" id="menuLightboxImg">
        </div>
    </div>

    <!-- Back to Top Button -->
    <button class="back-to-top" id="backToTopBtn" aria-label="Back to Top">
        <i class="fas fa-arrow-up"></i>
    </button>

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

    // Gallery Filter
    document.addEventListener('DOMContentLoaded', function() {
        const filterBtns = document.querySelectorAll('.filter-btn');
        const galleryItems = document.querySelectorAll('.gallery-item');

        filterBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                filterBtns.forEach(b => b.classList.remove('active'));
                this.classList.add('active');

                const filterValue = this.getAttribute('data-filter');

                galleryItems.forEach(item => {
                    if (filterValue === 'all' || item.getAttribute('data-category') === filterValue) {
                        item.style.display = 'block';
                    } else {
                        item.style.display = 'none';
                    }
                });
            });
        });
    });

    // Lightbox for Gallery Images
    let currentImageIndex = 0;
    const galleryImages = [];

    document.querySelectorAll('.gallery-item img').forEach((img, index) => {
        const item = img.closest('.gallery-item');
        galleryImages.push({
            src: img.src,
            title: item.querySelector('h3')?.textContent || 'Tuburan 360',
            caption: item.querySelector('p')?.innerHTML || 'Beautiful view'
        });
        
        img.addEventListener('click', function() {
            openLightbox(index);
        });
    });

    function openLightbox(index) {
        currentImageIndex = index;
        const lightbox = document.getElementById('lightbox');
        const lightboxImg = document.getElementById('lightboxImg');
        const caption = document.getElementById('lightboxCaption');
        
        lightboxImg.src = galleryImages[index].src;
        caption.querySelector('h3').textContent = galleryImages[index].title;
        caption.querySelector('p').innerHTML = galleryImages[index].caption;
        
        lightbox.classList.add('show');
        document.body.style.overflow = 'hidden';
    }

    function closeLightbox() {
        document.getElementById('lightbox').classList.remove('show');
        document.body.style.overflow = 'auto';
    }

    function changeImage(direction) {
        currentImageIndex += direction;
        if (currentImageIndex < 0) {
            currentImageIndex = galleryImages.length - 1;
        } else if (currentImageIndex >= galleryImages.length) {
            currentImageIndex = 0;
        }
        
        const lightboxImg = document.getElementById('lightboxImg');
        const caption = document.getElementById('lightboxCaption');
        
        lightboxImg.src = galleryImages[currentImageIndex].src;
        caption.querySelector('h3').textContent = galleryImages[currentImageIndex].title;
        caption.querySelector('p').innerHTML = galleryImages[currentImageIndex].caption;
    }

    // Menu carousel functions
    const fbMenuPhotos = <?php echo json_encode($fb_menu_photos); ?>;
    let currentMenuIndex = 0;
    const totalMenuPhotos = fbMenuPhotos.length;

    function updateMenuDisplay() {
        const menuImage = document.getElementById('menuImage');
        const menuNumber = document.getElementById('menuNumber');
        const currentSpan = document.getElementById('currentMenu');
        
        menuImage.src = fbMenuPhotos[currentMenuIndex];
        menuNumber.textContent = currentMenuIndex + 1;
        currentSpan.textContent = currentMenuIndex + 1;
        
        document.querySelectorAll('.menu-dot').forEach((dot, index) => {
            if (index === currentMenuIndex) {
                dot.classList.add('active');
            } else {
                dot.classList.remove('active');
            }
        });
    }

    function changeMenu(direction) {
        currentMenuIndex = (currentMenuIndex + direction + totalMenuPhotos) % totalMenuPhotos;
        updateMenuDisplay();
    }

    function goToMenu(index) {
        currentMenuIndex = index;
        updateMenuDisplay();
    }

    document.getElementById('menuCard').addEventListener('click', function() {
        openMenuLightbox(currentMenuIndex);
    });

    function openMenuLightbox(index) {
        currentMenuIndex = index;
        updateMenuLightbox();
        document.getElementById('menuLightbox').classList.add('show');
        document.body.style.overflow = 'hidden';
    }

    function closeMenuLightbox() {
        document.getElementById('menuLightbox').classList.remove('show');
        document.body.style.overflow = 'auto';
    }

    function changeMenuImage(direction) {
        currentMenuIndex = (currentMenuIndex + direction + totalMenuPhotos) % totalMenuPhotos;
        updateMenuLightbox();
        updateMenuDisplay();
    }

    function updateMenuLightbox() {
        const img = document.getElementById('menuLightboxImg');
        img.src = fbMenuPhotos[currentMenuIndex];
    }

    function openVideo(videoUrl) {
        window.open(videoUrl, '_blank');
    }

    document.addEventListener('keydown', function(e) {
        if (document.getElementById('lightbox').classList.contains('show')) {
            if (e.key === 'ArrowLeft') {
                changeImage(-1);
            } else if (e.key === 'ArrowRight') {
                changeImage(1);
            } else if (e.key === 'Escape') {
                closeLightbox();
            }
        }
        
        if (document.getElementById('menuLightbox').classList.contains('show')) {
            if (e.key === 'ArrowLeft') {
                changeMenuImage(-1);
            } else if (e.key === 'ArrowRight') {
                changeMenuImage(1);
            } else if (e.key === 'Escape') {
                closeMenuLightbox();
            }
        }
    });

    // Modal functionality
    const modal = document.getElementById('authModal');
    const bookNowBtn = document.getElementById('bookNowBtn');
    const ctaBookBtn = document.getElementById('ctaBookBtn');
    const closeModalBtn = document.getElementById('closeModalBtn');
    const messageContainer = document.getElementById('messageContainer');
    
    const loginTab = document.getElementById('loginTab');
    const registerTab = document.getElementById('registerTab');
    const loginForm = document.getElementById('loginForm');
    const registerForm = document.getElementById('registerForm');
    
    function openModal() {
        if (!modal) return;
        modal.classList.add('show');
        document.body.style.overflow = 'hidden';
    }
    
    function closeModal() {
        if (!modal) return;
        modal.classList.remove('show');
        document.body.style.overflow = 'auto';
        clearMessages();
    }
    
    if (bookNowBtn) bookNowBtn.addEventListener('click', openModal);
    if (ctaBookBtn) ctaBookBtn.addEventListener('click', openModal);
    if (closeModalBtn) closeModalBtn.addEventListener('click', closeModal);
    
    window.addEventListener('click', function(e) {
        if (e.target === modal) {
            closeModal();
        }
    });
    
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
    
    const registerFormElement = document.getElementById('registerFormElement');
    if (registerFormElement) {
        registerFormElement.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const registerBtn = document.getElementById('registerBtn');
            const regPassword = document.getElementById('regPassword');
            const regConfirmPassword = document.getElementById('regConfirmPassword');
            const termsCheckbox = document.getElementById('termsCheckbox');
            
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

    const logoImage = document.querySelector('.logo-image');
    if (logoImage) {
        logoImage.addEventListener('error', function() {
            this.style.display = 'none';
        });
    }
    </script>
</body>
</html>