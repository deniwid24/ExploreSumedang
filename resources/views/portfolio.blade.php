<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Portofolio Pengembang - Mahasiswa Informatika yang tertarik pada Web Development, IoT, dan Artificial Intelligence.">
    <meta name="author" content="Pengembang">

    <title>Pengembang | Tech Portfolio</title>
@vite(['resources/css/style.css', 'resources/js/app.js'])
    
</head>
<body>

    <!-- NAVBAR -->
    <header class="navbar">
        <div class="container nav-container">
            <a href="#home" class="logo">
                <span class="logo-symbol">&lt;/&gt;</span>
                <span>PORTOFOLIO<span class="logo-blue">.DEV</span></span>
            </a>

            <button class="menu-toggle" id="menuToggle" aria-label="Buka navigasi">
                <span></span>
                <span></span>
                <span></span>
            </button>

            <nav class="nav-menu" id="navMenu">
                <a href="#home" class="nav-link active">Beranda</a>
                <a href="#about" class="nav-link">Tentang</a>
                <a href="#skills" class="nav-link">Keahlian</a>
                <a href="#projects" class="nav-link">Proyek</a>
                <a href="#contact" class="nav-link nav-contact">Hubungi Saya <span>↗</span></a>
            </nav>
        </div>
    </header>

    <main>
        <!-- HERO -->
        <section class="hero section" id="home">
            <div class="hero-grid"></div>

            <div class="container hero-content">
                <div class="hero-text reveal">
                    <div class="availability">
                        <span class="status-dot"></span>
                        Mahasiswa Informatika · Technology Enthusiast
                    </div>

                    <p class="eyebrow">HALO, SELAMAT DATANG DI WEBSITE SAYA</p>

                    <h1>
                        Saya <span class="text-gradient">Pengembang.</span>
                        <br>
                        Membangun Ide,
                        <br>
                        Menjadi Teknologi<span class="blue-dot">.</span>
                    </h1>

                    <p class="hero-description">
                        Saya mahasiswa Informatika yang senang mengeksplorasi dunia
                        teknologi melalui pengembangan web, Internet of Things,
                        dan Artificial Intelligence.
                    </p>

                    <div class="hero-actions">
                        <a href="#projects" class="btn btn-primary">
                            Jelajahi Proyek <span>↗</span>
                        </a>
                        <a href="#about" class="btn btn-outline">
                            Kenali Saya
                        </a>
                    </div>

                    <div class="hero-social">
                        <span>FOKUS SAYA</span>
                        <span class="social-line"></span>
                        <span>WEB DEVELOPMENT</span>
                        <span>·</span>
                        <span>IoT</span>
                        <span>·</span>
                        <span>AI</span>
                    </div>
                </div>

                <div class="hero-visual reveal">
                    <div class="visual-orbit orbit-one"></div>
                    <div class="visual-orbit orbit-two"></div>

                    <div class="code-card">
                        <div class="code-header">
                            <div class="window-dots">
                                <i></i><i></i><i></i>
                            </div>
                            <span>developer.js</span>
                            <span class="code-menu">•••</span>
                        </div>

                        <div class="code-content">
                            <p><span class="code-purple">const</span> <span class="code-blue">developer</span> = {</p>
                            <p class="indent">name: <span class="code-green">'Pengembang'</span>,</p>
                            <p class="indent">field: <span class="code-green">'Informatika'</span>,</p>
                            <p class="indent">interests: [</p>
                            <p class="indent-two"><span class="code-green">'Web Development'</span>,</p>
                            <p class="indent-two"><span class="code-green">'Internet of Things'</span>,</p>
                            <p class="indent-two"><span class="code-green">'Artificial Intelligence'</span></p>
                            <p class="indent">],</p>
                            <p class="indent">status: <span class="code-orange">'Learning & Building'</span></p>
                            <p>};</p>
                            <br>
                            <p><span class="code-purple">return</span> <span class="code-blue">developer</span>;</p>
                        </div>

                        <div class="code-footer">
                            <span><span class="status-dot"></span> Ready to create</span>
                            <span>JavaScript</span>
                        </div>
                    </div>

                    <div class="floating-tag tag-top">
                        <span>✦</span> Creative Thinking
                    </div>

                    <div class="floating-tag tag-bottom">
                        <span>⌘</span> Build Something Useful
                    </div>

                    <div class="visual-label">01 / PERSONAL PORTFOLIO</div>
                </div>
            </div>

            <div class="container hero-bottom">
                <span>SCROLL UNTUK MENJELAJAHI</span>
                <span class="scroll-line"></span>
                <span>2026</span>
            </div>
        </section>

        <!-- ABOUT -->
        <section class="section about-section" id="about">
            <div class="container">
                <div class="section-heading reveal">
                    <span class="section-number">01 — ABOUT ME</span>
                    <h2>Berawal dari rasa ingin tahu,<br><span>berkembang melalui eksplorasi.</span></h2>
                </div>

                <div class="about-layout">
                    <div class="about-intro reveal">
                        <div class="about-mark">DW<span>.</span></div>
                        <p class="about-quote">
                            "Saya percaya bahwa proses mencoba, gagal, dan memperbaiki
                            adalah bagian penting dari menciptakan sesuatu yang hebat."
                        </p>
                    </div>

                    <div class="about-detail reveal">
                        <p>
                            Perkenalkan, saya <strong>Pengembang</strong>, mahasiswa
                            Program Studi Informatika. Saya memiliki ketertarikan
                            terhadap perkembangan teknologi dan bagaimana teknologi
                            dapat diterapkan untuk membantu kehidupan sehari-hari.
                        </p>

                        <p>
                            Saya tertarik menggabungkan perangkat keras dan perangkat
                            lunak, mulai dari membuat sistem berbasis ESP32, merancang
                            antarmuka aplikasi, hingga mengembangkan chatbot sederhana.
                        </p>

                        <p>
                            Bagi saya, setiap proyek bukan hanya tentang hasil akhir,
                            tetapi juga tentang pengalaman dan pengetahuan baru yang
                            diperoleh selama proses pengerjaan.
                        </p>

                        <div class="about-facts">
                            <div>
                                <strong>01</strong>
                                <span>Terus belajar</span>
                            </div>
                            <div>
                                <strong>02</strong>
                                <span>Berani mencoba</span>
                            </div>
                            <div>
                                <strong>03</strong>
                                <span>Menciptakan solusi</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- SKILLS -->
        <section class="section skills-section" id="skills">
            <div class="container">
                <div class="section-heading reveal">
                    <span class="section-number">02 — EXPERTISE</span>
                    <h2>Teknologi yang sedang<br><span>saya pelajari dan kembangkan.</span></h2>
                    <p class="section-description">
                        Beberapa bidang yang menjadi fokus eksplorasi dan pengembangan kemampuan saya.
                    </p>
                </div>

                <div class="skills-grid">
                    <article class="skill-card reveal">
                        <div class="skill-icon">&lt;/&gt;</div>
                        <span class="skill-index">01</span>
                        <h3>Web Development</h3>
                        <p>Membangun halaman web dan aplikasi dengan struktur yang terorganisasi dan antarmuka yang responsif.</p>
                        <div class="skill-tags">
                            <span>HTML</span><span>CSS</span><span>PHP</span><span>Laravel</span>
                        </div>
                    </article>

                    <article class="skill-card reveal">
                        <div class="skill-icon">⌁</div>
                        <span class="skill-index">02</span>
                        <h3>Internet of Things</h3>
                        <p>Menghubungkan sensor, mikrokontroler, dan perangkat elektronik untuk membangun sistem otomatisasi.</p>
                        <div class="skill-tags">
                            <span>ESP32</span><span>Sensor</span><span>Relay</span><span>IoT</span>
                        </div>
                    </article>

                    <article class="skill-card reveal">
                        <div class="skill-icon">✳</div>
                        <span class="skill-index">03</span>
                        <h3>Artificial Intelligence</h3>
                        <p>Mengeksplorasi chatbot dan pemanfaatan kecerdasan buatan untuk membantu kebutuhan informasi.</p>
                        <div class="skill-tags">
                            <span>Python</span><span>Chatbot</span><span>Machine Learning</span>
                        </div>
                    </article>

                    <article class="skill-card reveal">
                        <div class="skill-icon">▧</div>
                        <span class="skill-index">04</span>
                        <h3>UI/UX Design</h3>
                        <p>Merancang alur penggunaan dan tampilan antarmuka agar lebih mudah dipahami oleh pengguna.</p>
                        <div class="skill-tags">
                            <span>Figma</span><span>Wireframe</span><span>Prototype</span>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <!-- PROJECTS -->
        <section class="section projects-section" id="projects">
            <div class="container">
                <div class="section-heading project-heading reveal">
                    <div>
                        <span class="section-number">03 — SELECTED WORKS</span>
                        <h2>Proyek yang menjadi<br><span>bagian dari perjalanan saya.</span></h2>
                    </div>
                    <p class="section-description">
                        Bukan sekadar ide, tetapi proses belajar untuk membangun solusi melalui teknologi.
                    </p>
                </div>

                <div class="project-toolbar reveal">
                    <span>PORTFOLIO / 03 PROJECTS</span>
                    <div class="project-filters">
                        <button class="filter-btn active" data-filter="all">Semua</button>
                        <button class="filter-btn" data-filter="iot">IoT</button>
                        <button class="filter-btn" data-filter="web">Web & AI</button>
                    </div>
                </div>

                <div class="projects-grid">

                    <article class="project-card reveal" data-category="iot">
                        <div class="project-visual project-iot">
                            <div class="project-visual-top">
                                <span>PROJECT_001</span>
                                <span>IoT SYSTEM</span>
                            </div>
                            <div class="iot-illustration">
                                <div class="iot-circle">
                                    <span>ESP32</span>
                                    <small>SMART SYSTEM</small>
                                </div>
                                <span class="iot-node node-one">TEMP</span>
                                <span class="iot-node node-two">SENSOR</span>
                                <span class="iot-node node-three">SECURITY</span>
                                <div class="iot-connector connector-one"></div>
                                <div class="iot-connector connector-two"></div>
                            </div>
                            <div class="project-visual-bottom">CONNECTED ENVIRONMENT <span>↗</span></div>
                        </div>

                        <div class="project-info">
                            <div class="project-meta">
                                <span>INTERNET OF THINGS</span>
                                <span>01 / 03</span>
                            </div>
                            <h3>Smart Room & Smart Door</h3>
                            <p>
                                Konsep sistem rumah pintar yang menggabungkan pemantauan
                                suhu, kontrol perangkat elektronik, dan keamanan pintu
                                menggunakan ESP32 dan ESP32-CAM.
                            </p>
                            <div class="project-tech">
                                <span>ESP32</span><span>ESP32-CAM</span><span>Sensor</span><span>Blynk</span>
                            </div>
                            <div class="project-status"><span></span> Proyek pengembangan</div>
                        </div>
                    </article>

                    <article class="project-card reveal" data-category="web">
                        <div class="project-visual project-xplore">
                            <div class="project-visual-top">
                                <span>PROJECT_002</span>
                                <span>WEB / UI UX</span>
                            </div>
                            <div class="xplore-screen">
                                <div class="xplore-nav">
                                    <strong>Xplore<span>.</span></strong>
                                    <span>Wisata &nbsp; Kuliner &nbsp; UMKM</span>
                                </div>
                                <div class="xplore-content">
                                    <small>JELAJAHI DAERAHMU</small>
                                    <strong>Temukan Cerita<br>di Setiap Perjalanan.</strong>
                                    <div class="xplore-search">Cari destinasi favoritmu... <span>⌕</span></div>
                                </div>
                                <div class="xplore-cards">
                                    <i></i><i></i><i></i>
                                </div>
                            </div>
                            <div class="project-visual-bottom">LOCAL DISCOVERY PLATFORM <span>↗</span></div>
                        </div>

                        <div class="project-info">
                            <div class="project-meta">
                                <span>DIGITAL PLATFORM</span>
                                <span>02 / 03</span>
                            </div>
                            <h3>Xplore Sumedang</h3>
                            <p>
                                Konsep platform digital untuk memperkenalkan wisata,
                                kuliner, dan UMKM lokal Sumedang, dilengkapi chatbot
                                BINO AI untuk membantu rekomendasi perjalanan.
                            </p>
                            <div class="project-tech">
                                <span>Figma</span><span>UI/UX</span><span>Chatbot AI</span>
                            </div>
                            <div class="project-status"><span></span> Prototipe desain</div>
                        </div>
                    </article>

                    <article class="project-card reveal" data-category="web">
                        <div class="project-visual project-campus">
                            <div class="project-visual-top">
                                <span>PROJECT_003</span>
                                <span>ARTIFICIAL INTELLIGENCE</span>
                            </div>
                            <div class="campus-window">
                                <div class="campus-sidebar">
                                    <span>✳</span>
                                    <i></i><i></i><i></i><i></i>
                                </div>
                                <div class="campus-main">
                                    <small>CAMPUS AI ASSISTANT</small>
                                    <strong>Halo! Ada yang bisa<br>saya bantu?</strong>
                                    <div class="chat-bubble">Kapan jadwal kuliah AI?</div>
                                    <div class="chat-answer">Jadwal Kecerdasan Buatan dapat kamu lihat pada hari Kamis.</div>
                                    <div class="chat-input">Tulis pertanyaanmu... <span>↑</span></div>
                                </div>
                            </div>
                            <div class="project-visual-bottom">SMART CAMPUS ASSISTANT <span>↗</span></div>
                        </div>

                        <div class="project-info">
                            <div class="project-meta">
                                <span>AI APPLICATION</span>
                                <span>03 / 03</span>
                            </div>
                            <h3>Campus AI Assistant</h3>
                            <p>
                                Konsep chatbot untuk membantu mahasiswa memperoleh
                                informasi kampus seperti jadwal kuliah, data dosen,
                                tugas, dan informasi mata kuliah.
                            </p>
                            <div class="project-tech">
                                <span>Python</span><span>Machine Learning</span><span>Chatbot</span>
                            </div>
                            <div class="project-status"><span></span> Proyek pembelajaran</div>
                        </div>
                    </article>

                </div>
            </div>
        </section>

        <!-- WORK PRINCIPLE -->
        <section class="section mindset-section">
            <div class="container mindset-content reveal">
                <span class="section-number">04 — MY MINDSET</span>
                <p class="mindset-label">A PRINCIPLE I BELIEVE IN</p>
                <h2>
                    Don't just learn technology.
                    <br>
                    <span>Build something with it.</span>
                </h2>
                <p class="mindset-description">
                    Terus bereksperimen, mengembangkan kemampuan, dan menciptakan
                    karya yang memiliki manfaat.
                </p>
                <a href="#contact" class="text-link">Mari terhubung <span>↗</span></a>
            </div>
        </section>

        <!-- CONTACT -->
        <section class="section contact-section" id="contact">
            <div class="container">
                <div class="contact-layout">
                    <div class="contact-copy reveal">
                        <span class="section-number">05 — GET IN TOUCH</span>
                        <h2>Mari buat sesuatu<br><span>yang bermakna.</span></h2>
                        <p>
                            Punya ide, proyek, atau ingin berdiskusi tentang teknologi?
                            Saya senang untuk terhubung dan bertukar pikiran.
                        </p>
                    </div>

                    <div class="contact-card reveal">
                        <span class="contact-card-label">CONTACT INFORMATION</span>

                        <div class="contact-item">
                            <span class="contact-icon">@</span>
                            <div>
                                <small>EMAIL</small>
                                <span>Belum tersedia</span>
                            </div>
                        </div>

                        <div class="contact-item">
                            <span class="contact-icon">◎</span>
                            <div>
                                <small>INSTAGRAM</small>
                                <span>Belum tersedia</span>
                            </div>
                        </div>

                        <div class="contact-item">
                            <span class="contact-icon">in</span>
                            <div>
                                <small>LINKEDIN</small>
                                <span>Belum tersedia</span>
                            </div>
                        </div>

                        <div class="contact-item">
                            <span class="contact-icon">⌘</span>
                            <div>
                                <small>GITHUB</small>
                                <span>Belum tersedia</span>
                            </div>
                        </div>

                        <div class="contact-note">
                            <span class="status-dot"></span>
                            Terbuka untuk belajar dan berkolaborasi
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- FOOTER -->
    <footer class="footer">
        <div class="container footer-main">
            <a href="#home" class="logo">
                <span class="logo-symbol">&lt;/&gt;</span>
                <span>PORTOFOLIO<span class="logo-blue">.DEV</span></span>
            </a>

            <p>Dirancang dengan rasa ingin tahu dan semangat belajar.</p>

            <a href="#home" class="back-top">Kembali ke atas ↑</a>
        </div>

        <div class="container footer-bottom">
            <span>© <span id="currentYear"></span> Pengembang. All rights reserved.</span>
            <span>DESIGNED & BUILT WITH CURIOSITY.</span>
        </div>
    </footer>

</body>
</html>