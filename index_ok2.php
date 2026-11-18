<!--   
    Logo ed-tech    Text ee22e7
    Testimony       background-color: #f9b0f7;   
    Footer          Text ffb9fd     

    To create a production-ready, modern SaaS landing page, we need to focus on conversion optimization, clean architecture, and minimal custom CSS.  
-->

 <?php    
   include("nav0.php");  
  // include("nav.php");   
?>


<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>IQSkool Ed-Tech | Empowering Young Minds</title>
  <meta name="description" content="Empower your child with cutting-edge skills in coding, academics, cognitive training & innovation competitions. Join 5,000+ happy students." />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet" />
  
  <style>
    :root {
      --logo: #ee22e7; --testimony: #f9b0f7; --footer-text: #ffb9fd;
      --primary: #0d6efd; --accent1: #9333ea; --accent2: #c74948; --accent3: #e779c1;
      --grad1: linear-gradient(135deg, var(--accent1), var(--accent2));
      --grad2: linear-gradient(135deg, #8a2be2, #ff69b4);
      --grad3: var(--grad1); /* Alias for inline styles */
      --sm: 0 2px 4px rgba(0,0,0,.1); --md: 0 10px 20px rgba(0,0,0,.05); --lg: 0 15px 30px rgba(0,0,0,.1);
      --r-sm: 4px; --r-md: 15px; --r-lg: 20px; --pill: 25px; --tr: all .3s ease;
      --dark: #1e293b;
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'Inter', system-ui, sans-serif; line-height: 1.6; color: #333; overflow-x: hidden; }
    a { text-decoration: none; color: inherit; transition: var(--tr); }
    img { max-width: 100%; height: auto; display: block; }
    h1, h2, h3, h4, h5, h6, .navbar-brand { font-family: 'Plus Jakarta Sans', sans-serif; }

    /* Navbar */
    .navbar { box-shadow: var(--sm); background: #fff; transition: var(--tr); backdrop-filter: blur(10px); }
    .nav-link { color: #333; padding: .5rem; font-weight: 500; }
    .nav-link:hover { color: var(--primary); }
    .nav-link b, .nav-link i { background: var(--grad3); -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent; filter: drop-shadow(0 2px 4px rgba(255,215,0,.5)); }
    .nav-link:hover b, .nav-link:hover i { filter: drop-shadow(0 4px 8px rgba(255,215,0,.8)) drop-shadow(0 0 12px rgba(255,215,0,.6)); transform: translateY(-2px); }
    .nav-link.active b, .nav-link.active i { filter: drop-shadow(0 4px 8px rgba(255,215,0,.9)) drop-shadow(0 0 15px rgba(255,215,0,.7)); }
    .nav-link.reverse b { background: linear-gradient(135deg, var(--accent2), var(--accent1)); -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent; }
    .dropdown-menu { border-radius: var(--r-sm); box-shadow: var(--sm); }

    /* Social Bar */
    .social-bar { position: fixed; left: 8px; top: 62%; transform: translateY(-50%); display: flex; flex-direction: column; gap: 15px; z-index: 1000; background: linear-gradient(135deg, var(--accent1), var(--accent3)); padding: 15px 10px; border-radius: 30px; box-shadow: var(--sm); }
    .social-bar a { color: #fff; font-size: 1.2rem; width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; border-radius: 50%; }
    .social-bar a:hover { color: var(--primary); transform: scale(1.1); background: rgba(255,255,255,.2); }
    .icon-circle.call { padding: 3px; margin-right: 5px; width: 35px; height: 35px; border-radius: 25px; border: 1px solid var(--primary); display: flex; align-items: center; justify-content: center; }
    .icon-circle.call:hover { background: var(--primary); color: #fff; transform: scale(1.1); }

    /* Hero */
    .hero { background: var(--grad2); color: #fff; min-height: 38vh; position: relative; z-index: 1; padding: 2.5% 8% 0; margin-top: 25px; overflow: hidden; }
    .animated-bg { position: absolute; top: 0; left: 0; width: 100%; height: 100%; overflow: hidden; z-index: -1; }
    .floating-shape { position: absolute; border-radius: 50%; opacity: .06; filter: blur(10px); animation: float 22s infinite linear; }
    .shape-1 { background: rgba(255,255,255,.3); width: 220px; height: 220px; top: -80px; left: 10%; }
    .shape-2 { background: rgba(255,255,255,.2); width: 150px; height: 150px; bottom: 10%; right: 10%; animation-delay: -5s; }
    .shape-3 { display:none; }
    .code-particles { display: none; }
    .text-gradient { background: linear-gradient(to right, #fff, #f0c4ff); -webkit-background-clip: text; background-clip: text; color: transparent; }
    .text-typing::after { content: '|'; animation: blink 1s infinite; }
    .text-reveal .highlight { position: relative; color: #ffcc00; font-weight: 600; }
    .pulse-btn { position: relative; overflow: hidden; box-shadow: 0 0 20px rgba(255,255,255,.3); }
    .pulse-btn:hover { transform: translateY(-3px); box-shadow: 0 7px 25px rgba(255,255,255,.5); }
    .pulse-btn::after { content: ''; position: absolute; top: 50%; left: 50%; width: 150%; height: 150%; background: rgba(255,255,255,.2); border-radius: 50%; transform: translate(-50%,-50%) scale(0); animation: pulse 2s infinite; }
    .glow-btn { position: relative; overflow: hidden; border: 2px solid rgba(255,255,255,.6); }
    .glow-btn:hover { border-color: #fff; box-shadow: 0 0 15px rgba(255,255,255,.5); }
    .interactive-illustration { position: relative; height: 340px; }
    .interactive-illustration .data-chart, .interactive-illustration .mobile-app { display: none; }
    .illustration-background { position: absolute; top: 50%; left: 50%; transform: translate(-50%,-50%); width: 95%; z-index: 1; border-radius: 20px; overflow: hidden; box-shadow: 0 20px 60px rgba(0,0,0,.3); }
    .illustration-background img { width: 100%; object-fit: cover; object-position: center; transition: transform .5s ease; }
    .interactive-illustration:hover .illustration-background img { transform: scale(1.05); }
    .floating-elements { position: absolute; width: 100%; height: 100%; z-index: 2; }
    .element { position: absolute; background: rgba(255,255,255,.15); backdrop-filter: blur(5px); border-radius: 12px; padding: 12px 15px; box-shadow: 0 5px 15px rgba(0,0,0,.2); cursor: pointer; z-index: 3; font-size: .85rem; font-weight: 500; border: 1px solid rgba(255,255,255,.2); }
    .element:hover { transform: scale(1.1); background: rgba(255,255,255,.25); box-shadow: 0 8px 25px rgba(0,0,0,.3); }
    .element::after { content: attr(data-hover); position: absolute; bottom: -25px; left: 50%; transform: translateX(-50%); background: rgba(0,0,0,.8); color: #fff; padding: 5px 10px; border-radius: 6px; font-size: 11px; opacity: 0; transition: opacity .3s; pointer-events: none; white-space: nowrap; z-index: 4; }
    .element:hover::after { opacity: 1; }
    .code-block { top: 5%; left: 5%; transform: rotate(-5deg); }
    .robot { top: 15%; right: 10%; transform: rotate(5deg); }
    .game-controller { bottom: 45%; right: -5%; transform: rotate(-10deg); }
    .data-chart { bottom: 10%; right: 5%; transform: rotate(7deg); }
    .mobile-app { top: 65%; left: 20%; transform: rotate(-3deg); }
    /* Buttons & Features */
    .btn-accent { background: var(--grad1); color: #fff; border: none; padding: 12px 30px; border-radius: var(--pill); font-weight: 600; }
    .btn-accent:hover { opacity: .9; transform: translateY(-2px); box-shadow: var(--md); color: #fff; }
    .feature-box { background: #fff; border-radius: 15px; padding: 20px; box-shadow: var(--sm); }
    .feature-box:hover { transform: translateY(-5px); box-shadow: var(--md); }
    .feature-icon { width: 50px; height: 50px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.3rem; }

    /* Sections */
    #mindgames { padding: 3.5rem 0; background: #f8f9fa; }
    .course-grid { position: relative; padding: 3.5rem 0; background: linear-gradient(135deg,#f8f9fa,#e9ecef); }
    .course-grid .container-fluid { background-color: rgb(231,125,227); }
    .course-filter { margin-bottom: 40px; display: flex; justify-content: center; gap: 15px; flex-wrap: wrap; }
    .filter-btn { padding: 10px 25px; border: none; border-radius: 25px; background: #fff; color: #2c3e50; font-weight: 600; box-shadow: var(--sm); cursor: pointer; }
    .filter-btn:hover, .filter-btn.active { background: linear-gradient(135deg,#E91E63,#2196F3); color: #fff; transform: translateY(-2px); box-shadow: var(--md); }
    .course-card { background: #fff; border-radius: var(--r-md); overflow: hidden; box-shadow: var(--md); position: relative; margin-bottom: 30px; height: 100%; transition: var(--tr); }
    .course-card:hover { transform: translateY(-10px); box-shadow: var(--lg); }
    .course-image { position: relative; overflow: hidden; height: 220px; }
    .course-image img { width: 100%; height: 100%; object-fit: cover; transition: transform .5s ease; }
    .course-card:hover .course-image img { transform: scale(1.1); }
    .course-badge { position: absolute; top: 15px; right: 15px; background: rgba(233,30,99,.95); color: #fff; padding: 6px 15px; border-radius: 20px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .5px; }
    .course-popularity { position: absolute; top: 15px; left: 15px; background: rgba(33,150,243,.95); color: #fff; padding: 5px 12px; border-radius: 15px; font-size: 12px; display: flex; align-items: center; gap: 5px; font-weight: 600; }
    .course-popularity i { color: #FFD700; }
    .course-content { background: #fff; padding: 25px; }
    .course-title { font-size: 1.25rem; font-weight: 700; margin-bottom: 12px; color: #2c3e50; }
    .course-description { color: #6c757d; font-size: .95rem; margin-bottom: 20px; line-height: 1.6; }
    .course-meta { display: flex; justify-content: space-between; align-items: center; padding-top: 15px; border-top: 1px solid rgba(0,0,0,.1); }
    .meta-item { display: flex; align-items: center; color: #6c757d; font-size: .85rem; font-weight: 500; }
    .meta-item i { margin-right: 6px; color: #E91E63; }
    .course-tags { display: flex; gap: 8px; margin-bottom: 15px; flex-wrap: wrap; }
    .course-tag { background: linear-gradient(45deg,#4c649b,#cf4c90); color: #fff; padding: 6px 14px; border-radius: 20px; font-weight: 600; font-size: .8rem; box-shadow: var(--sm); }
    .course-tag:hover { transform: translateY(-2px); box-shadow: var(--md); }

    /* Labs */
    .labs-section { background: linear-gradient(to right bottom,#1a1a2e,#16213e); padding: 3.5rem 0; color: #fff; position: relative; overflow: hidden; }
    .labs-section::before { content: ''; position: absolute; width: 100%; height: 100%; top: 0; left: 0; background: repeating-linear-gradient(45deg,rgba(255,255,255,.05) 0,rgba(255,255,255,.05) 2px,transparent 2px,transparent 8px); }
    .lab-card { background: rgba(255,255,255,.1); backdrop-filter: blur(10px); border-radius: var(--r-lg); border: 1px solid rgba(255,255,255,.1); overflow: hidden; position: relative; height: 100%; transition: var(--tr); }
    .tech-lab { background: linear-gradient(135deg,rgba(0,97,255,.2),rgba(96,239,255,.2)); }
    .exam-lab { background: linear-gradient(135deg,rgba(255,214,0,.2),rgba(255,200,96,.2)); }
    .tutor-lab { background: linear-gradient(135deg,rgba(79,172,254,.2),rgba(0,242,254,.2)); }
    .lab-card:hover { transform: translateY(-10px); box-shadow: 0 15px 30px rgba(0,0,0,.3); border-color: rgba(255,255,255,.3); }
    .lab-icon { width: 90px; height: 90px; margin: 0 auto 1.5rem; display: flex; align-items: center; justify-content: center; border-radius: 50%; background: rgba(255,255,255,.15); border: 2px solid rgba(255,255,255,.3); font-size: 2.5rem; transition: var(--tr); }
    .lab-card:hover .lab-icon { transform: scale(1.1) rotate(5deg); border-color: rgba(255,255,255,.5); }
    .card-title { font-weight: 700; margin-bottom: 1rem; font-size: 1.5rem; }
    .progress-tracker { background: rgba(255,255,255,.2); height: 6px; border-radius: 3px; overflow: hidden; margin-top: 1.5rem; }
    .progress-bar { background: linear-gradient(90deg,#4facfe,#00f2fe); height: 100%; border-radius: 3px; transition: width 1.5s ease-in-out; }
    .card-text { color: rgba(255,255,255,.85); line-height: 1.7; margin-bottom: 1rem; font-size: .95rem; }

    /* Footer */
    footer { background: linear-gradient(135deg,#0f172a,#1e293b); color: var(--footer-text); padding: 45px 0 22px; }
    footer h3, footer h5 { color: #fff; margin-bottom: 20px; font-weight: 700; }
    footer a { color: var(--footer-text); }
    footer a:hover { color: #fff; padding-left: 5px; }
    footer .list-unstyled li { margin-bottom: 12px; }
    footer .form-control { background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.2); color: #fff; border-radius: 8px; padding: 12px; }
    footer .form-control::placeholder { color: rgba(255,255,255,.6); }
    footer .btn-chess { background: var(--grad1); border: none; color: #fff; padding: 12px 25px; border-radius: 8px; font-weight: 600; }
    footer .btn-chess:hover { opacity: .9; transform: translateY(-2px); }
    footer hr { border-color: rgba(255,255,255,.1); }

    /* About */
    #about { padding: 3.5rem 0; background: #fff; }
    .about-grid { display: grid; grid-template-columns: 1.1fr 1fr; gap: 60px; align-items: center; }
    .about-content h2 { font-size: 2.3rem; margin-bottom: 20px; color: var(--dark); }
    .about-content p { color: #64748b; margin-bottom: 28px; font-size: 1.1rem; }
    .about-highlights { display: flex; flex-direction: column; gap: 18px; margin-bottom: 32px; }
    .about-highlight { display: flex; gap: 16px; padding: 18px; background: #f8fafc; border-radius: 14px; border-left: 4px solid var(--logo); box-shadow: var(--sm); }
    .about-highlight i { color: var(--logo); font-size: 1.3rem; margin-top: 4px; }
    .about-highlight h5 { font-size: 1.05rem; margin-bottom: 6px; }
    .about-highlight p { font-size: .9rem; color: #64748b; margin: 0; }
    .about-visual { background: linear-gradient(135deg,#f0f9ff,#fce7f3); border-radius: 24px; height: 300px; display: flex; flex-direction: column; align-items: center; justify-content: center; position: relative; overflow: hidden; }
    .about-visual::before { content: ''; position: absolute; width: 300px; height: 300px; background: radial-gradient(circle,rgba(238,34,231,.1),transparent 70%); border-radius: 50%; top: -100px; right: -100px; }
    .about-visual i { font-size: 5rem; color: var(--logo); opacity: .2; }
    .about-badge { margin-top: 14px; background: #fff; padding: 10px 20px; border-radius: 50px; font-size: .9rem; font-weight: 600; display: flex; align-items: center; gap: 8px; box-shadow: var(--sm); position: relative; z-index: 2; }
    .about-badge i { color: #10b981; }

    /* Products */
    .section-title { font-size: 2.1rem; font-weight: 700; color: var(--dark); margin-bottom: .75rem; }
    .section-subtitle { color: #64748b; font-size: 1.05rem; max-width: 640px; margin: 0 auto; }
    .product-card { border: none; border-radius: 20px; box-shadow: var(--md); height: 100%; background: #fff; overflow: hidden; transition: var(--tr); }
    .product-card:hover { transform: translateY(-8px); box-shadow: var(--lg); }
    .product-card .card-icon { width: 80px; height: 80px; border-radius: 20px; display: flex; align-items: center; justify-content: center; color: #fff; font-size: 2rem; margin-bottom: 1.5rem; box-shadow: 0 8px 20px rgba(0,0,0,.15); }
    .techkids .card-icon { background: linear-gradient(135deg,#2563eb,#06b6d4); }
    .studylab .card-icon { background: linear-gradient(135deg,#0d9488,#06b6d4); }
    .iqbooster .card-icon { background: linear-gradient(135deg,#7c3aed,#ec4899); }
    .ednet .card-icon { background: linear-gradient(135deg,#0891b2,#0d9488); }
    .ebooks .card-icon { background: linear-gradient(135deg,#d97706,#f59e0b); }
    .olympiad .card-icon { background: linear-gradient(135deg,#dc2626,#7c3aed); }
    .feature-list li { margin-bottom: .75rem; display: flex; align-items: center; gap: .75rem; font-size: .95rem; }
    .feature-list i { color: #10b981; font-size: 1.1rem; }

    /* Integration Banner */
    .integration-banner { background: var(--grad2); padding: 3rem 0 1rem; text-align: center; color: #fff; margin: 3rem 0 0; border-radius: var(--r-lg); position: relative; overflow: hidden; }
    .integration-banner::before { content: ''; position: absolute; top: -50%; left: -50%; width: 200%; height: 200%; background: repeating-linear-gradient(45deg,transparent,transparent 10px,rgba(255,255,255,.05) 10px,rgba(255,255,255,.05) 20px); animation: pattern-move 20s linear infinite; }
    .integration-content { position: relative; z-index: 2; max-width: 800px; margin: 0 auto; }
    .integration-title { font-size: 1.75rem; font-weight: 700; margin-bottom: 1rem; }
    .integration-desc { font-size: 1.1rem; opacity: .95; margin-bottom: 1.5rem; }
    .integration-links { display: flex; justify-content: center; gap: 1rem; flex-wrap: wrap; }
    .integration-link { padding: .75rem 1.5rem; background: rgba(255,255,255,.2); border-radius: var(--pill); font-weight: 600; border: 1px solid rgba(255,255,255,.3); transition: var(--tr); }
    .integration-link:hover { background: #fff; color: var(--accent1); transform: translateY(-2px); }

    /* Trust Bar */
    .trust-bar { padding: 2rem 0; background: #fff; border-bottom: 1px solid #eee; }
    .trust-label { font-size: .78rem; text-transform: uppercase; letter-spacing: .1em; color: #94a3b8; font-weight: 700; text-align: center; margin-bottom: 1.2rem; }
    .trust-logos { display: flex; justify-content: center; align-items: center; gap: 2.5rem; flex-wrap: wrap; opacity: .65; }
    .trust-logos span { font-size: 1.05rem; font-weight: 700; color: #475569; display: flex; align-items: center; gap: .5rem; }

    /* Stats / Metrics */
    .stats-section { background: var(--dark); padding: 2.25rem 0; }
    .stats-card { text-align: center; color: #fff; }
    .stats-card .ic { width: 60px; height: 60px; border-radius: 50%; background: rgba(255,255,255,.1); display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem; font-size: 1.4rem; }
    .stats-card h3 { font-size: 2.3rem; font-weight: 800; font-family: 'Plus Jakarta Sans', sans-serif; margin-bottom: .25rem; }
    .stats-card p { color: rgba(255,255,255,.7); font-size: .88rem; font-weight: 500; margin: 0; }

    /* Olympiad Spotlight */
    .olympiad-section { padding: 3.5rem 0; background: linear-gradient(135deg,#1a1a2e,#2d1b4e); color: #fff; position: relative; overflow: hidden; }
    .olympiad-section::before { content: ''; position: absolute; top: -30%; right: -10%; width: 500px; height: 500px; background: radial-gradient(circle,rgba(255,215,0,.08),transparent 70%); }
    .olympiad-region-badge { display: inline-flex; align-items: center; gap: .5rem; background: rgba(255,215,0,.12); border: 1px solid rgba(255,215,0,.3); color: #ffd700; padding: .5rem 1.2rem; border-radius: 30px; font-weight: 600; font-size: .85rem; margin-bottom: 1.5rem; }
    .cadence-card { background: rgba(255,255,255,.06); border: 1px solid rgba(255,255,255,.1); border-radius: var(--r-lg); padding: 1.75rem; height: 100%; backdrop-filter: blur(10px); transition: var(--tr); position: relative; z-index: 2; }
    .cadence-card:hover { transform: translateY(-6px); border-color: rgba(255,215,0,.4); }
    .badge-cad { display: inline-block; padding: .3rem .8rem; border-radius: 20px; font-size: .68rem; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; margin-bottom: 1rem; }
    .cadence-card.daily .badge-cad { background: rgba(59,130,246,.2); color: #93c5fd; }
    .cadence-card.weekly .badge-cad { background: rgba(249,115,22,.2); color: #fdba74; }
    .cadence-card.monthly .badge-cad { background: rgba(139,92,246,.2); color: #c4b5fd; }

    /* EdNet / Mentor */
    .ednet-section { padding: 3.5rem 0; background: #fff; }
    .mentor-card { background: #f8fafc; border-radius: var(--r-lg); padding: 2rem; text-align: center; height: 100%; transition: var(--tr); border: 1px solid #eef0f3; }
    .mentor-card:hover { transform: translateY(-8px); box-shadow: var(--lg); border-color: transparent; }
    .mentor-card .m-ic { width: 66px; height: 66px; border-radius: 50%; margin: 0 auto 1.25rem; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; color: #fff; }

    /* Multi-Student / Families */
    .family-section { padding: 3.5rem 0; background: linear-gradient(135deg,#f0f9ff,#fce7f3); }
    .family-card { background: #fff; border-radius: var(--r-lg); padding: 1.5rem; box-shadow: var(--md); height: 100%; transition: var(--tr); }
    .family-card:hover { transform: translateY(-6px); box-shadow: var(--lg); }
    .family-card .f-ic { width: 52px; height: 52px; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 1.3rem; color: #fff; margin-bottom: 1rem; }

    /* Pricing */
    .pricing-section { padding: 3.5rem 0; background: #f8fafc; }
    .tenure-toggle-wrap { display: flex; justify-content: center; margin-bottom: 3rem; }
    .tenure-toggle { display: inline-flex; background: #fff; border-radius: 30px; padding: 5px; box-shadow: var(--sm); gap: 3px; }
    .tenure-toggle button { border: none; background: transparent; padding: .6rem 1.4rem; border-radius: 30px; font-weight: 700; font-size: .85rem; color: #64748b; cursor: pointer; position: relative; transition: var(--tr); }
    .tenure-toggle button.active { background: var(--grad1); color: #fff; }
    .tenure-toggle .save-badge { position: absolute; top: -10px; right: -6px; background: #10b981; color: #fff; font-size: .58rem; padding: 2px 6px; border-radius: 8px; font-weight: 700; }
    .price-card { background: #fff; border-radius: var(--r-lg); padding: 2rem; height: 100%; box-shadow: var(--sm); border: 2px solid transparent; transition: var(--tr); position: relative; }
    .price-card:hover { transform: translateY(-6px); box-shadow: var(--lg); }
    .price-card.popular { border-color: var(--accent1); box-shadow: var(--lg); }
    .price-card .pop-badge { position: absolute; top: -14px; left: 50%; transform: translateX(-50%); background: var(--grad1); color: #fff; padding: .35rem 1rem; border-radius: 20px; font-size: .68rem; font-weight: 700; text-transform: uppercase; white-space: nowrap; }
    .price-card.genius { background: linear-gradient(160deg,#1a1a2e,#2d1b4e); color: #fff; }
    .price-card .plan-name { font-size: 1.2rem; font-weight: 800; margin-bottom: .5rem; }
    .price-card .plan-price { font-size: 2.1rem; font-weight: 800; font-family: 'Plus Jakarta Sans', sans-serif; margin-bottom: .25rem; }
    .price-card .plan-price span { font-size: .85rem; font-weight: 500; color: #94a3b8; }
    .price-card .plan-feats { list-style: none; margin: 1.5rem 0; padding: 0; }
    .price-card .plan-feats li { padding: .5rem 0; font-size: .86rem; display: flex; gap: .6rem; align-items: flex-start; border-bottom: 1px dashed #eef0f3; }
    .price-card.genius .plan-feats li { border-color: rgba(255,255,255,.1); }
    .price-card .plan-feats i { color: #10b981; margin-top: 3px; }

    /* Testimonials */
    .testimonial-section { padding: 3.25rem 0; background: var(--testimony); }
    .testimonial-card { background: #fff; border-radius: var(--r-lg); padding: 2rem; height: 100%; box-shadow: var(--md); position: relative; }
    .testimonial-card .quote-ic { font-size: 2rem; color: var(--logo); opacity: .2; position: absolute; top: 1.2rem; right: 1.5rem; }
    .testimonial-stars { color: #FFD700; margin-bottom: 1rem; letter-spacing: 2px; }
    .testimonial-author { display: flex; align-items: center; gap: .8rem; margin-top: 1.5rem; }
    .testimonial-avatar { width: 46px; height: 46px; border-radius: 50%; background: var(--grad1); display: flex; align-items: center; justify-content: center; color: #fff; font-weight: 700; font-size: .85rem; flex-shrink: 0; }

    /* FAQ */
    .faq-section { padding: 3rem 0; background: #fff; }
    .faq-section .accordion-item { border: none !important; margin-bottom: 1rem; border-radius: var(--r-md) !important; overflow: hidden; box-shadow: var(--sm); }
    .faq-section .accordion-button { font-weight: 700; padding: 1.25rem 1.5rem; }
    .faq-section .accordion-button:not(.collapsed) { background: var(--grad1); color: #fff; box-shadow: none; }
    .faq-section .accordion-button:focus { box-shadow: none; }
    .faq-section .accordion-button:not(.collapsed)::after { filter: brightness(0) invert(1); }
    .faq-section .accordion-body { padding: 1.25rem 1.5rem; color: #64748b; }

    /* Final CTA */
    .final-cta { background: var(--grad2); padding: 2.75rem 0; text-align: center; color: #fff; position: relative; overflow: hidden; }
    .final-cta::before { content: ''; position: absolute; top: -50%; left: -50%; width: 200%; height: 200%; background: repeating-linear-gradient(45deg,transparent,transparent 10px,rgba(255,255,255,.05) 10px,rgba(255,255,255,.05) 20px); animation: pattern-move 20s linear infinite; }
    .final-cta .cta-inner { position: relative; z-index: 2; max-width: 700px; margin: 0 auto; }

    /* Primary Service Spotlights */
    .primary-badge { display: inline-flex; align-items: center; gap: .5rem; padding: .5rem 1.2rem; border-radius: 30px; font-weight: 700; font-size: .8rem; margin-bottom: 1.25rem; }
    .primary-badge.live-1 { background: rgba(147,51,234,.12); color: var(--accent1); border: 1px solid rgba(147,51,234,.3); }
    .primary-badge.live-2 { background: rgba(13,110,253,.12); color: var(--primary); border: 1px solid rgba(13,110,253,.3); }
    .primary-badge .dot { width: 7px; height: 7px; border-radius: 50%; background: #10b981; animation: pulse 1.5s infinite; }
    .audience-chip-row { display: flex; gap: 10px; flex-wrap: wrap; margin: 1.25rem 0 1.5rem; }
    .audience-chip { display: flex; align-items: center; gap: 8px; background: #fff; border: 1px solid #e2e8f0; border-radius: 30px; padding: 8px 16px; font-size: .8rem; font-weight: 600; box-shadow: var(--sm); }
    .audience-chip i { color: var(--accent1); }

    /* Addons / Coming Soon */
    .addons-section { padding: 3.25rem 0; background: linear-gradient(135deg,#f8fafc,#eef2f7); }
    .addon-card { background: #fff; border-radius: var(--r-lg); padding: 1.75rem; height: 100%; position: relative; overflow: hidden; border: 1px dashed #cbd5e1; transition: var(--tr); }
    .addon-card:hover { transform: translateY(-4px); box-shadow: var(--md); border-style: solid; border-color: #dbe2ea; }
    .addon-ribbon { position: absolute; top: 14px; right: -32px; transform: rotate(45deg); background: var(--grad1); color: #fff; font-size: .62rem; font-weight: 800; text-transform: uppercase; letter-spacing: .05em; padding: 4px 40px; box-shadow: 0 2px 6px rgba(0,0,0,.15); }
    .addon-card .a-ic { width: 52px; height: 52px; border-radius: 14px; background: #f1f5f9; color: #64748b; display: flex; align-items: center; justify-content: center; font-size: 1.3rem; margin-bottom: 1rem; }
    .addon-card h5 { font-weight: 700; margin-bottom: .5rem; }
    .addon-card p { font-size: .85rem; color: #64748b; margin-bottom: 0; }

    /* ===== PARENTS & EDUCATORS ===== */
    .audience-section { padding: 3rem 0; background: #fff; }
    .audience-card { border-radius: var(--r-lg); padding: 2.2rem; height: 100%; border: 1px solid #eef0f3; transition: var(--tr); }
    .audience-card:hover { box-shadow: var(--lg); transform: translateY(-5px); }
    .audience-ic { width: 58px; height: 58px; border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; color: #fff; margin-bottom: 1.3rem; }

    /* Animations */
    @keyframes float { 0% { transform: translate(0,0) rotate(0); } 33% { transform: translate(30px,-30px) rotate(120deg); } 66% { transform: translate(-30px,30px) rotate(240deg); } 100% { transform: translate(0,0) rotate(360deg); } }
    @keyframes blink { 0%, 100% { opacity: 1; } 50% { opacity: 0; } }
    @keyframes pulse { 0% { transform: translate(-50%,-50%) scale(0); opacity: 1; } 100% { transform: translate(-50%,-50%) scale(1); opacity: 0; } }
    @keyframes pattern-move { 0% { transform: translate(0,0); } 100% { transform: translate(50%,50%); } }

    /* Media Queries */
    @media(max-width:1024px) {
      .about-grid { grid-template-columns: 1fr; text-align: center; }
      .about-content p { margin: 0 auto 28px; }
    }
    @media(max-width:992px) {
      .hero { padding: 6% 4%; min-height: auto; }
      .interactive-illustration { height: 350px; margin-top: 30px; }
      .floating-shape { display: none; }
    }
    @media(max-width:768px) {
      .social-bar { display: none; }
      .hero { padding: 4rem 1rem; }
      .course-grid { padding: 40px 0; }
      .labs-section { padding: 4rem 0; }
      .course-tag { padding: 6px 12px; font-size: .75rem; }
      .element { font-size: .75rem; padding: 8px 10px; }
    }
    @media(max-width:576px) {
      .hero h1 { font-size: 2rem !important; }
      .course-card { margin-bottom: 20px; }
    }

    /* ===== Subscribe Now widget (single-row age / class / mode / course) ===== */
    .subscribe-now { background: #fff; border-radius: var(--r-lg); box-shadow: var(--lg); padding: 1.75rem 2rem; margin-bottom: 2.75rem; border: 1px solid #eef0f3; }
    .subscribe-now-head { text-align: center; margin-bottom: 1.25rem; }
    .subscribe-now-head h3 { font-size: 1.25rem; font-weight: 800; color: var(--dark); margin-bottom: .25rem; }
    .subscribe-now-head h3 i { color: var(--accent1); }
    .subscribe-now-head span { color: #64748b; font-size: .88rem; }
    .subscribe-now-row { display: flex; align-items: end; gap: 1rem; flex-wrap: wrap; }
    .sn-field { flex: 1 1 170px; min-width: 150px; }
    .sn-field-course { flex: 1.4 1 220px; }
    .sn-field-btn { flex: 0 0 auto; }
    .sn-field label { display: block; font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: #64748b; margin-bottom: .35rem; }
    .finder-select { border-radius: 10px; border: 1px solid #e2e8f0; padding: .6rem .8rem; font-size: .88rem; font-weight: 500; color: var(--dark); width: 100%; }
    .finder-select:focus { border-color: var(--accent1); box-shadow: 0 0 0 .2rem rgba(147,51,234,.15); }
    .sn-field-btn .btn { white-space: nowrap; padding: .6rem 1.4rem; }
    @media(max-width:768px) { .subscribe-now-row { flex-direction: column; align-items: stretch; } .sn-field, .sn-field-course, .sn-field-btn { flex: 1 1 auto; } }

    /* ===== Course List Modal ===== */
    #courseListModal .modal-content { border: none; border-radius: var(--r-lg); overflow: hidden; }
    #courseListModal .modal-header { background: var(--grad1); color: #fff; border: none; }
    #courseListModal .btn-close { filter: brightness(0) invert(1); }
    #modalTierTabs .nav-link { border-radius: 30px; font-weight: 700; font-size: .85rem; color: #64748b; background: #f1f5f9; margin: 0 .25rem; padding: .5rem 1.2rem; }
    #modalTierTabs .nav-link.active { background: var(--grad1); color: #fff; }
    .catalog-list { display: grid; grid-template-columns: repeat(2,1fr); gap: .5rem; }
    @media(max-width:576px) { .catalog-list { grid-template-columns: 1fr; } }
    .catalog-row { display: flex; align-items: center; justify-content: space-between; gap: .6rem; background: #f8fafc; border: 1px solid #eef0f3; border-radius: 10px; padding: .6rem .85rem; font-size: .85rem; }
    .catalog-row .cname { font-weight: 600; color: var(--dark); }
    .catalog-row .cprice { font-family: 'Plus Jakarta Sans', sans-serif; font-weight: 800; color: var(--accent1); }

    /* ===== Space & color optimization pass ===== */
    .section-title, .display-5, .display-6 { letter-spacing: -.01em; }
    #about, #studymate, #techkids, .course-grid, .addons-section, .pricing-section, .audience-section { padding: 3rem 0; }
    .feature-box { border: 1px solid #f1f5f9; }
    .primary-badge, .audience-chip, .about-badge { line-height: 1.2; }
  </style>
</head>
<body>
  <!-- Social Bar -->
  <div class="social-bar">
    <a href="https://facebook.com" target="_blank" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
    <a href="https://twitter.com" target="_blank" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
    <a href="https://linkedin.com" target="_blank" aria-label="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
    <a href="https://instagram.com" target="_blank" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
    <a href="https://tiktok.com" target="_blank" aria-label="TikTok"><i class="fab fa-tiktok"></i></a>
  </div>

  <!-- Hero Section -->
  <section class="hero position-relative">
    <div class="animated-bg">
      <div class="floating-shape shape-1"></div>
      <div class="floating-shape shape-2"></div>
      <div class="floating-shape shape-3"></div>
      <div class="code-particles"></div>
    </div>
    <div class="container position-relative">
      <div class="row align-items-center">
        <div class="col-lg-7 col-md-8">
          <div class="mb-3">
            <span class="badge bg-white text-primary px-3 py-2 rounded-pill fw-bold shadow-sm">
              <i class="fas fa-star me-2"></i>Two Flagship Platforms, One Mission
            </span>
          </div>
          <h1 class="display-4 fw-bold mb-3 text-gradient lh-sm">
            <span class="text-typing" data-words="Great Thinkers,Confident Coders,Future Innovators,Problem Solvers,Exam Champions"></span>
          </h1>
          <p class="lead mb-4 text-reveal fs-5">Build real academic mastery with <a href="#studymate" class="text-warning text-decoration-none fw-bold"><span class="highlight">StudyMate</span></a> and real technical skill with <a href="#techkids" class="text-warning text-decoration-none fw-bold"><span class="highlight">TechKids</span></a> — the two core platforms every ambitious student, parent, and educator starts with.</p>
          <div class="d-flex gap-3 flex-wrap">
            <a href="user_reg.php" class="btn btn-outline-light btn-lg rounded-pill px-5 py-3 glow-btn fw-bold">
              <span>Start Free Today</span><i class="fas fa-play ms-2"></i>
            </a>
            <a href="#addons" class="btn btn-primary btn-lg rounded-pill px-5 py-3 pulse-btn fw-bold">
              <span>See What's Next</span><i class="fas fa-arrow-right ms-2"></i>
            </a>
          </div>
        </div>
        <div class="col-lg-5 col-md-4">
          <div class="interactive-illustration">
            <div class="illustration-background" style="padding:2.5%">
              <img src="img/web/pix1.png" alt="Child learning to code" class="img-fluid rounded-4 shadow-lg" style="width:100%;height:75%;transition:transform .5s ease;max-width:100%">
            </div>
            <div class="floating-elements">
              <div class="element code-block" data-hover="TechKids"><i class="fab fa-python me-1"></i>Python</div>
              <div class="element robot" data-hover="StudyMate"><i class="fas fa-book me-1"></i>StudyMate</div>
              <div class="element game-controller" data-hover="TechKids"><i class="fas fa-laptop-code me-1"></i>TechKids</div>
              <div class="element data-chart" data-hover="StudyMate"><i class="fas fa-chart-line me-1"></i>Growth</div>
              <div class="element mobile-app" data-hover="TechKids"><i class="fas fa-mobile-alt me-1"></i>Apps</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Partner With Us -->
  <div class="container text-center my-4">
    <div style="margin: 5px 15px;">
      To get Special offer for 
      <span style="font-size: 16px;"><i><b>Schools | Clubs | Parents | Smart Kids</b></i></span>
      <a href="#contact" class="btn btn-accent"><i class="fas fa-handshake ms-2"></i>Partner With Us</a> 
    </div>
  </div>

  <!-- Stats / Metrics -->
  <section class="stats-section">
    <div class="container">
      <div class="row g-4">
        <div class="col-6 col-md-3">
          <div class="stats-card"><div class="ic"><i class="fas fa-user-graduate"></i></div><h3 class="counter" data-target="5000">0</h3><p>Active Students</p></div>
        </div>
        <div class="col-6 col-md-3">
          <div class="stats-card"><div class="ic"><i class="fas fa-globe-africa"></i></div><h3 class="counter" data-target="12">0</h3><p>Countries Reached</p></div>
        </div>
        <div class="col-6 col-md-3">
          <div class="stats-card"><div class="ic"><i class="fas fa-chalkboard-teacher"></i></div><h3 class="counter" data-target="300">0</h3><p>Verified Tutors &amp; Mentors</p></div>
        </div>
        <div class="col-6 col-md-3">
          <div class="stats-card"><div class="ic"><i class="fas fa-award"></i></div><h3 class="counter" data-target="97">0%</h3><p>Success Rate</p></div>
        </div>
      </div>
    </div>
  </section>

  <!-- Trust Bar -->
  <section class="trust-bar">
    <div class="container">
      <p class="trust-label">Trusted by families, tutors & schools across</p>
      <div class="trust-logos">
        <span><i class="fas fa-map-marker-alt"></i> Nigeria</span>
        <span><i class="fas fa-map-marker-alt"></i> Ghana</span>
        <span><i class="fas fa-map-marker-alt"></i> Kenya</span>
        <span><i class="fas fa-map-marker-alt"></i> UK Diaspora</span>
        <span><i class="fas fa-map-marker-alt"></i> USA Diaspora</span>
      </div>
    </div>
  </section>

  <!-- About Us Section -->
  <section id="about">
    <div class="container">
      <div class="about-grid">
        <div class="about-content" data-aos="fade-right">
          <span class="badge bg-primary mb-3 px-3 py-2"><i class="fas fa-heart me-1"></i> About IQSkool</span>
          <h2>Two Platforms, Perfected First — Then a Whole Universe</h2>
          <div class="about-highlights">
            <div class="about-highlight">
              <i class="fas fa-bullseye"></i>
              <div><h5>Our Focus Today</h5><p>We built StudyMate and TechKids first, on purpose — academic mastery and technical skill are the two pillars every ambitious student needs before anything else.</p></div>
            </div>
            <div class="about-highlight">
              <i class="fas fa-users"></i>
              <div><h5>Our Community</h5><p>5,000+ students, parents &amp; educators across Africa, Europe &amp; the Americas already building real, visible growth every day.</p></div>
            </div>
            <div class="about-highlight">
              <i class="fas fa-award"></i>
              <div><h5>Proven Impact</h5><p>97% success rate with measurable improvements in academic performance and technical confidence — before we add a single extra feature.</p></div>
            </div>
          </div>
        </div>
        <div class="about-visual" data-aos="fade-left">
          <i class="fas fa-seedling fa-5x"></i>
          <div class="about-badge"><i class="fas fa-check-circle"></i><span>Verified Educational Impact</span></div>
          <p class="px-4 pt-3 text-center small text-muted mb-0">Founded to bridge traditional learning and future-ready skills — genuinely excellent first, everything else builds on that foundation.</p>
        </div>
      </div>
    </div>
  </section>

  <!-- StudyMate Primary Spotlight -->
  <section id="studymate" class="py-4">
    <div class="container">
      <div class="row align-items-center">
        <div class="col-lg-6 mb-4 mb-lg-0">
          <span class="primary-badge live-1"><span class="dot"></span>Primary Service 01 · Live Now</span>
          <h2 class="fw-bold mb-4 display-6">StudyMate — Academic Mastery, Personalized</h2>
          <p class="mb-3 fs-5"> Learn on a fast track to top your class.</p>
          <div class="audience-chip-row">
            <span class="audience-chip"><i class="fas fa-user-graduate"></i> Students: a clear next step, always</span>
            <span class="audience-chip"><i class="fas fa-heart"></i> Parents: visible weekly progress</span>
            <span class="audience-chip"><i class="fas fa-chalkboard-teacher"></i> Educators: assign &amp; monitor</span>
          </div>
          <div class="row g-3 mb-4">
            <div class="col-6">
              <div class="feature-box d-flex align-items-center">
                <div class="feature-icon bg-danger text-white me-3"><i class="fas fa-route"></i></div>
                <div><h5 class="mb-0 fw-bold">Roadmap</h5><small class="text-muted">Personalized Roadmap</small></div>
              </div>
            </div>
            <div class="col-6">
              <div class="feature-box d-flex align-items-center">
                <div class="feature-icon bg-secondary text-white me-3"><i class="fas fa-layer-group"></i></div>
                <div><h5 class="mb-0 fw-bold">Labs</h5><small class="text-muted">Interactive Labs</small></div>
              </div>
            </div>
            <div class="col-6">
              <div class="feature-box d-flex align-items-center">
                <div class="feature-icon bg-primary text-white me-3"><i class="fas fa-clipboard-check"></i></div>
                <div><h5 class="mb-0 fw-bold">Exam Prep</h5><small class="text-muted">Timed, Exam Prep</small></div>
              </div>
            </div>
            <div class="col-6">
              <div class="feature-box d-flex align-items-center">
                <div class="feature-icon bg-success text-white me-3"><i class="fas fa-chart-line"></i></div>
                <div><h5 class="mb-0 fw-bold">Growth</h5><small class="text-muted">Growth Tracking</small></div>
              </div>
            </div>
          </div>
        </div>
        <div class="col-lg-6">
          <div class="position-relative">
            <img src="https://images.unsplash.com/photo-1546410531-bb4caa6b424d?w=900&h=650&fit=crop" alt="StudyMate learning" class="img-fluid rounded-4 shadow-lg">
            <div class="position-absolute bg-white shadow rounded-4 p-3" style="bottom:-20px;right:20px;width:200px">
              <div class="d-flex align-items-center">
                <div class="bg-warning rounded-circle p-2 me-2"><i class="fas fa-chart-line text-dark"></i></div>
                <div><p class="mb-0 small text-muted">This Week</p><h6 class="mb-0 fw-bold text-primary">Growth +9%!</h6></div>
              </div>
            </div>
          </div>
          <div class="d-flex gap-3 mt-4 pt-4 ms-4">
            <a href="user_reg.php" class="btn btn-accent btn-lg"><i class="fas fa-play me-2"></i>Start StudyMate Now</a>
            <a href="#" class="btn btn-outline-primary btn-lg"><i class="fas fa-info-circle me-2"></i>See Curriculum</a>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- TechKids Primary Spotlight -->
  <section id="techkids" class="py-4" style="background:#f8fafc;">
    <div class="container py-4">
      <div class="row align-items-center">
        <div class="col-lg-6 order-lg-2 mb-4 mb-lg-0">
          <span class="primary-badge live-2"><span class="dot"></span>Primary Service 02 · Live Now</span>
          <h2 class="fw-bold mb-4 display-6">TechKids — Real Technical Skill, Built By Doing</h2>
          <p class="mb-3 fs-5">Build tech skills for global visibility.</p>
          <div class="audience-chip-row">
            <span class="audience-chip"><i class="fas fa-user-graduate"></i> Students: build real projects</span>
            <span class="audience-chip"><i class="fas fa-heart"></i> Parents: see a portfolio grow</span>
            <span class="audience-chip"><i class="fas fa-chalkboard-teacher"></i> Educators: review &amp; certify</span>
          </div>
          <div class="row g-3 mb-4">
            <div class="col-6">
              <div class="feature-box d-flex align-items-center">
                <div class="feature-icon bg-danger text-white me-3"><i class="fas fa-laptop-code"></i></div>
                <div><h5 class="mb-0 fw-bold">eLabs</h5><small class="text-muted">Interactive eLabs</small></div>
              </div>
            </div>
            <div class="col-6">
              <div class="feature-box d-flex align-items-center">
                <div class="feature-icon bg-secondary text-white me-3"><i class="fas fa-tasks"></i></div>
                <div><h5 class="mb-0 fw-bold">Kanban</h5><small class="text-muted">Kanban-style projects</small></div>
              </div>
            </div>
            <div class="col-6">
              <div class="feature-box d-flex align-items-center">
                <div class="feature-icon bg-primary text-white me-3"><i class="fas fa-briefcase"></i></div>
                <div><h5 class="mb-0 fw-bold">Portfolio</h5><small class="text-muted">Portfolio Builder</small></div>
              </div>
            </div>
            <div class="col-6">
              <div class="feature-box d-flex align-items-center">
                <div class="feature-icon bg-success text-white me-3"><i class="fas fa-certificate"></i></div>
                <div><h5 class="mb-0 fw-bold">Cert Prep</h5><small class="text-muted">Cert Prep Toolkit</small></div>
              </div>
            </div>
          </div>
        </div>
        <div class="col-lg-6 order-lg-1">
          <div class="position-relative">
            <img src="https://plus.unsplash.com/premium_photo-1742995785414-3c2abb5054d2?q=80&w=870&auto=format&fit=crop&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D" alt="TechKids building projects" class="img-fluid rounded-4 shadow-lg">
            <div class="position-absolute bg-white shadow rounded-4 p-3" style="bottom:-20px;left:20px;width:200px">
              <div class="d-flex align-items-center">
                <div class="bg-primary rounded-circle p-2 me-2"><i class="fas fa-check text-white"></i></div>
                <div><p class="mb-0 small text-muted">Latest Build</p><h6 class="mb-0 fw-bold text-primary">Weather App ✓</h6></div>
              </div>
            </div>
          </div>
          <div class="d-flex gap-3 mt-5 pt-3">
            <a href="user_reg.php" class="btn btn-accent btn-lg"><i class="fas fa-play me-2"></i>Start TechKids Free</a>
            <a href="#" class="btn btn-outline-primary btn-lg"><i class="fas fa-info-circle me-2"></i>See Course Library</a>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Course Grid Section -->
  <section class="course-grid" id="courses">
    <div class="container">
      <div class="text-center mb-4">
        <h2 class="display-5 fw-bold mb-3">Inside the TechKids Course Library</h2>
        <p class="lead text-muted">A sample of the real, hands-on skill tracks live inside TechKids today.</p>
        <div class="course-filter mt-4">
          <button class="filter-btn active" data-filter="all">All Courses</button>
          <button class="filter-btn" data-filter="beginner">Beginner</button>
          <button class="filter-btn" data-filter="intermediate">Intermediate</button>
          <button class="filter-btn" data-filter="advanced">Advanced</button>
        </div>
      </div>

      <div class="text-center mb-4">
        <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#courseListModal">
          <i class="fas fa-list me-2"></i>View All Courses
        </button>
      </div>

      <div class="row g-4">
        <div class="col-lg-4 col-md-6" data-category="beginner">
          <div class="course-card">
            <div class="course-image">
              <img src="https://images.unsplash.com/photo-1603354350317-6f7aaa5911c5?w=600&h=400&fit=crop" alt="Scratch Programming">
              <span class="course-badge">Beginner Friendly</span>
              <span class="course-popularity"><i class="fas fa-star"></i> 4.8</span>
            </div>
            <div class="course-content">
              <div class="course-tags">
                <span class="course-tag">Coding</span>
                <span class="course-tag">Ages 8-12</span>
              </div>
              <h3 class="course-title">Scratch Programming</h3>
              <p class="course-description">Learn to code using fun and interactive Scratch programming! Create games, animations, and stories.</p>
              <div class="course-meta">
                <span class="meta-item"><i class="far fa-clock"></i> 8 Weeks</span>
                <span class="meta-item"><i class="fas fa-user-graduate"></i> 245 Students</span>
              </div>
            </div>
          </div>
        </div>
        <div class="col-lg-4 col-md-6" data-category="intermediate">
          <div class="course-card">
            <div class="course-image">
              <img src="https://images.unsplash.com/photo-1460925895917-afdab827c52f?w=600&h=400&fit=crop" alt="Digital Marketing">
              <span class="course-badge">Trending</span>
              <span class="course-popularity"><i class="fas fa-star"></i> 4.6</span>
            </div>
            <div class="course-content">
              <div class="course-tags">
                <span class="course-tag">Marketing</span>
                <span class="course-tag">Ages 16+</span>
              </div>
              <h3 class="course-title">Digital Marketing</h3>
              <p class="course-description">Discover the basics of digital marketing and how to grow brands online through social media and SEO.</p>
              <div class="course-meta">
                <span class="meta-item"><i class="far fa-clock"></i> 12 Weeks</span>
                <span class="meta-item"><i class="fas fa-user-graduate"></i> 189 Students</span>
              </div>
            </div>
          </div>
        </div>
        <div class="col-lg-4 col-md-6" data-category="beginner">
          <div class="course-card">
            <div class="course-image">
              <img src="https://images.unsplash.com/photo-1503676260728-1c00da094a0b?w=600&h=400&fit=crop" alt="Coding for Kids">
              <span class="course-badge">For Kids</span>
              <span class="course-popularity"><i class="fas fa-star"></i> 4.9</span>
            </div>
            <div class="course-content">
              <div class="course-tags">
                <span class="course-tag">Coding</span>
                <span class="course-tag">Ages 8-12</span>
              </div>
              <h3 class="course-title">Coding for Kids</h3>
              <p class="course-description">Start your coding journey with simple languages tailored for beginners. Fun and interactive!</p>
              <div class="course-meta">
                <span class="meta-item"><i class="far fa-clock"></i> 6 Weeks</span>
                <span class="meta-item"><i class="fas fa-user-graduate"></i> 203 Students</span>
              </div>
            </div>
          </div>
        </div>
        <div class="col-lg-4 col-md-6" data-category="beginner">
          <div class="course-card">
            <div class="course-image">
              <img src="https://images.unsplash.com/photo-1649433391420-542fcd3835ea?w=600&h=400&fit=crop" alt="Microsoft Office">
              <span class="course-badge">Essential Skills</span>
              <span class="course-popularity"><i class="fas fa-star"></i> 4.9</span>
            </div>
            <div class="course-content">
              <div class="course-tags">
                <span class="course-tag">Office</span>
                <span class="course-tag">Ages 14+</span>
              </div>
              <h3 class="course-title">Microsoft Office</h3>
              <p class="course-description">Microsoft Office Specialist and Expert easy-to-learn Course. Master Word, Excel, PowerPoint.</p>
              <div class="course-meta">
                <span class="meta-item"><i class="far fa-clock"></i> 10 Weeks</span>
                <span class="meta-item"><i class="fas fa-user-graduate"></i> 312 Students</span>
              </div>
            </div>
          </div>
        </div>
        <div class="col-lg-4 col-md-6" data-category="advanced">
          <div class="course-card">
            <div class="course-image">
              <img src="https://images.unsplash.com/photo-1512941937669-90a1b58e7e9c?w=600&h=400&fit=crop" alt="Mobile App Development">
              <span class="course-badge">High Demand</span>
              <span class="course-popularity"><i class="fas fa-star"></i> 4.7</span>
            </div>
            <div class="course-content">
              <div class="course-tags">
                <span class="course-tag">Mobile</span>
                <span class="course-tag">Ages 15+</span>
              </div>
              <h3 class="course-title">Mobile-App Development</h3>
              <p class="course-description">Learn to create your own mobile apps from scratch using modern frameworks and tools.</p>
              <div class="course-meta">
                <span class="meta-item"><i class="far fa-clock"></i> 16 Weeks</span>
                <span class="meta-item"><i class="fas fa-user-graduate"></i> 156 Students</span>
              </div>
            </div>
          </div>
        </div>
        <div class="col-lg-4 col-md-6" data-category="intermediate">
          <div class="course-card">
            <div class="course-image">
              <img src="https://plus.unsplash.com/premium_photo-1683141214515-ba5a2102728c?w=600&h=400&fit=crop&auto=format" alt="Game Development">
              <span class="course-badge">Popular</span>
              <span class="course-popularity"><i class="fas fa-star"></i> 4.8</span>
            </div>
            <div class="course-content">
              <div class="course-tags">
                <span class="course-tag">Gaming</span>
                <span class="course-tag">Ages 13-17</span>
              </div>
              <h3 class="course-title">Game Development</h3>
              <p class="course-description">Learn game design and development fundamentals. Create your own 2D and 3D games.</p>
              <div class="course-meta">
                <span class="meta-item"><i class="far fa-clock"></i> 14 Weeks</span>
                <span class="meta-item"><i class="fas fa-user-graduate"></i> 178 Students</span>
              </div>
            </div>
          </div>
        </div>
        <div class="col-lg-4 col-md-6" data-category="advanced">
          <div class="course-card">
            <div class="course-image">
              <img src="https://images.unsplash.com/photo-1547658719-da2b51169166?w=600&h=400&fit=crop" alt="Web Scripting">
              <span class="course-badge">Advanced</span>
              <span class="course-popularity"><i class="fas fa-star"></i> 4.6</span>
            </div>
            <div class="course-content">
              <div class="course-tags">
                <span class="course-tag">Web Dev</span>
                <span class="course-tag">Ages 15+</span>
              </div>
              <h3 class="course-title">Web Scripting</h3>
              <p class="course-description">Master web development through hands-on coding exercises. HTML, CSS, JavaScript & more.</p>
              <div class="course-meta">
                <span class="meta-item"><i class="far fa-clock"></i> 10 Weeks</span>
                <span class="meta-item"><i class="fas fa-user-graduate"></i> 167 Students</span>
              </div>
            </div>
          </div>
        </div>
        <div class="col-lg-4 col-md-6" data-category="intermediate">
          <div class="course-card">
            <div class="course-image">
              <img src="https://images.unsplash.com/photo-1485827404703-89b55fcc595e?w=600&h=400&fit=crop" alt="Robotics VR">
              <span class="course-badge">New</span>
              <span class="course-popularity"><i class="fas fa-star"></i> 4.7</span>
            </div>
            <div class="course-content">
              <div class="course-tags">
                <span class="course-tag">Robotics</span>
                <span class="course-tag">Ages 12+</span>
              </div>
              <h3 class="course-title">Robotics (VR)</h3>
              <p class="course-description">Discover how robots work and learn to build simple robots using virtual reality tools.</p>
              <div class="course-meta">
                <span class="meta-item"><i class="far fa-clock"></i> 12 Weeks</span>
                <span class="meta-item"><i class="fas fa-user-graduate"></i> 134 Students</span>
              </div>
            </div>
          </div>
        </div>
        <div class="col-lg-4 col-md-6" data-category="advanced">
          <div class="course-card">
            <div class="course-image">
              <img src="https://images.unsplash.com/photo-1551288049-bebda4e38f71?w=600&h=400&fit=crop" alt="Data Science">
              <span class="course-badge">In Demand</span>
              <span class="course-popularity"><i class="fas fa-star"></i> 4.8</span>
            </div>
            <div class="course-content">
              <div class="course-tags">
                <span class="course-tag">Data</span>
                <span class="course-tag">Ages 16+</span>
              </div>
              <h3 class="course-title">Data Science</h3>
              <p class="course-description">Learn data analysis and machine learning fundamentals. Python, Pandas, and visualization.</p>
              <div class="course-meta">
                <span class="meta-item"><i class="far fa-clock"></i> 16 Weeks</span>
                <span class="meta-item"><i class="fas fa-user-graduate"></i> 198 Students</span>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="text-center mt-4">
        <p class="text-muted"><i class="fas fa-info-circle me-2"></i><b>Also Available:</b> Graphics Design, Media Production, Creative Web3 (NFT | VR | GenAI | Metaverse)</p>
        <a href="#" class="btn btn-primary btn-lg rounded-pill px-5 mt-3"><i class="fas fa-graduation-cap me-2"></i>View All Courses</a>
      </div>
    </div>
  </section>

  <!-- Course List Modal -->
  <div class="modal fade" id="courseListModal" tabindex="-1" aria-labelledby="courseListModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="courseListModalLabel"><i class="fas fa-graduation-cap me-2"></i>Full TechKids Course Library</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <ul class="nav nav-pills mb-3 justify-content-center" id="modalTierTabs">
            <li class="nav-item"><button class="nav-link" data-tier="free">Free</button></li>
            <li class="nav-item"><button class="nav-link active" data-tier="pro">Pro</button></li>
            <li class="nav-item"><button class="nav-link" data-tier="elite">Elite</button></li>
            <li class="nav-item"><button class="nav-link" data-tier="genius">Genius</button></li>
          </ul>
          <div id="modalCourseList" class="catalog-list"></div>
        </div>
        <div class="modal-footer">
          <a href="#pricing" class="btn btn-accent" data-bs-dismiss="modal"><i class="fas fa-tags me-2"></i>See Pricing</a>
        </div>
      </div>
    </div>
  </div>

  <!-- Coming Soon / Addons -->
  <section class="addons-section" id="addons">
    <div class="container">
      <div class="text-center mb-4">
        <span class="badge bg-secondary mb-3 px-3 py-2"><i class="fas fa-road me-1"></i> Platform Roadmap</span>
        <h2 class="section-title">More Is Coming — Built On the Same Foundation</h2>
        <p class="section-subtitle">StudyMate and TechKids come first because they matter most. These are already designed and on the way.</p>
      </div>
      <div class="row g-4">
        <div class="col-md-6 col-lg-4">
          <div class="addon-card">
            <span class="addon-ribbon">Coming Soon</span>
            <div class="a-ic"><i class="fas fa-chalkboard-teacher"></i></div>
            <h5>EdNet</h5>
            <p>The educator platform — appraisal, short courses, certification, resources, Ed-Connect (tutors, mentors &amp; ed-specialists) and growth &amp; productivity tools.</p>
          </div>
        </div>
        <div class="col-md-6 col-lg-4">
          <div class="addon-card">
            <span class="addon-ribbon">Coming Soon</span>
            <div class="a-ic"><i class="fas fa-trophy"></i></div>
            <h5>Olympiad Hub</h5>
            <p>Daily, weekly &amp; monthly challenges building toward real regional recognition.</p>
          </div>
        </div>
        <div class="col-md-6 col-lg-4">
          <div class="addon-card">
            <span class="addon-ribbon">Coming Soon</span>
            <div class="a-ic"><i class="fas fa-brain"></i></div>
            <h5>MindGames</h5>
            <p>Chess, Scrabble, Puzzle &amp; IQ Ninja — brain training with live leaderboards.</p>
          </div>
        </div>
        <div class="col-md-6 col-lg-4">
          <div class="addon-card">
            <span class="addon-ribbon">Coming Soon</span>
            <div class="a-ic"><i class="fas fa-book-reader"></i></div>
            <h5>eBook Hub</h5>
            <p>A growing library of books, eWorkbooks &amp; spaced-repetition flashcards.</p>
          </div>
        </div>
        <div class="col-md-6 col-lg-4">
          <div class="addon-card">
            <span class="addon-ribbon">Coming Soon</span>
            <div class="a-ic"><i class="fas fa-users"></i></div>
            <h5>Multi-Student Hub</h5>
            <p>One access-code-gated dashboard for parents, tutors &amp; schools managing several learners.</p>
          </div>
        </div>
        <div class="col-md-6 col-lg-4">
          <div class="addon-card" style="border-style:solid;border-color:var(--accent1);background:linear-gradient(135deg,rgba(147,51,234,.04),rgba(199,73,72,.04));">
            <div class="a-ic" style="background:var(--grad1);color:#fff;"><i class="fas fa-bell"></i></div>
            <h5>Want first access?</h5>
            <p class="mb-3">Join the waitlist and we'll notify you the moment each addon launches.</p>
            <a href="#" class="btn btn-accent btn-sm">Join the Waitlist</a>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Pricing -->
  <section class="pricing-section" id="pricing">
    <div class="container">
      <div class="text-center mb-4">
        <span class="badge bg-primary mb-3 px-3 py-2"><i class="fas fa-tags me-1"></i> Simple, Transparent Pricing</span>
        <h2 class="section-title">Pick a Plan That Grows With Your Child</h2>
        <p class="section-subtitle">Every plan gives full access to StudyMate &amp; TechKids today — plus founding-member priority when each addon launches.</p>
      </div>

      <!-- Subscribe Now: single-row course finder -->
      <div class="subscribe-now">
        <div class="subscribe-now-head">
          <h3><i class="fas fa-bolt me-2"></i>Subscribe Now</h3>
          <span>Set your preferred study mode</span>
        </div>
        <div class="subscribe-now-row">
          <div class="sn-field">
            <label>Age Range</label>
            <select class="form-select finder-select" id="snAge">
              <option value="">All Ages</option>
              <option value="8-12">Ages 8–12</option>
              <option value="12+">Ages 12+</option>
              <option value="13-17">Ages 13–17</option>
              <option value="14+">Ages 14+</option>
              <option value="15+">Ages 15+</option>
              <option value="16+">Ages 16+</option>
            </select>
          </div>
          <div class="sn-field">
            <label>Class</label>
            <select class="form-select finder-select" id="snClass">
              <option value="">All Classes</option>
              <option value="primary">Primary (1–6)</option>
              <option value="jss">Junior Secondary (JSS 1–3)</option>
              <option value="sss">Senior Secondary (SSS 1–3)</option>
            </select>
          </div>
          <div class="sn-field">
            <label>Plan Mode</label>
            <select class="form-select finder-select" id="snMode">
              <option value="">All Modes</option>
              <option value="free">Free ($0)</option>
              <option value="pro">Pro ($50–75)</option>
              <option value="elite">Elite ($99–120)</option>
              <option value="genius">Genius ($149–200)</option>
            </select>
          </div>
          <div class="sn-field sn-field-course">
            <label>Select Course</label>
            <select class="form-select finder-select" id="snCourse">
              <option value="">Select mode first</option>
            </select>
          </div>
          <div class="sn-field sn-field-btn">
            <button type="button" class="btn btn-accent w-100" id="snStart"><i class="fas fa-arrow-right me-2"></i>Start Now</button>
          </div>
        </div>
        <div class="text-center mt-3">
          <button type="button" class="btn btn-link btn-sm text-decoration-none" data-bs-toggle="modal" data-bs-target="#courseListModal">
            <i class="fas fa-list me-1"></i>or view the full course list
          </button>
        </div>
      </div>

      <div class="tenure-toggle-wrap">
        <div class="tenure-toggle" id="tenureToggle">
          <button class="active" data-m="3" onclick="setTenure(this,3)">3 Months</button>
          <button data-m="6" onclick="setTenure(this,6)">6 Months<span class="save-badge">-10%</span></button>
          <button data-m="12" onclick="setTenure(this,12)">12 Months<span class="save-badge">-20%</span></button>
        </div>
      </div>
      <div class="row g-4">
        <div class="col-md-6 col-lg-3">
          <div class="price-card">
            <div class="plan-name">Free</div>
            <p class="text-muted small">Explore both platforms</p>
            <div class="plan-price">₦0<span>/mo</span></div>
            <ul class="plan-feats">
              <li><i class="fas fa-check-circle"></i> StudyMate (1 subject)</li>
              <li><i class="fas fa-check-circle"></i> TechKids (starter track)</li>
              <li><i class="fas fa-check-circle"></i> Community access</li>
            </ul>
            <a href="#" class="btn btn-outline-primary w-100">Get Started</a>
          </div>
        </div>
        <div class="col-md-6 col-lg-3">
          <div class="price-card popular">
            <span class="pop-badge">Most Popular</span>
            <div class="plan-name">Pro</div>
            <p class="text-muted small">For consistent growth</p>
            <div class="plan-price price-cell" data-base="4500">₦4,500<span>/mo</span></div>
            <ul class="plan-feats">
              <li><i class="fas fa-check-circle"></i> All StudyMate subjects</li>
              <li><i class="fas fa-check-circle"></i> Full TechKids course library</li>
              <li><i class="fas fa-check-circle"></i> Tutor-reviewed submissions</li>
            </ul>
            <a href="#" class="btn btn-accent w-100">Choose Pro</a>
          </div>
        </div>
        <div class="col-md-6 col-lg-3">
          <div class="price-card">
            <div class="plan-name">Elite</div>
            <p class="text-muted small">For serious builders</p>
            <div class="plan-price price-cell" data-base="6500">₦6,500<span>/mo</span></div>
            <ul class="plan-feats">
              <li><i class="fas fa-check-circle"></i> Everything in Pro</li>
              <li><i class="fas fa-check-circle"></i> Priority TechKids cert prep</li>
              <li><i class="fas fa-check-circle"></i> Founding-member addon access</li>
            </ul>
            <a href="#" class="btn btn-outline-primary w-100">Choose Elite</a>
          </div>
        </div>
        <div class="col-md-6 col-lg-3">
          <div class="price-card genius">
            <span class="pop-badge" style="background:#c8901a;">Founding Genius</span>
            <div class="plan-name">Genius</div>
            <p class="small" style="color:rgba(255,255,255,.7);">Lock in early, grow with us</p>
            <div class="plan-price price-cell" data-base="9000">₦9,000<span>/mo</span></div>
            <ul class="plan-feats">
              <li><i class="fas fa-check-circle"></i> Everything in Elite</li>
              <li><i class="fas fa-check-circle"></i> First access to every new addon</li>
              <li><i class="fas fa-check-circle"></i> Price locked for 12 months</li>
            </ul>
            <a href="#" class="btn w-100" style="background:#c8901a;color:#fff;">Go Genius</a>
          </div>
        </div>
      </div>
      <!-- Bulk plans: families, teachers, schools -->
      <div class="row g-4 mt-2">
        <div class="col-md-6 col-lg-3">
          <div class="price-card">
            <div class="plan-name">Family</div>
            <p class="small text-muted">2 children</p>
            <div class="plan-price">₦7,500<span>/mo</span></div>
          </div>
        </div>
        <div class="col-md-6 col-lg-3">
          <div class="price-card">
            <div class="plan-name">Family Plus</div>
            <p class="small text-muted">3–5 children</p>
            <div class="plan-price">₦12,500<span>/mo</span></div>
          </div>
        </div>
        <div class="col-md-6 col-lg-3">
          <div class="price-card">
            <div class="plan-name">Teacher Pro</div>
            <p class="small text-muted">EdNet for educators</p>
            <div class="plan-price">₦5,000<span>/mo</span></div>
          </div>
        </div>
        <div class="col-md-6 col-lg-3">
          <div class="price-card">
            <div class="plan-name">School</div>
            <p class="small text-muted">All modules for learners and teachers</p>
            <div class="plan-price">₦3,500<span>/learner/yr</span></div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Testimonials + FAQ -->
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-7">
        <section class="testimonial-section" id="testimonials" style="border-radius: 20px;">
          <div class="container">
            <div class="text-center mb-4">
              <h2 class="section-title">Testimonials</h2>
              <span class="section-subtitle">Parents &amp; Students Are Seeing Real Growth</span>
            </div>
            <div class="row g-4 justify-content-center">
              <div class="col-md-12">
                <div class="testimonial-card">
                  <i class="fas fa-quote-right quote-ic"></i>
                  <div class="testimonial-stars">★★★★★</div>
                  <p class="text-muted">"My daughter's StudyMate roadmap made her Math grades click in one term — she finally asks to do her homework."</p>
                  <div class="testimonial-author"><div class="testimonial-avatar">FO</div><div><b class="d-block">Funke O.</b><small class="text-muted">Parent, Lagos</small></div></div>
                </div>
              </div>
              <div class="col-md-12">
                <div class="testimonial-card">
                  <i class="fas fa-quote-right quote-ic"></i>
                  <div class="testimonial-stars">★★★★★</div>
                  <p class="text-muted">"TechKids eLabs got my son building real apps — he's now prepping for his first IT certification at 14."</p>
                  <div class="testimonial-author"><div class="testimonial-avatar">DK</div><div><b class="d-block">David K.</b><small class="text-muted">Parent, Accra</small></div></div>
                </div>
              </div>
            </div>
          </div>
        </section>
      </div>
      <div class="col-lg-5">
        <section class="faq-section" id="faq">
          <div class="container">
            <div class="text-center mb-4">
              <h2 class="section-title">Frequently Asked Questions</h2>
            </div>
            <div class="accordion" id="faqAccordion">
              <div class="accordion-item">
                <h2 class="accordion-header"><button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">What ages is IQSkool designed for?</button></h2>
                <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#faqAccordion"><div class="accordion-body">Our core programs serve students from age 5 through 18, with content adapted by grade band across both StudyMate and TechKids.</div></div>
              </div>
              <div class="accordion-item">
                <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">Can one account manage multiple children?</button></h2>
                <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion"><div class="accordion-body">The Multi-Student Hub for parents, tutors, and schools is on our roadmap and coming soon. Today, each child has their own StudyMate + TechKids account.</div></div>
              </div>
              <div class="accordion-item">
                <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">What's live today vs. coming soon?</button></h2>
                <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion"><div class="accordion-body">StudyMate and TechKids are fully live today. EdNet, Olympiad Hub, MindGames, eBook Hub, and the Multi-Student Hub are built and on our near-term roadmap — every plan includes founding-member priority access when they launch.</div></div>
              </div>
              <div class="accordion-item">
                <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq4">Can I change or cancel my plan anytime?</button></h2>
                <div id="faq4" class="accordion-collapse collapse" data-bs-parent="#faqAccordion"><div class="accordion-body">Yes, plans can be upgraded, downgraded, or cancelled anytime from your billing settings. Longer 6/12-month tenures lock in a discounted rate.</div></div>
              </div>
            </div>
          </div>
        </section>
      </div>
    </div>
  </div>

  <!-- Why These Two First -->
  <div class="container">
    <div class="integration-banner">
      <div class="integration-content">
        <h3 class="integration-title">Why StudyMate + TechKids Come First</h3>
        <p class="integration-desc">Academic mastery and technical skill are the two foundations every ambitious student needs before anything else — get these right, and everything we add next (EdNet, Olympiad, MindGames, eBooks) builds on solid ground instead of spreading thin.</p>
        <div class="integration-links">
          <a href="#studymate" class="integration-link"><i class="fas fa-book-open me-1"></i> StudyMate</a>
          <a href="#techkids" class="integration-link"><i class="fas fa-laptop-code me-1"></i> TechKids</a>
          <a href="#addons" class="integration-link"><i class="fas fa-road me-1"></i> View Roadmap</a>
        </div>
      </div>
    </div>
  </div>

  <!-- ===== PARENTS & EDUCATORS ===== -->
  <section class="audience-section">
    <div class="container">
      <div class="text-center mb-4">
        <h2 class="section-title">Built to Serve Three People at Once</h2>
        <p class="section-subtitle">Every TechKids lab and every StudyMate lesson is visible to the people supporting that child.</p>
      </div>
      <div class="row g-4">
        <div class="col-md-4">
          <div class="audience-card">
            <div class="audience-ic" style="background:linear-gradient(135deg,#2563eb,#06b6d4);"><i class="fas fa-child"></i></div>
            <h5 class="fw-bold mb-2">For Students</h5>
            <p class="text-muted small mb-0">A clear, gamified path from curiosity to real, provable skill — in code and in class.</p>
          </div>
        </div>
        <div class="col-md-4">
          <div class="audience-card">
            <div class="audience-ic" style="background:linear-gradient(135deg,#10b981,#0d9488);"><i class="fas fa-user-friends"></i></div>
            <h5 class="fw-bold mb-2">For Parents</h5>
            <p class="text-muted small mb-0">Real-time visibility into progress on both tracks, without needing to look over a shoulder.</p>
          </div>
        </div>
        <div class="col-md-4">
          <div class="audience-card">
            <div class="audience-ic" style="background:linear-gradient(135deg,#7c3aed,#ec4899);"><i class="fas fa-chalkboard-teacher"></i></div>
            <h5 class="fw-bold mb-2">For Educators</h5>
            <p class="text-muted small mb-0">Assign roadmaps, review submissions, and track a whole cohort from one place.</p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Final CTA -->
  <section class="final-cta">
    <div class="container">
      <div class="cta-inner">
        <h2 class="fw-bold mb-3" style="font-size:2rem;">Ready to Unlock Your Child's Genius?</h2>
        <p class="mb-4" style="opacity:.9;">Join 5,000+ families already building real growth — one daily habit at a time.</p>
        <a href="user_reg.php" class="btn btn-light btn-lg rounded-pill px-5 py-3 fw-bold">Start Free Today <i class="fas fa-arrow-right ms-2"></i></a>
      </div>
    </div>
  </section>

  <!-- Footer -->
  <footer>
    <div class="container">
      <div class="row g-4">
        <div class="col-lg-4 col-md-6">
          <h5 class="d-flex align-items-center mb-4"><i class="fas fa-chess-knight me-2"></i>IQSKOOL Newsletter</h5>
          <div class="input-group mb-4">
            <input type="email" class="form-control" placeholder="Your email address" aria-label="Email">
            <button class="btn btn-chess" type="button">Subscribe</button>
          </div>
          <h5 class="mt-4 mb-3">Contact Us</h5>
          <ul class="list-unstyled">
            <li class="mb-2"><i class="fas fa-envelope me-2"></i> iqboom@bipnnov.com</li>
            <li class="mb-2"><i class="fas fa-phone me-2"></i> +234 (0)80 3066 0006</li>
            <li class="mb-2"><i class="fas fa-map-marker-alt me-2"></i> 1 Surulere Str. Gospel Rd. Ojoo, Ibadan, Nigeria</li>
          </ul>
        </div>
        <div class="col-lg-2 col-md-6">
          <h5 class="d-flex align-items-center mb-4"><span style="color: #f5bcf3">Quick Links</span></h5>
          <ul class="list-unstyled">
            <li class="mb-2"><a href="#">TechKids</a></li>
            <li class="mb-2"><a href="./dash/tc_exam/py3a.php">Exam Prep</a></li>
            <li class="mb-2"><a href="./index_mindgames.php">Mind Games</a></li>
            <li class="mb-2"><a href="./en/rhs/">IT for School</a></li>
            <li class="mb-2"><a href="./dash/tc_exam/py3a.php">Exam Lab</a></li>
          </ul>
        </div>
        <div class="col-lg-2 col-md-6">
          <h5 class="d-flex align-items-center mb-4"><span style="color: #f5bcf3">StudyLab</span></h5>
          <ul class="list-unstyled">
            <li class="mb-2"><a href="./f_Chess_1bb.php">..</a></li>
            <li class="mb-2"><a href="./f_scrabble.php">..</a></li>
            <li class="mb-2"><a href="./f_puzzle.php">..</a></li>
            <li class="mb-2"><a href="./f_iq_ninja_0.php">..</a></li>
            <li class="mb-2"><a href="./index_chess_3_tournament.php">..</a></li>
          </ul>
        </div>
        <div class="col-lg-2 col-md-6">
          <h5 class="d-flex align-items-center mb-4"><span style="color: #f5bcf3">MindGame</span></h5>
          <ul class="list-unstyled">
            <li class="mb-2"><a href="./en.Chess/learn.html">Chess_Pro</a></li>
            <li class="mb-2"><a href="./en.scrabble/learn.html">Scrabble-Pro</a></li>
            <li class="mb-2"><a href="./en.puzzle/index_1.html">Puzzle-Pro</a></li>
            <li class="mb-2"><a href="./en.iqninja/index_1.html">IQ Ninja-Pro</a></li>
            <li class="mb-2"><a href="./1-test.html">Test Lab</a></li>
          </ul>
        </div>
        <div class="col-lg-2 col-md-6">
          <h5 class="d-flex align-items-center mb-4"><span style="color: #f5bcf3">Services</span></h5>
          <ul class="list-unstyled">
            <li class="mb-2"><a href="#">Get eTutor</a></li>
            <li class="mb-2"><a href="#">Ed-Specialist</a></li>
            <li class="mb-2"><a href="#">EdNet - Educators</a></li>
            <li class="mb-2"><a href="./dash/login.php">Games Masters</a></li>
            <li class="mb-2"><a href="./dash/login.php">Support Center</a></li>
          </ul>
        </div>
      </div>
      <hr class="my-4">
      <div class="row align-items-center">
        <div class="col-md-6 text-center text-md-start mb-3 mb-md-0">
          <p class="mb-0">Powered by <a style="color: #93d64c;" onmouseover="this.style.color='#ff6600'" onmouseout="this.style.color='#93d64c'" href="../" class="text-decoration-none fw-bold"><i class="fas fa-map-marker-alt ms-2"></i> Bipnnov Dev-Lab</a> &copy; 2025. All rights reserved.</p>
        </div>
        <div class="col-md-6 text-center text-md-end">
          <a href="./admin/" class="text-white text-decoration-none me-3">Admin</a>
          <a href="./educators/" class="text-white text-decoration-none me-3">Educators</a>
          <a href="./q_app/" class="text-white text-decoration-none me-3">Qskool-App</a>
          <a href="./privacy.php" class="text-white text-decoration-none me-3">Privacy</a>
          <a href="./terms.php" class="text-white text-decoration-none">Terms</a>
        </div>
      </div>
    </div>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // Shared course data — mirrors the `courses` table used across the site
    const IQSKOOL_COURSES = {
      free: [
        {name:'All Free Tools', price:0}, {name:'Guest Mode', price:0},
        {name:'Practice Only', price:0}, {name:'Test Your Skill', price:0}
      ],
      pro: [
        {name:'Computer Literacy', price:50}, {name:'Microsoft Office Specialist', price:55},
        {name:'Scratch Programming', price:50}, {name:'Explainer Video Creation', price:55},
        {name:'UI/UX Design Fundamentals', price:65}, {name:'Mobile App Design', price:70},
        {name:'Social Media Workshop', price:50}, {name:'Digital Marketing for Young Entrepreneurs', price:60},
        {name:'Content Writing', price:50}, {name:'Product Design & Branding', price:70},
        {name:'Graphics Design', price:60}, {name:'Digital Media Production', price:75}
      ],
      elite: [
        {name:'HTML, CSS & JavaScript', price:99}, {name:'Web Scripting (Frontend)', price:105},
        {name:'Gen AI — Prompt, Chat, Image & Video', price:110}, {name:'VA + Innovation & Development', price:99},
        {name:'Python for Kids', price:99}, {name:'Programming Core→Advanced', price:115},
        {name:'Mobile App Development', price:110}, {name:'Cross-Platform Frameworks', price:120},
        {name:'Fullstack Engineering', price:120}, {name:'Cloud Engineering', price:115},
        {name:'Project & Business Management', price:99}, {name:'Business Intelligence (SPSS + Power BI)', price:105}
      ],
      genius: [
        {name:'Data Science', price:160}, {name:'Machine Learning & MLOps', price:180},
        {name:'Web Scraping Adventures', price:149}, {name:'Deep Learning & AI Engineering', price:190},
        {name:'Database Wizards', price:155}, {name:'Big Data & Informatics', price:170},
        {name:'CAD-CAM-CAE', price:160}, {name:'Game Development with Unity', price:175},
        {name:'System Admin, Ops & Networking', price:150}, {name:'Cybersecurity', price:185},
        {name:'System Engineering', price:160}, {name:'Robotics Engineering', price:195},
        {name:'Forex & FinTech', price:155}, {name:'Web3 — Blockchain, NFT, DeFi, dApps', price:200}
      ]
    };

    document.addEventListener('DOMContentLoaded', () => {
      // Typewriter
      const txt = document.querySelector('.text-typing');
      if (txt) {
        const words = txt.dataset.words.split(',');
        let wi = 0, ci = 0, del = false;
        const type = () => {
          let w = words[wi], s = del ? 50 : 150;
          if (del) {
            txt.textContent = w.slice(0, --ci);
            if (ci === 0) { del = false; wi = (wi + 1) % words.length; s = 500; }
          } else {
            txt.textContent = w.slice(0, ++ci);
            if (ci === w.length) { del = true; s = 2000; }
          }
          setTimeout(type, s);
        };
        setTimeout(type, 1000);
      }

      // Counters
      const counters = document.querySelectorAll('.counter, .stats-card h3');
      const obsCount = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
          if (entry.isIntersecting) {
            const el = entry.target;
            const target = +el.dataset.target || +el.innerText.replace(/\D/g, '');
            const suffix = el.innerText.includes('K') ? 'K+' : el.innerText.includes('%') ? '%' : '+';
            let count = 0;
            const inc = target / 200;
            const update = () => {
              if (count < target) {
                el.innerText = Math.ceil(count + inc) + suffix;
                setTimeout(update, 10);
              } else {
                el.innerText = target + suffix;
              }
            };
            update();
            observer.unobserve(el);
          }
        });
      }, { threshold: 0.5 });
      counters.forEach(c => obsCount.observe(c));

      // Navbar scroll
      const navbar = document.querySelector('.navbar');
      if (navbar) {
        window.addEventListener('scroll', () => {
          if (window.scrollY > 50) {
            navbar.style.backgroundColor = 'rgba(255,255,255,.98)';
            navbar.style.boxShadow = '0 4px 20px rgba(0,0,0,.1)';
          } else {
            navbar.style.backgroundColor = '#fff';
            navbar.style.boxShadow = 'var(--sm)';
          }
        });
      }

      // Smooth scroll
      document.querySelectorAll('a[href^="#"]').forEach(a => {
        a.addEventListener('click', e => {
          const h = a.getAttribute('href');
          if (h !== '#') {
            e.preventDefault();
            const t = document.querySelector(h);
            if (t) t.scrollIntoView({ behavior: 'smooth', block: 'start' });
          }
        });
      });

      // Course filter (sample grid)
      const btns = document.querySelectorAll('.filter-btn');
      const cards = document.querySelectorAll('[data-category]');
      btns.forEach(b => b.addEventListener('click', () => {
        btns.forEach(x => x.classList.remove('active'));
        b.classList.add('active');
        const f = b.dataset.filter;
        cards.forEach(c => {
          if (f === 'all' || c.dataset.category === f) {
            c.style.display = 'block';
            setTimeout(() => { c.style.opacity = '1'; c.style.transform = 'scale(1)'; }, 10);
          } else {
            c.style.opacity = '0'; c.style.transform = 'scale(.8)';
            setTimeout(() => c.style.display = 'none', 300);
          }
        });
      }));

      // Progress bars
      const bars = document.querySelectorAll('.progress-bar');
      const obsProg = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
          if (entry.isIntersecting) {
            const w = entry.target.style.width;
            entry.target.style.width = '0';
            setTimeout(() => entry.target.style.width = w, 100);
            observer.unobserve(entry.target);
          }
        });
      }, { threshold: 0.5 });
      bars.forEach(b => obsProg.observe(b));

      // Pricing tenure toggle
      window.tenureMultiplier = { 3: 1, 6: 0.9, 12: 0.8 };
      window.setTenure = function (el, months) {
        document.querySelectorAll('#tenureToggle button').forEach(b => b.classList.remove('active'));
        el.classList.add('active');
        document.querySelectorAll('.price-cell').forEach(cell => {
          const base = parseInt(cell.dataset.base, 10);
          const price = Math.round(base * window.tenureMultiplier[months]);
          cell.innerHTML = '₦' + price.toLocaleString() + '<span>/mo billed ' + months + '-monthly</span>';
        });
      };

      // ---- Subscribe Now (Age / Class / Mode / Course) ----
      const snMode = document.getElementById('snMode');
      const snCourse = document.getElementById('snCourse');
      const snStart = document.getElementById('snStart');

      function populateSnCourses(mode) {
        if (!mode || !IQSKOOL_COURSES[mode]) {
          snCourse.innerHTML = '<option value="">Select mode first</option>';
          return;
        }
        snCourse.innerHTML = '<option value="">Select a course</option>' +
          IQSKOOL_COURSES[mode].map(c => `<option value="${c.name}">${c.name}${c.price ? ' — $' + c.price : ''}</option>`).join('');
      }
      if (snMode) {
        snMode.addEventListener('change', () => populateSnCourses(snMode.value));
      }
      if (snStart) {
        snStart.addEventListener('click', () => {
          const mode = snMode.value;
          const course = snCourse.value;
          if (!mode || !course) {
            const modal = new bootstrap.Modal(document.getElementById('courseListModal'));
            modal.show();
          } else {
            window.location.href = 'user_reg.php?mode=' + encodeURIComponent(mode) + '&course=' + encodeURIComponent(course);
          }
        });
      }

      // ---- Course List Modal (tier tabs) ----
      const modalList = document.getElementById('modalCourseList');
      function renderModalTier(tier) {
        modalList.innerHTML = IQSKOOL_COURSES[tier].map(c =>
          `<div class="catalog-row ${tier}"><span class="cname">${c.name}</span><span class="cprice">$${c.price}</span></div>`
        ).join('');
      }
      document.querySelectorAll('#modalTierTabs .nav-link').forEach(tab => {
        tab.addEventListener('click', () => {
          document.querySelectorAll('#modalTierTabs .nav-link').forEach(t => t.classList.remove('active'));
          tab.classList.add('active');
          renderModalTier(tab.dataset.tier);
        });
      });
      renderModalTier('pro');
    });
  </script>
</body>
</html>