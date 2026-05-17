<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Together We Give - Charity Association</title>
    <link rel="stylesheet" href="assets/css/all.min.css">
    <link rel="stylesheet" href="assets/css/index.css">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Material Icons -->
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Outlined" rel="stylesheet">
    <!-- style css -->
      <style>
        /* Additional CSS for Homepage Sections */
        
        /* ===== MAIN CONTENT SECTIONS ===== */
        .main-content {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 1.5rem;
        }
        
        /* ===== FEATURED PROGRAMS SECTION ===== */
        .programs-section {
            padding: 5rem 0;
            background: var(--bg-secondary);
        }
        
        .section-header {
            text-align: center;
            margin-bottom: 4rem;
        }
        
        .section-header h2 {
            font-size: 2.5rem;
            font-weight: 800;
            margin-bottom: 1rem;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .section-header p {
            color: var(--text-secondary);
            font-size: 1.1rem;
            max-width: 700px;
            margin: 0 auto;
            line-height: 1.7;
        }
        
        .programs-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 2rem;
            margin-bottom: 4rem;
        }
        
        .program-card {
            background: var(--bg-surface);
            border-radius: var(--border-radius-xl);
            overflow: hidden;
            box-shadow: var(--shadow-lg);
            transition: all var(--transition-base);
            border: 1px solid var(--neutral-200);
        }
        
        .program-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-2xl);
        }
        
        .program-image {
            height: 220px;
            overflow: hidden;
        }
        
        .program-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform var(--transition-base);
        }
        
        .program-card:hover .program-image img {
            transform: scale(1.05);
        }
        
        .program-content {
            padding: 2rem;
        }
        
        .program-content h3 {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 1rem;
        }
        
        .program-content p {
            color: var(--text-secondary);
            margin-bottom: 1.5rem;
            line-height: 1.6;
        }
        
        .program-stats {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid var(--neutral-200);
        }
        
        .program-stat {
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        
        .stat-value {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--charity-teal);
            line-height: 1;
        }
        
        .stat-label {
            font-size: 0.85rem;
            color: var(--text-tertiary);
            margin-top: 0.25rem;
        }
        
        .program-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--charity-blue);
            font-weight: 600;
            text-decoration: none;
            transition: all var(--transition-fast);
        }
        
        .program-link:hover {
            gap: 0.75rem;
            color: var(--charity-teal);
        }
        
        /* ===== IMPACT STATISTICS ===== */
        .impact-section {
            padding: 5rem 0;
            background: linear-gradient(135deg, var(--charity-blue) 0%, var(--charity-teal) 100%);
            color: white;
            position: relative;
            overflow: hidden;
        }
        
        .impact-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('assets/images/image2.jpeg') no-repeat fixed;
            background-size: cover;
            background-position: center;
            opacity: 0.1;
        }
        
        .impact-content {
            position: relative;
            z-index: 1;
        }
        
        .impact-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-top: 3rem;
        }
        
        .impact-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: var(--border-radius-xl);
            padding: 2.5rem 2rem;
            text-align: center;
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: all var(--transition-base);
        }
        
        .impact-card:hover {
            transform: translateY(-10px);
            background: rgba(255, 255, 255, 0.15);
            border-color: rgba(255, 255, 255, 0.3);
        }
        
        .impact-icon {
            font-size: 2.5rem;
            margin-bottom: 1.5rem;
            color: var(--charity-gold);
        }
        
        .impact-number {
            font-size: 3rem;
            font-weight: 800;
            line-height: 1;
            margin-bottom: 0.5rem;
        }
        
        .impact-label {
            font-size: 1.1rem;
            opacity: 0.9;
        }
        
        /* ===== PARTNERS SECTION ===== */
        .partners-section {
            padding: 5rem 0;
            background: var(--bg-secondary);
        }
        
        .partners-slider {
            position: relative;
            overflow: hidden;
            margin-top: 3rem;
        }
        
        .partners-track {
            display: flex;
            gap: 2rem;
            animation: scrollPartners 40s linear infinite;
            padding: 1rem 0;
        }
        
        .partner-card {
            flex: 0 0 280px;
            background: var(--bg-surface);
            border-radius: var(--border-radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--neutral-200);
            transition: all var(--transition-base);
        }
        
        .partner-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }
        
        .partner-logo {
            height: 180px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            background: white;
            border-bottom: 1px solid var(--neutral-200);
        }
        
        .partner-logo img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }
        
        .partner-info {
            padding: 1.5rem;
        }
        
        .partner-info h4 {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }
        
        .partner-info p {
            color: var(--text-secondary);
            font-size: 0.9rem;
            line-height: 1.5;
            margin-bottom: 1rem;
        }
        
        .partner-type {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            background: var(--gradient-primary);
            color: white;
            border-radius: var(--border-radius-full);
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        @keyframes scrollPartners {
            0% { transform: translateX(0); }
            100% { transform: translateX(calc(-280px * 6 - 2rem * 6)); }
        }
        
        .slider-controls {
            display: flex;
            justify-content: center;
            gap: 1rem;
            margin-top: 2rem;
        }
        
        .slider-btn {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: var(--bg-surface);
            border: 1px solid var(--neutral-200);
            color: var(--text-primary);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all var(--transition-base);
        }
        
        .slider-btn:hover {
            background: var(--charity-blue);
            color: white;
            border-color: var(--charity-blue);
            transform: scale(1.1);
        }
        
        /* ===== TESTIMONIALS SECTION ===== */
        .testimonials-section {
            padding: 5rem 0;
            background: var(--bg-primary);
        }
        
        .testimonials-container {
            max-width: 1000px;
            margin: 0 auto;
            position: relative;
        }
        
        .testimonials-slider {
            overflow: hidden;
            border-radius: var(--border-radius-xl);
            box-shadow: var(--shadow-xl);
        }
        
        .testimonials-track {
            display: flex;
            transition: transform var(--transition-base);
        }
        
        .testimonial-card {
            flex: 0 0 100%;
            background: var(--bg-surface);
            padding: 3rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
            min-height: 400px;
        }
        
        .testimonial-content {
            position: relative;
            padding-left: 2rem;
        }
        
        .testimonial-content::before {
            content: '"';
            position: absolute;
            left: 0;
            top: -1rem;
            font-size: 5rem;
            color: var(--charity-teal);
            opacity: 0.3;
            font-family: serif;
            line-height: 1;
        }
        
        .testimonial-text {
            font-size: 1.25rem;
            line-height: 1.7;
            color: var(--text-secondary);
            margin-bottom: 2rem;
            font-style: italic;
        }
        
        .testimonial-author {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .author-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            overflow: hidden;
        }
        
        .author-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .author-info h4 {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 0.25rem;
        }
        
        .author-info p {
            color: var(--text-tertiary);
            font-size: 0.9rem;
        }
        
        .testimonial-controls {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 2rem;
            margin-top: 2rem;
        }
        
        .testimonial-nav {
            display: flex;
            gap: 0.75rem;
        }
        
        .testimonial-dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: var(--neutral-300);
            cursor: pointer;
            transition: all var(--transition-fast);
        }
        
        .testimonial-dot.active {
            background: var(--charity-blue);
            transform: scale(1.2);
        }
        
        .testimonial-buttons {
            display: flex;
            gap: 1rem;
        }
        
        .testimonial-btn {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: var(--bg-surface);
            border: 1px solid var(--neutral-200);
            color: var(--text-primary);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all var(--transition-base);
        }
        
        .testimonial-btn:hover {
            background: var(--charity-blue);
            color: white;
            border-color: var(--charity-blue);
        }
        
        /* ===== ADD TESTIMONIAL FORM ===== */
        .add-testimonial {
            background: var(--bg-secondary);
            padding: 3rem;
            border-radius: var(--border-radius-xl);
            margin-top: 4rem;
            border: 1px solid var(--neutral-200);
        }
        
        .add-testimonial h3 {
            text-align: center;
            font-size: 1.75rem;
            margin-bottom: 2rem;
            color: var(--text-primary);
        }
        
        .testimonial-form {
            max-width: 600px;
            margin: 0 auto;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--text-primary);
        }
        
        .form-control {
            width: 100%;
            padding: 0.875rem 1rem;
            border: 1px solid var(--neutral-300);
            border-radius: var(--border-radius-md);
            background: var(--bg-surface);
            color: var(--text-primary);
            font-size: 1rem;
            transition: all var(--transition-fast);
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--charity-blue);
            box-shadow: 0 0 0 3px rgba(26, 95, 122, 0.1);
        }
        
        textarea.form-control {
            min-height: 150px;
            resize: vertical;
        }
        
        .rating-input {
            display: flex;
            gap: 0.5rem;
            margin-top: 0.5rem;
        }
        
        .rating-star {
            font-size: 1.5rem;
            color: var(--neutral-300);
            cursor: pointer;
            transition: all var(--transition-fast);
        }
        
        .rating-star:hover,
        .rating-star.active {
            color: var(--charity-gold);
        }
        
        .form-submit {
            display: block;
            width: 100%;
            padding: 1rem;
            background: var(--gradient-primary);
            color: white;
            border: none;
            border-radius: var(--border-radius-md);
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            transition: all var(--transition-base);
            margin-top: 1.5rem;
        }
        
        .form-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(26, 95, 122, 0.2);
        }
        
        /* ===== RESPONSIVE DESIGN ===== */
        
        @media (max-width: 1200px) {
            .programs-grid {
                grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            }
            
            .partner-card {
                flex: 0 0 250px;
            }
            
            @keyframes scrollPartners {
                100% { transform: translateX(calc(-250px * 6 - 2rem * 6)); }
            }
        }
        
        @media (max-width: 880px) {
            .section-header h2 {
                font-size: 2rem;
            }
            
            .programs-section,
            .impact-section,
            .partners-section,
            .testimonials-section {
                padding: 4rem 0;
            }
            
            .impact-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 1.5rem;
            }
            
            .testimonial-card {
                padding: 2rem;
                min-height: 350px;
            }
            
            .testimonial-text {
                font-size: 1.1rem;
            }
            
            .add-testimonial {
                padding: 2rem;
            }
            
            .form-row {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
        }
        
        @media (max-width: 576px) {
            .programs-section,
            .impact-section,
            .partners-section,
            .testimonials-section {
                padding: 3rem 0;
            }
            
            .section-header h2 {
                font-size: 1.75rem;
            }
            
            .section-header p {
                font-size: 1rem;
            }
            
            .programs-grid {
                grid-template-columns: 1fr;
                gap: 1.5rem;
            }
            
            .impact-grid {
                grid-template-columns: 1fr;
            }
            
            .impact-card {
                padding: 2rem 1.5rem;
            }
            
            .impact-number {
                font-size: 2.5rem;
            }
            
            .testimonial-card {
                padding: 1.5rem;
                min-height: 300px;
            }
            
            .testimonial-text {
                font-size: 1rem;
            }
            
            .testimonial-controls {
                flex-direction: column;
                gap: 1.5rem;
            }
            
            .add-testimonial {
                padding: 1.5rem;
            }
            
            .partner-card {
                flex: 0 0 220px;
            }
            
            @keyframes scrollPartners {
                100% { transform: translateX(calc(-220px * 6 - 2rem * 6)); }
            }
        }
        
        @media (max-width: 400px) {
            .author-avatar {
                width: 50px;
                height: 50px;
            }
            
            .author-info h4 {
                font-size: 1.1rem;
            }
            
            .program-content {
                padding: 1.5rem;
            }
            
            .impact-card {
                padding: 1.5rem 1rem;
            }
            
            .partner-info {
                padding: 1.25rem;
            }
        }
        
        /* Dark Theme Support */
        .dark-theme .program-card {
            border-color: var(--neutral-300);
        }
        
        .dark-theme .partner-card {
            border-color: var(--neutral-300);
        }
        
        .dark-theme .partner-logo {
            background: var(--neutral-100);
            border-color: var(--neutral-300);
        }
        
        .dark-theme .testimonial-card {
            background: var(--bg-surface);
        }
        
        .dark-theme .add-testimonial {
            background: var(--neutral-100);
            border-color: var(--neutral-300);
        }
        
        .dark-theme .form-control {
            background: var(--neutral-200);
            border-color: var(--neutral-300);
            color: var(--text-primary);
        }
        
        .dark-theme .slider-btn,
        .dark-theme .testimonial-btn {
            background: var(--neutral-200);
            border-color: var(--neutral-300);
        }
    </style>
</head>
<body>
    <!-- Announcement Bar -->
    <div class="announcement-bar">
        <div class="announcement-content">
            <div class="announcement-item">
                <i class="fas fa-hands-helping"></i>
                <span>Supporting families in need across Morocco</span>
            </div>
            <div class="announcement-item">
                <i class="fas fa-heart"></i>
                <span>Over 12,500 families helped since 2010</span>
            </div>
            <div class="announcement-item">
                <i class="fas fa-users"></i>
                <span>Join 850+ volunteers making a difference</span>
            </div>
            <div class="announcement-item">
                <i class="fas fa-graduation-cap"></i>
                <span>Providing education support to 2,300+ children</span>
            </div>
        </div>
    </div>

    <!-- Main Navigation -->
    <nav class="main-navigation">
        <!-- Logo Section -->
        <div class="logo-section">
            <div class="logo-wrapper">
                <img src="assets/images/image.png" width="70" alt="Together We Give Logo" class="logo">
            </div>
            <div class="brand-identity">
                <div class="brand-name">Together We Give</div>
                <div class="brand-tagline">Humanitarian Charity Association</div>
            </div>
        </div>    
        <!-- Right Controls -->
        <div class="nav-controls">
            <!-- Language Selector -->
            <div class="continer_paron" style="display: flex;flex-direction: row; align-items: center; gap:12px;">
                <div class="language-selector">
                    <!-- <button class="lang-toggle">
                        <div class="lang-flag us">EN</div>
                        <span>English</span>
                        <i class="fas fa-chevron-down" style="font-size: 0.8rem;"></i>
                    </button>
                    <div class="lang-dropdown">
                        <div class="lang-option" onclick="changeLanguage('ar')">
                            <div class="lang-flag ma"><img src="assets/images/morocco.png" width="25" alt="drapo"></div>
                            <span>العربية</span>
                        </div>
                        <div class="lang-option" onclick="changeLanguage('en')">
                            <div class="lang-flag us"><img src="assets/images/usi.png" width="25" alt="drapo"></div>
                            <span>English</span>
                        </div>
                        <div class="lang-option" onclick="changeLanguage('fr')">
                            <div class="lang-flag fr"><img src="assets/images/france.png" width="25" alt="drapo"></div>
                            <span>Français</span>
                        </div>
                    </div> -->
                </div>
                
                <!-- Theme Toggle -->
                <div class="theme-toggle">
                    <input type="checkbox" id="themeToggle" class="theme-checkbox">
                    <label for="themeToggle" class="theme-slider"></label>
                </div>
            </div>
            
            <!-- Auth Buttons -->
            <div class="auth-section">
                <a href="auth/login.html" class="auth-btn btn-login">
                    <i class="fas fa-sign-in-alt"></i>
                    Login
                </a>
                <a href="auth/SignUp.html" class="auth-btn btn-signup">
                    <i class="fas fa-user-plus"></i>
                    Sign Up
                </a>
            </div>
            
            <!-- Mobile Toggle -->
            <button class="mobile-toggle">
                <i class="fas fa-bars"></i>
            </button>
        </div>
        <!-- Center Navigation -->
                 <!-- Center Navigation -->
        <div class="nav-center">
            <!-- Home -->
            <div class="nav-item">
                <a href="#" class="nav-link active">
                    <i class="fas fa-home nav-icon"></i>
                    Home
                </a>
            </div>
            
            <!-- About Dropdown -->
            <div class="nav-item">
                <a href="#" class="nav-link">
                    <i class="fas fa-info-circle nav-icon"></i>
                    About
                    <i class="fas fa-chevron-down" style="font-size: 0.8rem; margin-left: 0.5rem;"></i>
                </a>
                <div class="dropdown-content">
                    <a href="pages/who_we_are.html" class="dropdown-link">
                        <div class="dropdown-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        Who We Are
                    </a>
                    <a href="pages/our_mission.html" class="dropdown-link">
                        <div class="dropdown-icon">
                            <i class="fas fa-bullseye"></i>
                        </div>
                        Our Mission
                    </a>
                    <a href="pages/in_the_news.html" class="dropdown-link">
                        <div class="dropdown-icon">
                            <i class="fas fa-newspaper"></i>
                        </div>
                        In the News
                    </a>
                    <a href="#" class="dropdown-link">
                        <div class="dropdown-icon">
                            <i class="fas fa-award"></i>
                        </div>
                        Awards & Recognition
                    </a>
                </div>
            </div>
            
            <!-- Programs Dropdown -->
            <div class="nav-item">
                <a href="#" class="nav-link">
                    <i class="fas fa-project-diagram nav-icon"></i>
                    Programs
                    <i class="fas fa-chevron-down" style="font-size: 0.8rem; margin-left: 0.5rem;"></i>
                </a>
                <div class="dropdown-content">
                    <a href="#" class="dropdown-link">
                        <div class="dropdown-icon">
                            <i class="fas fa-home"></i>
                        </div>
                        INDH Initiative
                    </a>
                    <a href="dashboard/raports.html" class="dropdown-link">
                        <div class="dropdown-icon">
                        <i class="fas fa-file-alt"></i> <!-- ملف نصي -->
                        </div>
                        Reports
                    </a>
                    <a href="#" class="dropdown-link">
                        <div class="dropdown-icon">
                            <i class="fas fa-mountain"></i>
                        </div>
                        Qimam Program
                    </a>
                    <a href="#" class="dropdown-link">
                        <div class="dropdown-icon">
                            <i class="fas fa-seedling"></i>
                        </div>
                        Tamuri Development
                    </a>
                    <a href="#" class="dropdown-link">
                        <div class="dropdown-icon">
                            <i class="fas fa-lightbulb"></i>
                        </div>
                        Dare Innovation Factory
                    </a>
                    <a href="#" class="dropdown-link">
                        <div class="dropdown-icon">
                            <i class="fas fa-rocket"></i>
                        </div>
                        Tanara Project
                    </a>
                    <a href="#" class="dropdown-link">
                        <div class="dropdown-icon">
                            <i class="fas fa-flask"></i>
                        </div>
                        D.Lab Research
                    </a>
                </div>
            </div>

            <!-- members -->
            <div class="nav-item">
                <a href="pages/office_members.html" class="nav-link">
                    <i class="fas fa-users nav-icon"></i> <!-- أيقونة المستخدمين -->
                    Office members
                </a>
            </div>
            
            <!-- Impact -->
            <div class="nav-item">
                <a href="#" class="nav-link">
                    <i class="fas fa-chart-line nav-icon"></i>
                    Our Impact
                </a>
            </div>
            
            <!-- Publications -->
            <div class="nav-item">
                <a href="#" class="nav-link">
                    <i class="fas fa-book-open nav-icon"></i>
                    Publications
                </a>
            </div>
            
            <!-- Get Involved Button -->
            <a href="#" class="donate-btn">
                <i class="fas fa-hands"></i>
                Get Involved
            </a>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section">
        <h1 class="hero-title">Together, We Build Better Futures</h1>
        <p class="hero-subtitle">
            A humanitarian charity association dedicated to supporting children and families in need across the Kingdom of Morocco. 
            We provide financial assistance, food supplies, and educational support to create sustainable change in communities.
        </p>
        <div style="display: flex; flex-wrap: wrap; gap: 1rem; justify-content: center; margin-top: 2rem;">
            <a href="#" class="auth-btn btn-signup" style="background: white; color: var(--charity-blue);">
                <i class="fas fa-heart"></i>
                Donate Now
            </a>
            <a href="#" class="auth-btn btn-login" style="background: transparent; border: 2px solid white; color: white;">
                <i class="fas fa-play-circle"></i>
                Watch Our Story
            </a>
        </div>
    </section>

    <!-- Featured Programs Section -->
    <section class="programs-section">
        <div class="main-content">
            <div class="section-header">
                <h2>Our Featured Programs</h2>
                <p>We implement comprehensive programs that address the most pressing needs of communities across Morocco. Our initiatives create lasting impact through sustainable solutions.</p>
            </div>
            
            <div class="programs-grid">
                <div class="program-card">
                    <div class="program-image">
                        <img src="https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" alt="Children Education Program">
                    </div>
                    <div class="program-content">
                        <h3>Education for Every Child</h3>
                        <p>Providing school supplies, tuition support, and educational resources to ensure underprivileged children have access to quality education and opportunities for a brighter future.</p>
                        <a href="#" class="program-link">
                            Learn More
                            <i class="fas fa-arrow-right"></i>
                        </a>
                        <div class="program-stats">
                            <div class="program-stat">
                                <span class="stat-value">500+</span>
                                <span class="stat-label">Children Supported</span>
                            </div>
                            <div class="program-stat">
                                <span class="stat-value">12</span>
                                <span class="stat-label">Schools Partnered</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="program-card">
                    <div class="program-image">
                        <img src="https://images.unsplash.com/photo-1559028012-481c04fa702d?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" alt="Food Distribution Program">
                    </div>
                    <div class="program-content">
                        <h3>Monthly Food Support</h3>
                        <p>Distributing nutritious food packages to families facing food insecurity. Our monthly distributions ensure that basic nutritional needs are met throughout the year.</p>
                        <a href="#" class="program-link">
                            Learn More
                            <i class="fas fa-arrow-right"></i>
                        </a>
                        <div class="program-stats">
                            <div class="program-stat">
                                <span class="stat-value">2,500+</span>
                                <span class="stat-label">Families Served</span>
                            </div>
                            <div class="program-stat">
                                <span class="stat-value">45</span>
                                <span class="stat-label">Tonnes Distributed</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="program-card">
                    <div class="program-image">
                        <img src="https://images.unsplash.com/photo-1582213782179-e0d53f98f2ca?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" alt="Healthcare Initiative">
                    </div>
                    <div class="program-content">
                        <h3>Healthcare Access Initiative</h3>
                        <p>Providing medical check-ups, essential medications, and healthcare services to remote communities through mobile clinics and partnerships with local healthcare providers.</p>
                        <a href="#" class="program-link">
                            Learn More
                            <i class="fas fa-arrow-right"></i>
                        </a>
                        <div class="program-stats">
                            <div class="program-stat">
                                <span class="stat-value">3,000+</span>
                                <span class="stat-label">Medical Services</span>
                            </div>
                            <div class="program-stat">
                                <span class="stat-value">8</span>
                                <span class="stat-label">Mobile Clinics</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Impact Statistics Section -->
    <section class="impact-section">
        <div class="main-content">
            <div class="section-header">
                <h2 style="color: white; -webkit-text-fill-color: white;">Our Impact in Numbers</h2>
                <p style="color: rgba(255, 255, 255, 0.9);">Through the generous support of our donors and partners, we have been able to create meaningful change in communities across Morocco.</p>
            </div>
            
            <div class="impact-grid">
                <div class="impact-card">
                    <i class="fas fa-home impact-icon"></i>
                    <div class="impact-number">10,000+</div>
                    <div class="impact-label">Families Supported</div>
                </div>
                
                <div class="impact-card">
                    <i class="fas fa-child impact-icon"></i>
                    <div class="impact-number">15,000+</div>
                    <div class="impact-label">Children Helped</div>
                </div>
                
                <div class="impact-card">
                    <i class="fas fa-graduation-cap impact-icon"></i>
                    <div class="impact-number">500+</div>
                    <div class="impact-label">Students Sponsored</div>
                </div>
                
                <div class="impact-card">
                    <i class="fas fa-hands-helping impact-icon"></i>
                    <div class="impact-number">50+</div>
                    <div class="impact-label">Communities Reached</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Partners & Supporters Section -->
    <section class="partners-section">
        <div class="main-content">
            <div class="section-header">
                <h2>Our Partners & Supporters</h2>
                <p>We are grateful for the support of organizations, companies, and government entities that share our vision and help us amplify our impact across Morocco.</p>
            </div>
            
            <div class="partners-slider">
                <div class="partners-track" id="partnersTrack">
                    <!-- Partner 1 -->
                    <div class="partner-card">
                        <div class="partner-logo">
                            <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/2/2f/Google_2015_logo.svg/320px-Google_2015_logo.svg.png" alt="Google">
                        </div>
                        <div class="partner-info">
                            <h4>Google.org</h4>
                            <p>Technology partner providing digital infrastructure and support for our educational programs.</p>
                            <span class="partner-type">Technology Partner</span>
                        </div>
                    </div>
                    
                    <!-- Partner 2 -->
                    <div class="partner-card">
                        <div class="partner-logo">
                            <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/f/fa/Apple_logo_black.svg/320px-Apple_logo_black.svg.png" alt="Apple">
                        </div>
                        <div class="partner-info">
                            <h4>Apple</h4>
                            <p>Supports our digital literacy programs with equipment and training resources.</p>
                            <span class="partner-type">Education Partner</span>
                        </div>
                    </div>
                    
                    <!-- Partner 3 -->
                    <div class="partner-card">
                        <div class="partner-logo">
                            <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/9/96/Microsoft_logo_%282012%29.svg/320px-Microsoft_logo_%282012%29.svg.png" alt="Microsoft">
                        </div>
                        <div class="partner-info">
                            <h4>Microsoft Philanthropies</h4>
                            <p>Provides software licenses and technical training for our community centers.</p>
                            <span class="partner-type">Technology Partner</span>
                        </div>
                    </div>
                    
                    <!-- Partner 4 -->
                    <div class="partner-card">
                        <div class="partner-logo">
                            <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/1/16/Former_Aramco_logo.svg/320px-Former_Aramco_logo.svg.png" alt="Aramco">
                        </div>
                        <div class="partner-info">
                            <h4>Aramco</h4>
                            <p>Major donor supporting our infrastructure development and community projects.</p>
                            <span class="partner-type">Corporate Donor</span>
                        </div>
                    </div>
                    
                    <!-- Partner 5 -->
                    <div class="partner-card">
                        <div class="partner-logo">
                            <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/c/c0/Banque_Mondiale_logo.svg/320px-Banque_Mondiale_logo.svg.png" alt="World Bank">
                        </div>
                        <div class="partner-info">
                            <h4>World Bank Group</h4>
                            <p>Supports sustainable development projects and community empowerment initiatives.</p>
                            <span class="partner-type">Development Partner</span>
                        </div>
                    </div>
                    
                    <!-- Partner 6 -->
                    <div class="partner-card">
                        <div class="partner-logo">
                            <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/2/2e/UNICEF_Logo.svg/320px-UNICEF_Logo.svg.png" alt="UNICEF">
                        </div>
                        <div class="partner-info">
                            <h4>UNICEF Morocco</h4>
                            <p>Collaborates on child protection and education programs across the country.</p>
                            <span class="partner-type">Humanitarian Partner</span>
                        </div>
                    </div>
                    
                    <!-- Duplicate cards for infinite scroll effect -->
                    <!-- Partner 1 -->
                    <div class="partner-card">
                        <div class="partner-logo">
                            <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/2/2f/Google_2015_logo.svg/320px-Google_2015_logo.svg.png" alt="Google">
                        </div>
                        <div class="partner-info">
                            <h4>Google.org</h4>
                            <p>Technology partner providing digital infrastructure and support for our educational programs.</p>
                            <span class="partner-type">Technology Partner</span>
                        </div>
                    </div>
                    
                    <!-- Partner 2 -->
                    <div class="partner-card">
                        <div class="partner-logo">
                            <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/f/fa/Apple_logo_black.svg/320px-Apple_logo_black.svg.png" alt="Apple">
                        </div>
                        <div class="partner-info">
                            <h4>Apple</h4>
                            <p>Supports our digital literacy programs with equipment and training resources.</p>
                            <span class="partner-type">Education Partner</span>
                        </div>
                    </div>
                    
                    <!-- Partner 3 -->
                    <div class="partner-card">
                        <div class="partner-logo">
                            <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/9/96/Microsoft_logo_%282012%29.svg/320px-Microsoft_logo_%282012%29.svg.png" alt="Microsoft">
                        </div>
                        <div class="partner-info">
                            <h4>Microsoft Philanthropies</h4>
                            <p>Provides software licenses and technical training for our community centers.</p>
                            <span class="partner-type">Technology Partner</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="slider-controls">
                <button class="slider-btn" id="prevPartner">
                    <i class="fas fa-chevron-left"></i>
                </button>
                <button class="slider-btn" id="pausePartner">
                    <i class="fas fa-pause"></i>
                </button>
                <button class="slider-btn" id="nextPartner">
                    <i class="fas fa-chevron-right"></i>
                </button>
            </div>
        </div>
    </section>

    <!-- Testimonials Section -->
    <section class="testimonials-section">
        <div class="main-content">
            <div class="section-header">
                <h2>Stories of Hope & Transformation</h2>
                <p>Hear from the families and individuals whose lives have been positively impacted by our programs and initiatives.</p>
            </div>
            
            <div class="testimonials-container">
                <div class="testimonials-slider">
                    <div class="testimonials-track" id="testimonialsTrack">
                        <!-- Testimonial 1 -->
                        <div class="testimonial-card">
                            <div class="testimonial-content">
                                <p class="testimonial-text">"Thanks to the educational support from the charity, my daughter Aisha was able to continue her studies and is now the first in our family to attend university. This support has changed our family's future forever."</p>
                                <div class="testimonial-author">
                                    <div class="author-avatar">
                                        <img src="https://images.unsplash.com/photo-1544005313-94ddf0286df2?ixlib=rb-4.0.3&auto=format&fit=crop&w=200&q=80" alt="Fatima Alami">
                                    </div>
                                    <div class="author-info">
                                        <h4>Fatima Alami</h4>
                                        <p>Mother of Scholarship Recipient, Casablanca</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Testimonial 2 -->
                        <div class="testimonial-card">
                            <div class="testimonial-content">
                                <p class="testimonial-text">"During the difficult times when my husband lost his job, the monthly food packages from the charity were a lifesaver for our family of five. They gave us hope and helped us get back on our feet."</p>
                                <div class="testimonial-author">
                                    <div class="author-avatar">
                                        <img src="https://images.unsplash.com/photo-1582750433449-648ed127bb54?ixlib=rb-4.0.3&auto=format&fit=crop&w=200&q=80" alt="Mohammed Benali">
                                    </div>
                                    <div class="author-info">
                                        <h4>Mohammed Benali</h4>
                                        <p>Father of Three, Marrakech</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Testimonial 3 -->
                        <div class="testimonial-card">
                            <div class="testimonial-content">
                                <p class="testimonial-text">"The healthcare initiative provided free medical check-ups for our entire village. Many health issues were detected early, and lives were saved. We are forever grateful for this blessing."</p>
                                <div class="testimonial-author">
                                    <div class="author-avatar">
                                        <img src="https://images.unsplash.com/photo-1594824434340-7e7dfc37cabb?ixlib=rb-4.0.3&auto=format&fit=crop&w=200&q=80" alt="Dr. Samira Khoury">
                                    </div>
                                    <div class="author-info">
                                        <h4>Dr. Samira Khoury</h4>
                                        <p>Village Health Volunteer, Atlas Mountains</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Testimonial 4 -->
                        <div class="testimonial-card">
                            <div class="testimonial-content">
                                <p class="testimonial-text">"As a corporate partner, we've seen firsthand the transparency and impact of this charity. Every donation makes a real difference, and the reports show exactly how funds are used to help communities."</p>
                                <div class="testimonial-author">
                                    <div class="author-avatar">
                                        <img src="https://images.unsplash.com/photo-1560250097-0b93528c311a?ixlib=rb-4.0.3&auto=format&fit=crop&w=200&q=80" alt="Karim Hassan">
                                    </div>
                                    <div class="author-info">
                                        <h4>Karim Hassan</h4>
                                        <p>Corporate Partnership Manager, Rabat</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="testimonial-controls">
                    <div class="testimonial-nav" id="testimonialDots">
                        <div class="testimonial-dot active" data-slide="0"></div>
                        <div class="testimonial-dot" data-slide="1"></div>
                        <div class="testimonial-dot" data-slide="2"></div>
                        <div class="testimonial-dot" data-slide="3"></div>
                    </div>
                    
                    <div class="testimonial-buttons">
                        <button class="testimonial-btn" id="prevTestimonial">
                            <i class="fas fa-chevron-left"></i>
                        </button>
                        <button class="testimonial-btn" id="nextTestimonial">
                            <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Add Testimonial Form -->
            <div class="add-testimonial">
                <h3>Share Your Story</h3>
                <form class="testimonial-form" id="testimonialForm">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="name">Full Name</label>
                            <input type="text" id="name" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label for="location">City/Region</label>
                            <input type="text" id="location" class="form-control" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="relationship">Your Relationship to the Charity</label>
                        <select id="relationship" class="form-control" required>
                            <option value="">Select an option</option>
                            <option value="beneficiary">Beneficiary / Recipient</option>
                            <option value="donor">Donor / Supporter</option>
                            <option value="volunteer">Volunteer</option>
                            <option value="partner">Partner Organization</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="testimonial">Your Testimonial</label>
                        <textarea id="testimonial" class="form-control" placeholder="Share your experience with our charity..." required></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>How would you rate your experience?</label>
                        <div class="rating-input">
                            <span class="rating-star" data-rating="1">★</span>
                            <span class="rating-star" data-rating="2">★</span>
                            <span class="rating-star" data-rating="3">★</span>
                            <span class="rating-star" data-rating="4">★</span>
                            <span class="rating-star" data-rating="5">★</span>
                        </div>
                        <input type="hidden" id="rating" name="rating" value="0">
                    </div>
                    
                    <button type="submit" class="form-submit">Submit Your Testimonial</button>
                </form>
            </div>
        </div>
    </section>

    <!-- Demo Content -->
    <!-- Footer -->
        <!-- Footer content will be included here -->
        <?php include 'includes/footer.php'; ?>
    <!-- Scripts -->
    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
    <script src="assets/js/main.js"></script>
     <script>
        // Mobile Navigation Toggle
        document.querySelector('.mobile-toggle').addEventListener('click', function() {
            const navCenter = document.querySelector('.nav-center');
            navCenter.classList.toggle('mobile-open');
            
            // Toggle icon
            const icon = this.querySelector('i');
            if (navCenter.classList.contains('mobile-open')) {
                icon.className = 'fas fa-times';
            } else {
                icon.className = 'fas fa-bars';
            }
        });
        
        // Dropdown functionality for mobile
        document.querySelectorAll('.nav-item').forEach(item => {
            if (window.innerWidth <= 1200) {
                const link = item.querySelector('.nav-link');
                const dropdown = item.querySelector('.dropdown-content');
                
                if (dropdown) {
                    link.addEventListener('click', function(e) {
                        e.preventDefault();
                        dropdown.classList.toggle('show');
                    });
                }
            }
        });
        
        // Theme Toggle
        const themeCheckbox = document.querySelector('.theme-checkbox');
        const prefersDarkScheme = window.matchMedia('(prefers-color-scheme: dark)');
        
        // Check for saved theme preference or use OS preference
        const currentTheme = localStorage.getItem('theme') || 
            (prefersDarkScheme.matches ? 'dark' : 'light');
        
        if (currentTheme === 'dark') {
            themeCheckbox.checked = true;
            document.body.classList.add('dark-theme');
        }
        
        themeCheckbox.addEventListener('change', function() {
            if (this.checked) {
                document.body.classList.add('dark-theme');
                localStorage.setItem('theme', 'dark');
            } else {
                document.body.classList.remove('dark-theme');
                localStorage.setItem('theme', 'light');
            }
        });
        
        // Language Selector
        document.querySelectorAll('.lang-option').forEach(option => {
            option.addEventListener('click', function() {
                const flag = this.querySelector('.lang-flag').cloneNode(true);
                const text = this.querySelector('span').textContent;
                
                // Update all language toggles
                document.querySelectorAll('.lang-toggle').forEach(toggle => {
                    const currentFlag = toggle.querySelector('.lang-flag');
                    const currentText = toggle.querySelector('span');
                    
                    currentFlag.replaceWith(flag.cloneNode(true));
                    currentText.textContent = text;
                });
            });
        });
        
        // Mobile Language Selector
        const mobileLangSelector = document.querySelector('.mobile-lang-selector');
        if (mobileLangSelector) {
            const mobileLangToggle = mobileLangSelector.querySelector('.lang-toggle');
            
            mobileLangToggle.addEventListener('click', function() {
                mobileLangSelector.classList.toggle('active');
            });
            
            // Close dropdown when clicking outside
            document.addEventListener('click', function(event) {
                if (!mobileLangSelector.contains(event.target)) {
                    mobileLangSelector.classList.remove('active');
                }
            });
        }
        
        // Partners Slider
        const partnersTrack = document.getElementById('partnersTrack');
        const prevPartnerBtn = document.getElementById('prevPartner');
        const nextPartnerBtn = document.getElementById('nextPartner');
        const pausePartnerBtn = document.getElementById('pausePartner');
        
        let partnerPosition = 0;
        let partnerSpeed = 1;
        let isPartnerPaused = false;
        let partnerAnimationId;
        
        function animatePartners() {
            if (!isPartnerPaused) {
                partnerPosition -= partnerSpeed;
                if (partnerPosition < -partnersTrack.scrollWidth / 2) {
                    partnerPosition = 0;
                }
                partnersTrack.style.transform = `translateX(${partnerPosition}px)`;
            }
            partnerAnimationId = requestAnimationFrame(animatePartners);
        }
        
        // Start animation
        animatePartners();
        
        // Partner slider controls
        prevPartnerBtn.addEventListener('click', () => {
            partnerPosition += 300;
            if (partnerPosition > 0) {
                partnerPosition = -partnersTrack.scrollWidth / 2 + 300;
            }
        });
        
        nextPartnerBtn.addEventListener('click', () => {
            partnerPosition -= 300;
            if (partnerPosition < -partnersTrack.scrollWidth / 2) {
                partnerPosition = 0;
            }
        });
        
        pausePartnerBtn.addEventListener('click', () => {
            isPartnerPaused = !isPartnerPaused;
            const icon = pausePartnerBtn.querySelector('i');
            icon.className = isPartnerPaused ? 'fas fa-play' : 'fas fa-pause';
        });
        
        // Testimonials Slider
        const testimonialsTrack = document.getElementById('testimonialsTrack');
        const testimonialDots = document.getElementById('testimonialDots').children;
        const prevTestimonialBtn = document.getElementById('prevTestimonial');
        const nextTestimonialBtn = document.getElementById('nextTestimonial');
        
        let currentTestimonial = 0;
        const totalTestimonials = testimonialsTrack.children.length;
        
        function updateTestimonialSlider() {
            testimonialsTrack.style.transform = `translateX(-${currentTestimonial * 100}%)`;
            
            // Update dots
            Array.from(testimonialDots).forEach((dot, index) => {
                dot.classList.toggle('active', index === currentTestimonial);
            });
        }
        
        // Auto-slide testimonials
        let testimonialInterval = setInterval(() => {
            currentTestimonial = (currentTestimonial + 1) % totalTestimonials;
            updateTestimonialSlider();
        }, 5000);
        
        // Testimonial controls
        prevTestimonialBtn.addEventListener('click', () => {
            clearInterval(testimonialInterval);
            currentTestimonial = (currentTestimonial - 1 + totalTestimonials) % totalTestimonials;
            updateTestimonialSlider();
            testimonialInterval = setInterval(() => {
                currentTestimonial = (currentTestimonial + 1) % totalTestimonials;
                updateTestimonialSlider();
            }, 5000);
        });
        
        nextTestimonialBtn.addEventListener('click', () => {
            clearInterval(testimonialInterval);
            currentTestimonial = (currentTestimonial + 1) % totalTestimonials;
            updateTestimonialSlider();
            testimonialInterval = setInterval(() => {
                currentTestimonial = (currentTestimonial + 1) % totalTestimonials;
                updateTestimonialSlider();
            }, 5000);
        });
        
        // Testimonial dots
        Array.from(testimonialDots).forEach((dot, index) => {
            dot.addEventListener('click', () => {
                clearInterval(testimonialInterval);
                currentTestimonial = index;
                updateTestimonialSlider();
                testimonialInterval = setInterval(() => {
                    currentTestimonial = (currentTestimonial + 1) % totalTestimonials;
                    updateTestimonialSlider();
                }, 5000);
            });
        });
        
        // Rating Stars
        const ratingStars = document.querySelectorAll('.rating-star');
        const ratingInput = document.getElementById('rating');
        
        ratingStars.forEach(star => {
            star.addEventListener('click', function() {
                const rating = this.getAttribute('data-rating');
                ratingInput.value = rating;
                
                ratingStars.forEach((s, index) => {
                    if (index < rating) {
                        s.classList.add('active');
                    } else {
                        s.classList.remove('active');
                    }
                });
            });
            
            star.addEventListener('mouseover', function() {
                const rating = this.getAttribute('data-rating');
                ratingStars.forEach((s, index) => {
                    if (index < rating) {
                        s.style.color = 'var(--charity-gold)';
                    }
                });
            });
            
            star.addEventListener('mouseout', function() {
                const currentRating = ratingInput.value;
                ratingStars.forEach((s, index) => {
                    if (index >= currentRating) {
                        s.style.color = 'var(--neutral-300)';
                    }
                });
            });
        });
        
        // Testimonial Form Submission
        const testimonialForm = document.getElementById('testimonialForm');
        
        testimonialForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Get form values
            const name = document.getElementById('name').value;
            const location = document.getElementById('location').value;
            const relationship = document.getElementById('relationship').value;
            const testimonialText = document.getElementById('testimonial').value;
            const rating = ratingInput.value;
            
            // Simple validation
            if (rating === '0') {
                alert('Please select a rating');
                return;
            }
            
            // In a real application, you would send this data to a server
            // For demo purposes, we'll just show a success message
            alert('Thank you for sharing your story! Your testimonial has been submitted for review.');
            
            // Reset form
            testimonialForm.reset();
            ratingInput.value = '0';
            ratingStars.forEach(star => {
                star.classList.remove('active');
                star.style.color = 'var(--neutral-300)';
            });
        });
        
        // Responsive adjustments
        function handleResponsive() {
            if (window.innerWidth <= 1200) {
                // Mobile navigation adjustments
                document.querySelectorAll('.nav-item').forEach(item => {
                    const link = item.querySelector('.nav-link');
                    const dropdown = item.querySelector('.dropdown-content');
                    
                    if (dropdown) {
                        // Remove existing event listeners
                        const newLink = link.cloneNode(true);
                        link.parentNode.replaceChild(newLink, link);
                        
                        newLink.addEventListener('click', function(e) {
                            e.preventDefault();
                            dropdown.classList.toggle('show');
                        });
                    }
                });
            } else {
                // Desktop navigation adjustments
                document.querySelectorAll('.dropdown-content').forEach(dropdown => {
                    dropdown.classList.remove('show');
                });
            }
        }
        
        // Initial responsive setup
        handleResponsive();
        
        // Listen for window resize
        window.addEventListener('resize', handleResponsive);
        
        // Clean up animation frame on page unload
        window.addEventListener('beforeunload', () => {
            cancelAnimationFrame(partnerAnimationId);
        });
    </script>
</body>
</html>