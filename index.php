<?php
// index.php
session_start();
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    header('Location: dashboard.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tuburan 360</title>
    <link rel="icon" type="image/png" href="img/logo.png">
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

        /* Hero Section with Carousel */
        .hero {
            position: relative;
            min-height: 100vh;
            width: 100%;
            display: flex;
            flex-direction: column;
        }

        /* Carousel Container */
        .carousel {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 1;
        }

        .carousel-slide {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            transition: opacity 0.8s ease-in-out;
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
        }

        .carousel-slide.active {
            opacity: 1;
        }

        /* Individual slide backgrounds - no blur */
        .slide-1 {
            background-image: url('img/bg-1.jpg');
        }

        .slide-2 {
            background-image: url('img/bg-2.jpg');
        }

        .slide-3 {
            background-image: url('img/bg-3.jpg');
        }

        /* Dark overlay for better text visibility */
        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.3);
            z-index: 2;
            pointer-events: none;
        }

        /* Carousel Indicators - positioned on the right */
        .carousel-indicators {
            position: absolute;
            right: 30px;
            top: 50%;
            transform: translateY(-50%);
            z-index: 5;
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.5);
            cursor: pointer;
            transition: all 0.3s;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .indicator.active {
            background: #C4A27A;
            transform: scale(1.3);
            border-color: #C4A27A;
            box-shadow: 0 0 10px rgba(196, 162, 122, 0.5);
        }

        .indicator:hover {
            background: #C4A27A;
            transform: scale(1.2);
        }

        /* Hotel Style Header with Logo */
        .hotel-header {
            position: relative;
            z-index: 10;
            background: rgba(255, 255, 255, 0.95);
            padding: 0.8rem 2rem;
            box-shadow: 0 2px 20px rgba(0,0,0,0.1);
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

        /* Logo Image Styles */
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

        /* Hero Content */
        .hero-content {
            position: relative;
            z-index: 5;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            color: white;
            padding: 2rem;
            margin-top: 2rem;
        }

        .hero-content h1 {
            font-family: 'Playfair Display', serif;
            font-size: 4.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
            animation: fadeInUp 1s ease;
        }

        .hero-content .subtitle {
            font-size: 1.3rem;
            letter-spacing: 2px;
            text-transform: uppercase;
            font-weight: 300;
            background: rgba(255,255,255,0.2);
            padding: 0.8rem 2rem;
            display: inline-block;
            border-radius: 50px;
            backdrop-filter: blur(5px);
            margin-bottom: 1.5rem;
            animation: fadeInUp 1s ease 0.2s both;
        }

        .hero-content .location {
            font-size: 1.1rem;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background: rgba(0,0,0,0.3);
            padding: 0.5rem 1.5rem;
            border-radius: 30px;
            animation: fadeInUp 1s ease 0.3s both;
        }

        .hero-content .location i {
            color: #C4A27A;
        }

        .hero-content p {
            font-size: 1.2rem;
            max-width: 700px;
            margin-bottom: 2rem;
            line-height: 1.8;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.5);
            animation: fadeInUp 1s ease 0.4s both;
        }

        .cta-button {
            background: transparent;
            color: #FFFFFF;
            border: 2px solid rgba(255, 255, 255, 0.5);
            padding: 1.2rem 3.5rem;
            font-size: 1.1rem;
            font-weight: 600;
            letter-spacing: 2px;
            text-transform: uppercase;
            border-radius: 50px;
            cursor: pointer;
            transition: all 0.3s ease;
            animation: fadeInUp 1s ease 0.6s both;
            margin-bottom: 2rem;
            backdrop-filter: blur(10px);
        }

        .cta-button:hover {
            background: #FFFFFF;
            color: #C4A27A;
            border-color: #FFFFFF;
            transform: translateY(-3px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.2);
        }

        .cta-button i {
            transition: transform 0.3s ease;
            margin-left: 8px;
        }

        .cta-button:hover i {
            transform: translateX(5px);
        }

        /* Bottom Bars Container */
        .bottom-bars {
            position: relative;
            z-index: 5;
            display: flex;
            flex-direction: column;
            gap: 1rem;
            padding: 0 2rem 2rem 2rem;
            margin-top: auto;
        }

        /* Info Bar */
        .info-bar {
            display: flex;
            justify-content: center;
            gap: 2rem;
            color: white;
            flex-wrap: wrap;
        }

        .info-item {
            background: rgba(0,0,0,0.5);
            backdrop-filter: blur(5px);
            padding: 0.8rem 1.5rem;
            border-radius: 50px;
            display: flex;
            align-items: center;
            gap: 0.8rem;
            font-size: 0.95rem;
            border: 1px solid rgba(255,255,255,0.1);
        }

        .info-item i {
            color: #C4A27A;
        }

        /* Main Container */
        .main-container {
            max-width: 1400px;
            margin: 3rem auto;
            padding: 0 2rem;
        }

        /* Section Headers */
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .section-header h2 {
            font-family: 'Playfair Display', serif;
            font-size: 2.5rem;
            color: #5D4A36;
            position: relative;
            padding-bottom: 0.5rem;
        }

        .section-header h2::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 60px;
            height: 3px;
            background: #C4A27A;
        }

        .view-link {
            color: #8B6B4D;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.9rem;
            letter-spacing: 1px;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: color 0.3s;
        }

        .view-link:hover {
            color: #5D4A36;
        }

        /* About Preview Section */
        .about-preview {
            background: white;
            border-radius: 30px;
            padding: 3rem;
            margin-bottom: 4rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            border: 1px solid rgba(196, 162, 122, 0.2);
        }

        .about-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3rem;
            align-items: center;
        }

        .about-content h3 {
            font-family: 'Playfair Display', serif;
            font-size: 2rem;
            color: #5D4A36;
            margin-bottom: 1.5rem;
        }

        .about-content p {
            color: #7F8C8D;
            line-height: 1.8;
            margin-bottom: 1.5rem;
        }

        .about-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.5rem;
            margin: 2rem 0;
        }

        .stat-item {
            text-align: center;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: #8B6B4D;
            font-family: 'Playfair Display', serif;
        }

        .stat-label {
            color: #7F8C8D;
            font-size: 0.9rem;
        }

        .about-image {
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }

        .about-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s;
        }

        .about-image:hover img {
            transform: scale(1.05);
        }

        /* Features Grid */
        .features-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.5rem;
            margin-bottom: 4rem;
        }

        .feature-card {
            background: white;
            padding: 2rem 1.5rem;
            border-radius: 20px;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0,0,0,0.02);
            transition: all 0.3s;
            border: 1px solid rgba(196, 162, 122, 0.1);
        }

        .feature-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 35px rgba(139, 107, 77, 0.1);
            border-color: rgba(196, 162, 122, 0.3);
        }

        .feature-icon {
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

        .feature-icon i {
            font-size: 2rem;
            color: #8B6B4D;
        }

        .feature-card h3 {
            font-family: 'Playfair Display', serif;
            color: #5D4A36;
            margin-bottom: 0.5rem;
            font-size: 1.2rem;
        }

        .feature-card p {
            color: #7F8C8D;
            font-size: 0.9rem;
            line-height: 1.6;
        }

        /* Gallery Preview - Rooms Section */
        .gallery-preview {
            margin-bottom: 4rem;
        }

        .preview-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.5rem;
        }

        .preview-item {
            position: relative;
            border-radius: 20px;
            overflow: hidden;
            aspect-ratio: 1 / 1;
            cursor: pointer;
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }

        .preview-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s;
        }

        .preview-item:hover img {
            transform: scale(1.1);
        }

        .preview-overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: linear-gradient(to top, rgba(0,0,0,0.9), transparent);
            color: white;
            padding: 1.5rem 1rem 1rem;
            transform: translateY(100%);
            transition: transform 0.3s ease;
        }

        .preview-item:hover .preview-overlay {
            transform: translateY(0);
        }

        .preview-overlay h4 {
            font-size: 1.2rem;
            margin-bottom: 0.3rem;
            font-family: 'Playfair Display', serif;
            color: #ffffff;
        }

        .preview-overlay p {
            font-size: 0.85rem;
            opacity: 0.9;
            line-height: 1.4;
        }

        /* Room badge */
        .room-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background: #C4A27A;
            color: white;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            z-index: 2;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }

        /* Contact Preview */
        .contact-preview {
            background: linear-gradient(135deg, #8B6B4D, #5D4A36);
            border-radius: 30px;
            padding: 3rem;
            color: white;
            margin-bottom: 4rem;
        }

        .contact-preview h2 {
            font-family: 'Playfair Display', serif;
            font-size: 2.5rem;
            text-align: center;
            margin-bottom: 1rem;
        }

        .contact-preview .subtitle {
            text-align: center;
            margin-bottom: 3rem;
            opacity: 0.9;
        }

        .contact-highlights {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 2rem;
            text-align: center;
        }

        .highlight-item i {
            font-size: 2rem;
            color: #C4A27A;
            margin-bottom: 1rem;
        }

        .highlight-item h4 {
            font-size: 1.2rem;
            margin-bottom: 0.5rem;
        }

        .highlight-item p {
            opacity: 0.8;
            font-size: 0.95rem;
        }

        .contact-cta {
            text-align: center;
            margin-top: 3rem;
        }

        .contact-cta-btn {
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

        .contact-cta-btn:hover {
            background: #8B6B4D;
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
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .footer-section ul li i {
            color: #C4A27A;
            width: 20px;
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
            padding-top: 1.5rem;
            margin-top: 1.5rem;
            border-top: 1px solid rgba(255,255,255,0.1);
            opacity: 0.6;
            font-size: 0.85rem;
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

        /* Terms & Privacy Modal - Larger Size */
        .modal-content.large {
            max-width: 800px;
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

        /* Terms & Privacy Content Styles */
        .legal-content {
            max-height: 60vh;
            overflow-y: auto;
            padding-right: 0.5rem;
        }

        .legal-content h3 {
            color: #5D4A36;
            font-size: 1.3rem;
            margin: 1.5rem 0 0.8rem 0;
            font-family: 'Playfair Display', serif;
        }

        .legal-content h3:first-child {
            margin-top: 0;
        }

        .legal-content h4 {
            color: #8B6B4D;
            font-size: 1.1rem;
            margin: 1rem 0 0.5rem 0;
        }

        .legal-content p {
            color: #7F8C8D;
            line-height: 1.7;
            margin-bottom: 1rem;
        }

        .legal-content ul {
            margin: 1rem 0;
            padding-left: 1.5rem;
        }

        .legal-content ul li {
            color: #7F8C8D;
            margin-bottom: 0.5rem;
            line-height: 1.6;
        }

        .legal-content .last-updated {
            font-size: 0.85rem;
            color: #b7a483;
            margin-top: 2rem;
            padding-top: 1rem;
            border-top: 1px solid #f2e8dd;
        }

        /* Form Tabs */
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

        .forgot-link:hover {
            color: #8B6B4D;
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

        .auth-btn.loading {
            opacity: 0.8;
            pointer-events: none;
        }

        .auth-btn.loading span {
            opacity: 0;
        }

        .btn-loader {
            position: absolute;
            width: 20px;
            height: 20px;
            border: 2px solid white;
            border-top-color: transparent;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
            opacity: 0;
        }

        .auth-btn.loading .btn-loader {
            opacity: 1;
        }

        /* Password Strength */
        .password-strength {
            margin-top: 0.5rem;
            height: 4px;
            background: #f0e8dd;
            border-radius: 2px;
            overflow: hidden;
        }

        .strength-bar {
            height: 100%;
            width: 0;
            background: linear-gradient(90deg, #ff6b6b, #feca57, #48dbfb, #1dd1a1);
            transition: width 0.3s ease;
        }

        .password-match-indicator {
            margin-top: 0.5rem;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 5px;
            color: #ff6b6b;
            opacity: 0;
            transition: all 0.3s ease;
        }

        .password-match-indicator.show {
            opacity: 1;
        }

        .password-match-indicator.match {
            color: #1dd1a1;
        }

        /* Forgot Password Modal Specific Styles */
        .reset-link-btn {
            background: #8B6B4D;
            margin-top: 1rem;
        }

        .reset-link-btn:hover {
            background: #6B4F37;
        }

        /* Alert Messages */
        .alert {
            padding: 1rem 1.2rem;
            border-radius: 15px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 5px solid #28a745;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border-left: 5px solid #dc3545;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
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

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .features-grid {
                grid-template-columns: repeat(3, 1fr);
            }
            
            .about-grid {
                grid-template-columns: 1fr;
            }
            
            .preview-grid {
                grid-template-columns: repeat(3, 1fr);
            }
            
            .contact-highlights {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .hero-content h1 {
                font-size: 2.5rem;
            }
            
            .hero-content .subtitle {
                font-size: 1rem;
                padding: 0.5rem 1rem;
            }
            
            .hero-content p {
                font-size: 1rem;
            }
            
            .hotel-nav {
                flex-direction: column;
                gap: 1rem;
            }
            
            .nav-links {
                flex-wrap: wrap;
                justify-content: center;
                gap: 1rem;
            }
            
            .info-bar {
                flex-direction: column;
                align-items: center;
                gap: 0.8rem;
            }
            
            .features-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .preview-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .contact-highlights {
                grid-template-columns: 1fr;
            }
            
            .footer-content {
                grid-template-columns: 1fr;
                text-align: center;
            }
            
            .footer-section ul li {
                justify-content: center;
            }
            
            .footer-section .social-links {
                justify-content: center;
            }
            
            .logo-area {
                justify-content: center;
            }
            
            .bottom-bars {
                padding: 0 1rem 1rem 1rem;
            }
            
            .carousel-indicators {
                right: 15px;
                gap: 10px;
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
            
            .modal-content.large {
                max-width: 95%;
            }
            
            .legal-content {
                max-height: 70vh;
            }
        }

        @media (max-width: 480px) {
            .features-grid {
                grid-template-columns: 1fr;
            }
            
            .about-stats {
                grid-template-columns: 1fr;
            }
            
            .preview-grid {
                grid-template-columns: 1fr;
            }
            
            .carousel-indicators {
                right: 10px;
                gap: 8px;
            }
            
            .indicator {
                width: 8px;
                height: 8px;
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

    <!-- Tuburan 360 Header with Logo -->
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
                <a href="gallery.php">GALLERY</a>
                <a href="contact.php">CONTACT</a>
                <button class="book-now-btn" id="bookNowBtn"><i class="fas fa-user"></i> SIGN IN</button>
            </div>
        </div>
    </header>

    <!-- Hero Section with Carousel -->
    <section class="hero">
        <!-- Carousel Container -->
        <div class="carousel">
            <div class="carousel-slide slide-1 active"></div>
            <div class="carousel-slide slide-2"></div>
            <div class="carousel-slide slide-3"></div>
        </div>

        <!-- Carousel Indicators - positioned on the right -->
        <div class="carousel-indicators">
            <div class="indicator active" onclick="goToSlide(0)"></div>
            <div class="indicator" onclick="goToSlide(1)"></div>
            <div class="indicator" onclick="goToSlide(2)"></div>
        </div>

        <div class="hero-content">
            <h1>TUBURAN 360</h1>
            <div class="subtitle">WHERE MOUNTAINS MEET THE SKY</div>
            <div class="location">
                <i class="fas fa-map-marker-alt"></i> Barangay Kabangkalan, Tuburan, Cebu, Philippines
            </div>
            <p>Experience breathtaking 360-degree views of Tuburan's lush mountains and coastline. Savor locally-grown coffee, delicious food, and witness stunning sunsets from our mountain-top paradise.</p>
            <button class="cta-button" id="ctaBookBtn">BOOK YOUR VISIT <i class="fas fa-arrow-right"></i></button>
        </div>
        
        <!-- Bottom Bars Container -->
        <div class="bottom-bars">
            <div class="info-bar">
                <div class="info-item"><i class="fas fa-clock"></i> Open Daily • 9AM - 8PM</div>
                <div class="info-item"><i class="fas fa-coffee"></i> Homegrown Tuburan Coffee</div>
                <div class="info-item"><i class="fas fa-mountain"></i> 360° Viewdeck</div>
                <div class="info-item"><i class="fas fa-camera"></i> Sunset & Stargazing</div>
            </div>
        </div>
    </section>

    <!-- Main Content Container -->
    <div class="main-container">
        <!-- About Preview Section -->
        <div class="about-preview">
            <div class="about-grid">
                <div class="about-content">
                    <h3>Our Story</h3>
                    <p>Nestled in the heart of Barangay Kabangkalan, Tuburan, Cebu, Tuburan 360 was born from a vision to share the breathtaking beauty of our mountains with the world. Opened in 2023, we've quickly become one of Cebu's most beloved mountain destinations.</p>
                    <p>Owned by Hon. Mayor Democrito "Aljun" Diamante, our name comes from the panoramic 360-degree views that greet every visitor – lush mountains stretching to the horizon, with glimpses of the coastline and even Negros Island on clear days.</p>
                    
                    <div class="about-stats">
                        <div class="stat-item">
                            <div class="stat-number">2023</div>
                            <div class="stat-label">Year Opened</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number">360°</div>
                            <div class="stat-label">Panoramic Views</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number">11+</div>
                            <div class="stat-label">Activities</div>
                        </div>
                    </div>
                    
                    <a href="about.php" class="view-link">LEARN MORE ABOUT US <i class="fas fa-arrow-right"></i></a>
                </div>
                <div class="about-image">
                    <img src="img/about-story.jpg" alt="Tuburan 360 Mountain View" onerror="this.src='https://via.placeholder.com/600x400?text=Tuburan+360'">
                </div>
            </div>
        </div>

        <!-- Features/Activities Grid -->
        <div class="section-header">
            <h2>What We Offer</h2>
            <a href="about.php" class="view-link">VIEW ALL <i class="fas fa-arrow-right"></i></a>
        </div>

        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon"><i class="fas fa-utensils"></i></div>
                <h3>Restaurant</h3>
                <p>Delicious Filipino cuisine with mountain views</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon"><i class="fas fa-bed"></i></div>
                <h3>Rooms</h3>
                <p>Cozy accommodations with panoramic views</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon"><i class="fas fa-coffee"></i></div>
                <h3>Cafe</h3>
                <p>Homegrown Tuburan coffee</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon"><i class="fas fa-fish"></i></div>
                <h3>FishPond</h3>
                <p>Catch & release fishing</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon"><i class="fas fa-tree"></i></div>
                <h3>Bamboo Kingdom</h3>
                <p>Beautiful bamboo groves</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon"><i class="fas fa-seedling"></i></div>
                <h3>Coffee Farm</h3>
                <p>Tour our coffee plantation</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon"><i class="fas fa-fire"></i></div>
                <h3>Bonfire</h3>
                <p>Evening bonfire sessions</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon"><i class="fas fa-mountain"></i></div>
                <h3>360° Viewdeck</h3>
                <p>Breathtaking panoramic views</p>
            </div>
        </div>

        <!-- Gallery Preview - Rooms Section -->
        <div class="gallery-preview">
            <div class="section-header">
                <h2>Our Rooms & Accommodations</h2>
                <a href="#" class="view-link" id="viewAllRoomsLink">VIEW ALL <i class="fas fa-arrow-right"></i></a>
            </div>

            <div class="preview-grid">
                <div class="preview-item">
                    <div class="room-badge">Best for Couples</div>
                    <img src="img/room-2.jpg" alt="Suite Room" onerror="this.src='https://via.placeholder.com/300x300?text=Suite+Room'">
                    <div class="preview-overlay">
                        <h4>Suite Room</h4>
                        <p>Luxurious comfort with panoramic mountain views • King-sized bed • Private balcony • Perfect for couples</p>
                    </div>
                </div>
                <div class="preview-item">
                    <div class="room-badge">Cozy & Unique</div>
                    <img src="img/room-9.jpg" alt="Attic Room" onerror="this.src='https://via.placeholder.com/300x300?text=Attic+Room'">
                    <div class="preview-overlay">
                        <h4>Attic Room</h4>
                        <p>Cozy mountain-style accommodation • Skylight windows • Ideal for small families (2-3 persons)</p>
                    </div>
                </div>
                <div class="preview-item">
                    <div class="room-badge">Group Friendly</div>
                    <img src="img/room-10.jpg" alt="Barkada Room" onerror="this.src='https://via.placeholder.com/300x300?text=Barkada+Room'">
                    <div class="preview-overlay">
                        <h4>Barkada Room</h4>
                        <p>Spacious room for groups • Multiple beds • Sleeps up to 6 people • Perfect for friends</p>
                    </div>
                </div>
                <div class="preview-item">
                    <div class="room-badge">Family Size</div>
                    <img src="img/room-11.jpg" alt="Family Room" onerror="this.src='https://via.placeholder.com/300x300?text=Family+Room'">
                    <div class="preview-overlay">
                        <h4>Family Room</h4>
                        <p>Perfect for family gatherings • Kid-friendly space • Queen bed + bunk beds • Sleeps 4-5</p>
                    </div>
                </div>
                <div class="preview-item">
                    <div class="room-badge">Premium Choice</div>
                    <img src="img/room-5.jpg" alt="Deluxe Room" onerror="this.src='https://via.placeholder.com/300x300?text=Deluxe+Room'">
                    <div class="preview-overlay">
                        <h4>Deluxe Room</h4>
                        <p>Enhanced amenities • Premium mountain views • Mini-fridge • Coffee maker • King-sized bed</p>
                    </div>
                </div>
                <div class="preview-item">
                    <div class="room-badge">Second Group Option</div>
                    <img src="img/room-7.jpg" alt="Barkada Room 2" onerror="this.src='https://via.placeholder.com/300x300?text=Barkada+Room+2'">
                    <div class="preview-overlay">
                        <h4>Barkada Room</h4>
                        <p>Second barkada option • Twin beds • Common area • Ideal for friend groups of 4-5</p>
                    </div>
                </div>
                <div class="preview-item">
                    <div class="room-badge">Budget Friendly</div>
                    <img src="img/room-1.jpg" alt="Standard Room" onerror="this.src='https://via.placeholder.com/300x300?text=Standard+Room'">
                    <div class="preview-overlay">
                        <h4>Standard Room</h4>
                        <p>Comfortable and affordable • Queen bed • Great for solo travelers or couples • Basic amenities</p>
                    </div>
                </div>
                <div class="preview-item">
                    <div class="room-badge">Spectacular Views</div>
                    <img src="img/room-8.jpg" alt="Room View" onerror="this.src='https://via.placeholder.com/300x300?text=Room+View'">
                    <div class="preview-overlay">
                        <h4>Mountain Views</h4>
                        <p>All rooms feature stunning mountain scenery • Wake up to misty mornings • Sunset views</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Contact Preview -->
        <div class="contact-preview">
            <h2>Get in Touch</h2>
            <p class="subtitle">We'd love to hear from you</p>
            
            <div class="contact-highlights">
                <div class="highlight-item">
                    <i class="fas fa-map-marker-alt"></i>
                    <h4>Visit Us</h4>
                    <p>Brgy. Kabangkalan, Tuburan, Cebu</p>
                </div>
                <div class="highlight-item">
                    <i class="fas fa-phone-alt"></i>
                    <h4>Call Us</h4>
                    <p>+63 (19) 371-7254</p>
                </div>
                <div class="highlight-item">
                    <i class="fas fa-envelope"></i>
                    <h4>Email Us</h4>
                    <p>tuburan360@gmail.com</p>
                </div>
            </div>
            
            <div class="contact-cta">
                <a href="contact.php" class="contact-cta-btn">CONTACT US <i class="fas fa-arrow-right"></i></a>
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
                    <li><a href="#" id="termsLink">Terms & Conditions</a></li>
                    <li><a href="#" id="privacyLink">Privacy Policy</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h3>Contact Info</h3>
                <ul>
                    <li><i class="fas fa-map-marker-alt"></i> Brgy. Kabangkalan, Tuburan, Cebu</li>
                    <li><i class="fas fa-phone-alt"></i> +63 (19) 371-7254</li>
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
                            <span>Log In & Book Now</span>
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
                            <div class="password-strength"><div class="strength-bar"></div></div>
                        </div>
                        <div class="input-group">
                            <label>Confirm Password</label>
                            <div class="input-wrapper">
                                <i class="fas fa-check-circle"></i>
                                <input type="password" id="regConfirmPassword" name="confirm_password" placeholder="Re-enter password" required>
                                <i class="fas fa-eye toggle-password" data-target="regConfirmPassword"></i>
                            </div>
                            <div class="password-match-indicator"><i class="fas fa-times"></i><span>Passwords don't match</span></div>
                        </div>
                        <div class="form-options">
                            <label class="remember-me">
                                <input type="checkbox" id="termsCheckbox" name="terms" required> I accept the <a href="#" id="termsLinkModal">Terms</a> and <a href="#" id="privacyLinkModal">Privacy</a>
                            </label>
                        </div>
                        <button type="submit" class="auth-btn" id="registerBtn">
                            <span>Create Account & Book</span>
                            <div class="btn-loader"></div>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Forgot Password Modal -->
    <div class="modal" id="forgotPasswordModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-key"></i> Reset Password</h2>
                <button class="close-modal" id="closeForgotModal"><i class="fas fa-times"></i></button>
            </div>
            <div class="modal-body">
                <div id="forgotMessageContainer"></div>
                
                <form id="forgotPasswordForm">
                    <div class="input-group">
                        <label>Email Address</label>
                        <div class="input-wrapper">
                            <i class="far fa-envelope"></i>
                            <input type="email" id="forgotEmail" name="email" placeholder="Enter your registered email" required>
                        </div>
                    </div>
                    <div class="input-group">
                        <button type="submit" class="auth-btn reset-link-btn" id="sendResetLinkBtn">
                            <span><i class="fas fa-paper-plane"></i> Send Reset Link</span>
                            <div class="btn-loader"></div>
                        </button>
                    </div>
                    <div class="form-options" style="justify-content: center; margin-top: 1rem;">
                        <a href="#" id="backToLogin" class="forgot-link"><i class="fas fa-arrow-left"></i> Back to Login</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Terms & Conditions Modal -->
    <div class="modal" id="termsModal">
        <div class="modal-content large">
            <div class="modal-header">
                <h2><i class="fas fa-file-contract"></i> Terms & Conditions</h2>
                <button class="close-modal" id="closeTermsModal"><i class="fas fa-times"></i></button>
            </div>
            <div class="modal-body">
                <div class="legal-content">
                    <h3>1. Acceptance of Terms</h3>
                    <p>By accessing and using Tuburan 360's website, booking services, or visiting our establishment, you agree to be bound by these Terms & Conditions. If you do not agree with any part of these terms, please do not use our services.</p>
                    
                    <h3>2. Booking and Reservation</h3>
                    <h4>2.1 Booking Confirmation</h4>
                    <p>All bookings are subject to availability and confirmation. A booking is considered confirmed only after you receive a confirmation email with your booking details.</p>
                    
                    <h4>2.2 Payment Terms</h4>
                    <p>Full payment may be required upon booking or at check-in depending on the booking type. We accept cash, GCash, bank transfer, and credit card payments. All payments are non-refundable unless otherwise stated in the cancellation policy.</p>
                    
                    <h4>2.3 Check-in and Check-out</h4>
                    <p>Check-in time is 2:00 PM and check-out time is 12:00 PM. Early check-in or late check-out may be arranged subject to availability and additional charges may apply.</p>
                    
                    <h3>3. Cancellation Policy</h3>
                    <h4>3.1 Standard Cancellation</h4>
                    <p>Cancellations made 7 days or more before the check-in date will receive a full refund. Cancellations made 3-6 days before check-in will receive a 50% refund. Cancellations made less than 72 hours before check-in are non-refundable.</p>
                    
                    <h4>3.2 No-Show Policy</h4>
                    <p>Failure to arrive on the scheduled check-in date without prior notice will result in full charges and forfeiture of the booking.</p>
                    
                    <h3>4. Guest Responsibilities</h3>
                    <p>Guests are expected to behave responsibly and respectfully towards other guests, staff, and the property. The following are strictly prohibited:</p>
                    <ul>
                        <li>Smoking inside rooms (designated smoking areas are available)</li>
                        <li>Bringing outside food and drinks into the restaurant area</li>
                        <li>Loud noise after 10:00 PM (quiet hours)</li>
                        <li>Damage to property - guests will be charged for any damages</li>
                        <li>Unauthorized guests or visitors beyond registered guest count</li>
                    </ul>
                    
                    <h3>5. Liability</h3>
                    <p>Tuburan 360 shall not be liable for any loss, damage, or injury to persons or property during your stay, except as required by law. Guests are advised to secure their valuables at all times.</p>
                    
                    <h3>6. Privacy Policy</h3>
                    <p>We respect your privacy. Please refer to our Privacy Policy for information on how we collect, use, and protect your personal data.</p>
                    
                    <h3>7. Changes to Terms</h3>
                    <p>Tuburan 360 reserves the right to modify these Terms & Conditions at any time. Changes will be effective immediately upon posting on this website.</p>
                    
                    <h3>8. Governing Law</h3>
                    <p>These terms shall be governed by and construed in accordance with the laws of the Republic of the Philippines.</p>
                    
                    <div class="last-updated">
                        <strong>Last Updated:</strong> March 30, 2026
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Privacy Policy Modal -->
    <div class="modal" id="privacyModal">
        <div class="modal-content large">
            <div class="modal-header">
                <h2><i class="fas fa-shield-alt"></i> Privacy Policy</h2>
                <button class="close-modal" id="closePrivacyModal"><i class="fas fa-times"></i></button>
            </div>
            <div class="modal-body">
                <div class="legal-content">
                    <h3>1. Introduction</h3>
                    <p>Welcome to Tuburan 360. We are committed to protecting your personal information and your right to privacy. This Privacy Policy explains how we collect, use, disclose, and safeguard your information when you visit our website or make a booking with us.</p>
                    
                    <h3>2. Information We Collect</h3>
                    <p>We may collect the following types of personal information:</p>
                    <ul>
                        <li><strong>Personal Identification Information:</strong> Name, email address, phone number, and address</li>
                        <li><strong>Booking Information:</strong> Room preferences, check-in/check-out dates, special requests, and payment details</li>
                        <li><strong>Technical Data:</strong> IP address, browser type, device information, and usage data when you visit our website</li>
                        <li><strong>Communication Data:</strong> Your inquiries, feedback, and correspondence with us</li>
                    </ul>
                    
                    <h3>3. How We Use Your Information</h3>
                    <p>We use the information we collect to:</p>
                    <ul>
                        <li>Process and confirm your bookings</li>
                        <li>Communicate with you about your reservation</li>
                        <li>Send booking confirmations, reminders, and updates</li>
                        <li>Improve our services and customer experience</li>
                        <li>Respond to your inquiries and provide customer support</li>
                        <li>Comply with legal obligations</li>
                        <li>Send promotional materials (only with your consent)</li>
                    </ul>
                    
                    <h3>4. Data Security</h3>
                    <p>We implement appropriate technical and organizational security measures to protect your personal information. However, please note that no method of transmission over the internet or electronic storage is 100% secure. While we strive to protect your personal data, we cannot guarantee its absolute security.</p>
                    
                    <h3>5. Data Retention</h3>
                    <p>We will retain your personal information only for as long as necessary to fulfill the purposes outlined in this Privacy Policy, unless a longer retention period is required or permitted by law.</p>
                    
                    <h3>6. Sharing Your Information</h3>
                    <p>We do not sell, trade, or rent your personal information to third parties. We may share your information with:</p>
                    <ul>
                        <li>Service providers who assist in operating our website and business</li>
                        <li>Payment processors to complete transactions</li>
                        <li>Legal authorities when required by law or to protect our rights</li>
                    </ul>
                    
                    <h3>7. Cookies and Tracking Technologies</h3>
                    <p>We use cookies and similar tracking technologies to enhance your browsing experience, analyze website traffic, and personalize content. You can set your browser to refuse cookies, but this may limit some functionality of our website.</p>
                    
                    <h3>8. Your Rights</h3>
                    <p>You have the right to:</p>
                    <ul>
                        <li>Access the personal information we hold about you</li>
                        <li>Request correction of inaccurate or incomplete information</li>
                        <li>Request deletion of your personal information</li>
                        <li>Withdraw consent at any time (where applicable)</li>
                        <li>Object to processing of your personal information</li>
                    </ul>
                    
                    <h3>9. Children's Privacy</h3>
                    <p>Our services are not directed to individuals under the age of 18. We do not knowingly collect personal information from children. If you become aware that a child has provided us with personal information, please contact us immediately.</p>
                    
                    <h3>10. Changes to This Privacy Policy</h3>
                    <p>We may update this Privacy Policy from time to time. We will notify you of any changes by posting the new Privacy Policy on this page and updating the "Last Updated" date.</p>
                    
                    <h3>11. Contact Us</h3>
                    <p>If you have any questions about this Privacy Policy or our data practices, please contact us at:</p>
                    <p><strong>Tuburan 360</strong><br>
                    Brgy. Kabangkalan, Tuburan, Cebu<br>
                    Email: tuburan360@gmail.com<br>
                    Phone: +63 (19) 371-7254</p>
                    
                    <div class="last-updated">
                        <strong>Last Updated:</strong> March 30, 2026
                    </div>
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
            error: 'fa-exclamation-circle',
            warning: 'fa-exclamation-triangle',
            info: 'fa-info-circle'
        };
        
        const titles = {
            success: 'Success',
            error: 'Error',
            warning: 'Warning',
            info: 'Information'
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

    // Carousel functionality
    let currentSlide = 0;
    const slides = document.querySelectorAll('.carousel-slide');
    const indicators = document.querySelectorAll('.indicator');
    const totalSlides = slides.length;
    let carouselInterval;

    function showSlide(index) {
        slides.forEach(slide => slide.classList.remove('active'));
        indicators.forEach(indicator => indicator.classList.remove('active'));
        
        slides[index].classList.add('active');
        indicators[index].classList.add('active');
        
        currentSlide = index;
    }

    function nextSlide() {
        currentSlide = (currentSlide + 1) % totalSlides;
        showSlide(currentSlide);
    }

    function goToSlide(index) {
        showSlide(index);
        clearInterval(carouselInterval);
        carouselInterval = setInterval(nextSlide, 3000);
    }

    carouselInterval = setInterval(nextSlide, 3000);

    document.querySelector('.hero').addEventListener('mouseenter', () => {
        clearInterval(carouselInterval);
    });

    document.querySelector('.hero').addEventListener('mouseleave', () => {
        carouselInterval = setInterval(nextSlide, 3000);
    });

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

    // Modal functionality
    document.addEventListener('DOMContentLoaded', function() {
        // Auth Modal
        const modal = document.getElementById('authModal');
        const forgotPasswordModal = document.getElementById('forgotPasswordModal');
        const termsModal = document.getElementById('termsModal');
        const privacyModal = document.getElementById('privacyModal');
        
        const bookNowBtn = document.getElementById('bookNowBtn');
        const ctaBookBtn = document.getElementById('ctaBookBtn');
        const closeModalBtn = document.getElementById('closeModalBtn');
        const closeForgotModal = document.getElementById('closeForgotModal');
        const closeTermsModal = document.getElementById('closeTermsModal');
        const closePrivacyModal = document.getElementById('closePrivacyModal');
        
        const messageContainer = document.getElementById('messageContainer');
        const forgotMessageContainer = document.getElementById('forgotMessageContainer');
        
        const loginTab = document.getElementById('loginTab');
        const registerTab = document.getElementById('registerTab');
        const loginForm = document.getElementById('loginForm');
        const registerForm = document.getElementById('registerForm');
        const forgotLink = document.getElementById('forgotPassword');
        const backToLogin = document.getElementById('backToLogin');
        
        // Terms & Privacy links
        const termsLink = document.getElementById('termsLink');
        const privacyLink = document.getElementById('privacyLink');
        const termsLinkModal = document.getElementById('termsLinkModal');
        const privacyLinkModal = document.getElementById('privacyLinkModal');
        
        function openModal(modalEl) {
            modalEl.classList.add('show');
            document.body.style.overflow = 'hidden';
        }
        
        function closeModal(modalEl) {
            modalEl.classList.remove('show');
            document.body.style.overflow = 'auto';
        }
        
        function clearMessages() {
            if (messageContainer) messageContainer.innerHTML = '';
        }
        
        function clearForgotMessages() {
            if (forgotMessageContainer) forgotMessageContainer.innerHTML = '';
        }
        
        // Auth Modal
        if (bookNowBtn) bookNowBtn.addEventListener('click', () => openModal(modal));
        if (ctaBookBtn) ctaBookBtn.addEventListener('click', () => openModal(modal));
        if (closeModalBtn) closeModalBtn.addEventListener('click', () => closeModal(modal));
        
        // Forgot Password Modal
        if (closeForgotModal) closeForgotModal.addEventListener('click', () => closeModal(forgotPasswordModal));
        
        // Terms Modal
        if (closeTermsModal) closeTermsModal.addEventListener('click', () => closeModal(termsModal));
        
        // Privacy Modal
        if (closePrivacyModal) closePrivacyModal.addEventListener('click', () => closeModal(privacyModal));
        
        // Open Terms modal from footer and registration
        if (termsLink) {
            termsLink.addEventListener('click', function(e) {
                e.preventDefault();
                openModal(termsModal);
            });
        }
        
        if (termsLinkModal) {
            termsLinkModal.addEventListener('click', function(e) {
                e.preventDefault();
                closeModal(modal);
                setTimeout(() => openModal(termsModal), 300);
            });
        }
        
        // Open Privacy modal from footer and registration
        if (privacyLink) {
            privacyLink.addEventListener('click', function(e) {
                e.preventDefault();
                openModal(privacyModal);
            });
        }
        
        if (privacyLinkModal) {
            privacyLinkModal.addEventListener('click', function(e) {
                e.preventDefault();
                closeModal(modal);
                setTimeout(() => openModal(privacyModal), 300);
            });
        }
        
        if (forgotLink) {
            forgotLink.addEventListener('click', function(e) {
                e.preventDefault();
                closeModal(modal);
                setTimeout(() => openModal(forgotPasswordModal), 300);
            });
        }
        
        if (backToLogin) {
            backToLogin.addEventListener('click', function(e) {
                e.preventDefault();
                closeModal(forgotPasswordModal);
                setTimeout(() => openModal(modal), 300);
            });
        }
        
        window.addEventListener('click', function(e) {
            if (e.target === modal) closeModal(modal);
            if (e.target === forgotPasswordModal) closeModal(forgotPasswordModal);
            if (e.target === termsModal) closeModal(termsModal);
            if (e.target === privacyModal) closeModal(privacyModal);
        });
        
        const viewAllRoomsLink = document.getElementById('viewAllRoomsLink');
        if (viewAllRoomsLink) {
            viewAllRoomsLink.addEventListener('click', function(e) {
                e.preventDefault();
                <?php if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true): ?>
                    window.location.href = 'gallery.php';
                <?php else: ?>
                    openModal(modal);
                    showToast('Please log in or register to view all rooms', 'error');
                <?php endif; ?>
            });
        }
        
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
        
        const regPassword = document.getElementById('regPassword');
        const strengthBar = document.querySelector('.strength-bar');
        if (regPassword && strengthBar) {
            regPassword.addEventListener('input', function() {
                const password = this.value;
                let strength = 0;
                if (password.length > 6) strength += 25;
                if (password.length > 10) strength += 25;
                if (/[A-Z]/.test(password)) strength += 25;
                if (/[0-9]/.test(password)) strength += 25;
                if (/[^A-Za-z0-9]/.test(password)) strength += 25;
                
                strength = Math.min(strength, 100);
                strengthBar.style.width = strength + '%';
                
                if (strength < 25) strengthBar.style.background = '#ff6b6b';
                else if (strength < 50) strengthBar.style.background = '#feca57';
                else if (strength < 75) strengthBar.style.background = '#48dbfb';
                else strengthBar.style.background = '#1dd1a1';
            });
        }
        
        const regConfirmPassword = document.getElementById('regConfirmPassword');
        const matchIndicator = document.querySelector('.password-match-indicator');
        if (regPassword && regConfirmPassword && matchIndicator) {
            function checkMatch() {
                if (regConfirmPassword.value.length > 0) {
                    if (regPassword.value === regConfirmPassword.value) {
                        matchIndicator.classList.add('show', 'match');
                        matchIndicator.innerHTML = '<i class="fas fa-check"></i><span>Passwords match</span>';
                    } else {
                        matchIndicator.classList.add('show');
                        matchIndicator.classList.remove('match');
                        matchIndicator.innerHTML = '<i class="fas fa-times"></i><span>Passwords don\'t match</span>';
                    }
                } else {
                    matchIndicator.classList.remove('show', 'match');
                }
            }
            regPassword.addEventListener('input', checkMatch);
            regConfirmPassword.addEventListener('input', checkMatch);
        }
        
        function setButtonLoading(btn, loading) {
            if (!btn) return;
            if (loading) {
                btn.classList.add('loading');
                btn.disabled = true;
            } else {
                btn.classList.remove('loading');
                btn.disabled = false;
            }
        }
        
        // Register Form Submit
        const registerFormElement = document.getElementById('registerFormElement');
        if (registerFormElement) {
            registerFormElement.addEventListener('submit', async function(e) {
                e.preventDefault();
                
                const formData = new FormData(this);
                const registerBtn = document.getElementById('registerBtn');
                
                if (regPassword.value !== regConfirmPassword.value) {
                    showToast('Passwords do not match!', 'error');
                    return;
                }
                if (regPassword.value.length < 6) {
                    showToast('Password must be at least 6 characters!', 'error');
                    return;
                }
                if (!document.getElementById('termsCheckbox').checked) {
                    showToast('You must accept the Terms & Conditions!', 'error');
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
                        showToast(data.message, 'success');
                        this.reset();
                        setTimeout(() => {
                            loginTab.click();
                            document.getElementById('loginEmail').value = document.getElementById('regEmail').value;
                        }, 2000);
                    } else {
                        showToast(data.message, 'error');
                    }
                } catch (error) {
                    showToast('Connection error. Please try again.', 'error');
                } finally {
                    setButtonLoading(registerBtn, false);
                }
            });
        }
        
        // Login Form Submit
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
                        showToast(data.message, 'success');
                        if (data.redirect) {
                            setTimeout(() => {
                                window.location.href = data.redirect;
                            }, 1500);
                        }
                    } else {
                        showToast(data.message, 'error');
                    }
                } catch (error) {
                    showToast('Connection error. Please try again.', 'error');
                } finally {
                    setButtonLoading(loginBtn, false);
                }
            });
        }
        
        // Forgot Password Form Submit
        const forgotForm = document.getElementById('forgotPasswordForm');
        if (forgotForm) {
            forgotForm.addEventListener('submit', async function(e) {
                e.preventDefault();
                
                const email = document.getElementById('forgotEmail').value;
                const sendBtn = document.getElementById('sendResetLinkBtn');
                
                if (!email) {
                    showToast('Please enter your email address', 'error');
                    return;
                }
                
                setButtonLoading(sendBtn, true);
                clearForgotMessages();
                
                try {
                    const response = await fetch('forgot-password.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'email=' + encodeURIComponent(email)
                    });
                    
                    const data = await response.json();
                    
                    if (data.success) {
                        showToast(data.message, 'success');
                        document.getElementById('forgotEmail').value = '';
                        setTimeout(() => {
                            closeModal(forgotPasswordModal);
                        }, 3000);
                    } else {
                        showToast(data.message, 'error');
                    }
                } catch (error) {
                    showToast('Connection error. Please try again.', 'error');
                } finally {
                    setButtonLoading(sendBtn, false);
                }
            });
        }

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